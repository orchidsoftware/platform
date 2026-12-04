import {
  asText,
  embedHtml,
  escapeAttribute,
  escapeHtml,
  imageSource,
  linkUrl,
  sanitizeInlineHtml,
  textToHtml,
} from "../block_editor_content";
import AppController from "../controller";
import { uploadFile } from "../helpers/upload";

const DEFAULT_BLOCK = Object.freeze({ type: "paragraph", text: "", html: "" });

const BLOCKS = Object.freeze({
  paragraph: { title: "Paragraph", shortcut: "Text" },
  heading: { title: "Heading", shortcut: "H2" },
  quote: { title: "Quote", shortcut: "Quote" },
  list: { title: "List", shortcut: "List" },
  image: { title: "Image", shortcut: "Image" },
  code: { title: "Code", shortcut: "Code" },
  embed: { title: "Embed", shortcut: "Embed" },
});

const MAX_HEADING_LEVEL = 6;
const HEADING_LEVELS = Object.freeze(Array.from({ length: MAX_HEADING_LEVEL }, (_, index) => index + 1));

const BLOCK_TEXT_FIELDS = {
  heading: [
    "text",
    "html",
    "tag",
  ],
  image: [
    "src",
    "alt",
    "name",
  ],
  code: [
    "code",
    "language",
  ],
  embed: [
    "url",
    "html",
  ],
  list: [],
};

const LINK_EDITOR_SELECTOR = "[data-link-editor='true']";
const EDITABLE_SELECTOR = "[data-block-content='true']";
const LINK_URL_SELECTOR = "[data-link-url='true']";

const RICH_TEXT_BLOCKS = new Set([
  "paragraph",
  "quote",
]);

const INLINE_BUTTONS = Object.freeze([
  [
    "bold",
    "B",
  ],
  [
    "italic",
    "I",
  ],
  [
    "link",
    "Link",
  ],
]);

const PLACEHOLDERS = Object.freeze({
  paragraph: "Write a thought, note, or story",
  heading: "Name this section",
  quote: "Add a quote worth remembering",
  list: "Add the first item",
  image: "Upload an image",
  code: "Paste code here",
  embed: "Paste a video or embed link",
});

export default class BlockEditorController extends AppController {
  static targets = [
    "canvas",
    "textarea",
  ];

  static values = {
    readonly: Boolean,
    disabled: Boolean,
    tools: Array,
  };

  /**
   * Reads the stored document and renders its blocks on the canvas.
   */
  connect() {
    this.documentData = null;
    this.blocks = this.#parseBlocks(this.textareaTarget.value);
    this.uploads = new WeakMap();
    this.connected = true;
    this.pendingLinkRange = null;
    this.pendingLinkAnchor = null;

    this.#render();
  }

  /**
   * Clears editor state when Stimulus removes the canvas.
   */
  disconnect() {
    this.connected = false;
    this.pendingLinkRange = null;
    this.pendingLinkAnchor = null;
  }

  /**
   * Adds a blank text block at the position chosen in the editor toolbar.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  insertParagraph(event) {
    event?.preventDefault();

    if (!this.#canEdit() || !this.#hasTools()) {
      return;
    }

    this.#insertAt(
      this.#insertIndexFromEvent(event),
      this.#newBlock(this.#availableTypes().includes("paragraph") ? "paragraph" : this.#availableTypes()[0]),
    );
  }

  /**
   * Converts a block while preserving content that its new type supports.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  changeType(event) {
    if (!this.#canEdit()) {
      return;
    }

    if (
      this.#availableTypes().includes(event.target.value) &&
      this.blocks[this.#blockIndex(event)]?.type !== event.target.value
    ) {
      this.#replaceBlock(event, (block) => this.#convertBlock(block, event.target.value));
    }
  }

  /**
   * Updates the heading depth without discarding its text.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  changeHeadingLevel(event) {
    if (!this.#canEdit()) {
      return;
    }

    this.#patchBlock(
      event,
      (block) => (block.type === "heading" ? { level: this.#headingLevel(event.target.value) } : null),
      { render: true },
    );
  }

  /**
   * Applies the requested editing command to the active rich-text selection.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  formatInline(event) {
    event.preventDefault();

    if (!this.#canEdit()) {
      return;
    }

    const editable = this.#focusedEditable();
    const command = event.currentTarget.dataset.inlineCommand;

    if (!editable || !command) {
      return;
    }

    if (command === "link") {
      this.#openLinkEditor(editable);

      return;
    }

    document.execCommand(command, false);
    this.#syncEditable(editable);
  }

  /**
   * Validates the link field and commits the URL to the saved selection.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  applyLink(event) {
    event.preventDefault();

    if (!this.#canEdit()) {
      return;
    }

    const linkEditor = this.#linkEditorFromEvent(event);
    const editable = this.#editableForLinkEditor(linkEditor);
    const url = linkUrl(linkEditor?.querySelector(LINK_URL_SELECTOR)?.value);

    if (!editable || !url) {
      return;
    }

    this.#writeLink(url);
    this.#closeLinkEditor();
    this.#syncEditable(editable);
    editable.focus();
  }

  /**
   * Removes the selected link and synchronizes its rich-text block.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  unlink(event) {
    event.preventDefault();

    if (!this.#canEdit()) {
      return;
    }

    const linkEditor = this.#linkEditorFromEvent(event);
    const editable = this.#editableForLinkEditor(linkEditor);

    this.#removeSelectedLink();

    this.#closeLinkEditor();

    if (!editable) {
      return;
    }

    this.#syncEditable(editable);
    editable.focus();
  }

  /**
   * Replaces a saved anchor with text or clears the live selection's link.
   */
  #removeSelectedLink() {
    if (!this.pendingLinkAnchor) {
      document.execCommand("unlink", false);

      return;
    }

    this.pendingLinkAnchor.replaceWith(document.createTextNode(this.pendingLinkAnchor.textContent ?? ""));
  }

  /**
   * Dismisses the link editor and discards the saved selection.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  cancelLink(event) {
    event.preventDefault();
    this.#closeLinkEditor();
  }

  /**
   * Removes the selected block and commits the updated document.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  deleteBlock(event) {
    event?.preventDefault();

    if (!this.#canEdit()) {
      return;
    }

    const index = this.#blockIndex(event);

    if (index !== null) {
      this.#deleteAt(index);
    }
  }

  /**
   * Copies the edited text and formatted markup into the document.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  updateText(event) {
    if (!this.#canEdit()) {
      return;
    }

    this.#patchBlock(event, {
      text: event.target.textContent ?? "",
      html: sanitizeInlineHtml(event.target.getHTML()),
    });
  }

  /**
   * Collects the current list entries without losing the active edit.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  updateList(event) {
    const items = [
      ...event.target.querySelectorAll("li"),
    ].map((item) => item.textContent ?? "");

    this.#patchBlock(event, { items: this.#compactListItems(items) });
  }

  /**
   * Opens the file picker belonging to the selected image block.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  chooseImage(event) {
    event.preventDefault();

    if (!this.#canEdit()) {
      return;
    }

    this.#blockElement(event)?.querySelector("input[type='file']")?.click();
  }

  /**
   * Uploads an image and updates the block only while its request is current.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  async uploadImage(event) {
    const input = event.target;
    const file = input.files[0];
    const index = this.#blockIndex(event);
    const block = index === null ? null : this.blocks[index];

    if (!this.#canEdit() || !file || block?.type !== "image") {
      return;
    }

    const request = {};
    this.uploads.set(block, request);
    this.#uploadStatus(block, "Uploading image…");

    try {
      const data = await uploadFile(this.prefix("/files"), file);
      this.#applyUploadedImage(block, request, { url: data.url, name: file.name });
    } catch {
      if (this.connected && this.uploads.get(block) === request) {
        this.#uploadStatus(block, "Image upload failed. Please try again.");
      }
    } finally {
      input.value = "";
    }
  }

  /**
   * Validates the server URL and commits it to the originating image block.
   *
   * @param {object} block - The block record from the editor document.
   * @param {object} request - The identity token for the pending upload.
   * @param {{ url: string, name: string }} image - The returned URL and the original filename.
   */
  #applyUploadedImage(block, request, image) {
    const currentIndex = this.blocks.indexOf(block);

    if (!this.connected || currentIndex === -1 || this.uploads.get(block) !== request) {
      return;
    }

    const source = imageSource(image.url);

    if (!source) {
      throw new Error("The upload response did not include a valid image URL.");
    }

    this.#patchBlock(currentIndex, { src: source, name: image.name }, { render: true });
  }

  /**
   * Displays an upload status alongside its originating image block.
   *
   * @param {object} block - The block record from the editor document.
   * @param {string} message - The text to display to the user.
   */
  #uploadStatus(block, message) {
    const index = this.blocks.indexOf(block);

    const status = this.canvasTarget.querySelector?.(
      `[data-block-index="${CSS.escape(index)}"] [data-upload-status]`,
    );

    if (status) {
      status.textContent = message;
    }
  }

  /**
   * Persists the current source text of a code block.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  updateCode(event) {
    this.#patchBlock(event, { code: event.target.value });
  }

  /**
   * Persists the selected syntax language for a code block.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  updateCodeLanguage(event) {
    this.#patchBlock(event, { language: event.target.value.trim() });
  }

  /**
   * Updates the saved URL and refreshes the matching video preview.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  updateEmbed(event) {
    if (!this.#canEdit()) {
      return;
    }

    const url = event.target.value.trim();
    const html = embedHtml(url);

    this.#patchBlock(event, { url, html });

    const preview = this.#blockElement(event)?.querySelector("[data-embed-preview='true']");

    if (preview) {
      preview.innerHTML = html;
    }
  }

  /**
   * Sanitizes rich-text paste and inserts plain text when editing a list item.
   *
   * @param {ClipboardEvent} event - The editor paste event that supplied the plain text and HTML.
   */
  paste(event) {
    if (!this.#canEdit() || !event.clipboardData) {
      return;
    }

    event.preventDefault();
    const html = event.clipboardData.getData("text/html");
    const list = event.target.closest("[data-block-type='list']");

    if (html && !list) {
      document.execCommand("insertHTML", false, sanitizeInlineHtml(html));

      return;
    }

    document.execCommand("insertText", false, event.clipboardData.getData("text/plain"));
  }

  /**
   * Handles keyboard shortcuts for inserting or deleting editor blocks.
   *
   * @param {KeyboardEvent} event - The key event from the current editing surface.
   */
  keydown(event) {
    if (!this.#canEdit()) {
      return;
    }

    const index = this.#blockIndex(event);
    const block = index === null ? null : this.blocks[index];

    if (!block) {
      return;
    }

    if (event.key === "Backspace") {
      this.#deleteEmptyBlock(event, index);

      return;
    }

    if (event.key === "Enter" && !event.shiftKey) {
      this.#insertAfterEnter(event, index, block);
    }
  }

  /**
   * Refreshes the canvas from the current document state.
   */
  #render() {
    if (this.documentData === null) {
      this.canvasTarget.innerHTML =
        '<p class="text-muted" role="status">This content cannot be edited. The original value has been preserved.</p>';

      return;
    }

    this.canvasTarget.innerHTML =
      this.blocks.map((block, index) => this.#blockTemplate(block, index)).join("") ||
      this.#addTemplate(0, "below");
  }

  /**
   * Builds an editor row and keeps unsupported data represented by a placeholder.
   *
   * @param {object} block - The block record from the editor document.
   * @param {number} index - The zero-based position in the editor or row collection.
   * @returns {string} - The editor markup for this block control.
   */
  #blockTemplate(block, index) {
    if (!this.#supportedBlock(block)) {
      return `<div class="block-editor-block" data-block="true" data-block-index="${index}">${this.#addTemplate(index, "above")}<p class="text-muted" role="status">Unsupported block. The original data has been preserved.</p>${this.#addTemplate(index + 1, "below")}</div>`;
    }

    const normalized = this.#normalize(block);

    return `
            <div class="block-editor-block" data-block="true" data-block-index="${index}" data-block-type="${normalized.type}">
                ${this.#addTemplate(index, "above")}
                <div class="block-editor-content">
                    ${this.#headerTemplate(normalized)}
                    ${RICH_TEXT_BLOCKS.has(normalized.type) ? this.#linkEditorTemplate() : ""}
                    ${this.#bodyTemplate(normalized)}
                </div>
                ${this.#addTemplate(index + 1, "below")}
            </div>
        `;
  }

  /**
   * Builds the label and available editing controls for a block.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {string} - The editor markup for this block control.
   */
  #headerTemplate(block) {
    return `
            <div class="block-editor-header">
                <span class="block-editor-label">${this.#label(block)}</span>
                ${this.#hasTools() ? this.#toolsTemplate(block) : ""}
            </div>
        `;
  }

  /**
   * Builds the actions that operate on one block.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {string} - The editor markup for this block control.
   */
  #toolsTemplate(block) {
    return `
            <div class="block-editor-tools">
                ${RICH_TEXT_BLOCKS.has(block.type) ? this.#inlineToolbarTemplate() : ""}
                <div class="block-editor-settings">
                    ${block.type === "heading" ? this.#headingLevelTemplate(block) : ""}
                    ${block.type === "code" ? this.#codeLanguageTemplate(block) : ""}
                    ${this.#typeTemplate(block)}
                    <button type="button" class="btn btn-sm btn-link text-danger block-editor-remove" data-action="block-editor#deleteBlock" ${this.#disabledAttr()}>Delete</button>
                </div>
            </div>
        `;
  }

  /**
   * Builds an insert control for the gap above or below a block.
   *
   * @param {number} index - The zero-based position in the editor or row collection.
   * @param {string} position - The placement of the insert affordance relative to the row.
   * @returns {string} - The editor markup for this block control.
   */
  #addTemplate(index, position) {
    if (!this.#hasTools()) {
      return "";
    }

    const type = this.#availableTypes().includes("paragraph") ? "paragraph" : this.#availableTypes()[0];
    const label = `Add ${BLOCKS[type].title.toLowerCase()} ${position === "above" ? "above" : "below"}`;

    return `
            <div class="block-editor-add block-editor-add-${position}">
                <button type="button"
                        class="block-editor-add-button"
                        title="${label}"
                        aria-label="${label}"
                        data-action="block-editor#insertParagraph"
                        data-insert-index="${index}"
                        ${this.#disabledAttr()}>+</button>
            </div>
        `;
  }

  /**
   * Builds the formatting controls for a rich-text surface.
   *
   * @returns {string} - The editor markup for this block control.
   */
  #inlineToolbarTemplate() {
    return `
            <div class="block-editor-inline-toolbar" aria-label="Inline formatting">
                ${INLINE_BUTTONS.map(
                  ([
                    command,
                    label,
                  ]) => `
                    <button type="button"
                            class="block-editor-inline-button"
                            data-action="mousedown->block-editor#formatInline"
                            data-inline-command="${command}"
                            ${this.#disabledAttr()}>
                        ${label}
                    </button>
                `,
                ).join("")}
            </div>
        `;
  }

  /**
   * Builds the field for adding or editing a selected link.
   *
   * @returns {string} - The editor markup for this block control.
   */
  #linkEditorTemplate() {
    return `
            <div class="block-editor-link-editor" data-link-editor="true" hidden>
                <input type="url" class="form-control form-control-sm" data-link-url="true" placeholder="https://example.com">
                <button type="button" class="btn btn-sm btn-primary" data-action="mousedown->block-editor#applyLink">Apply</button>
                <button type="button" class="btn btn-sm btn-light" data-action="mousedown->block-editor#unlink">Unlink</button>
                <button type="button" class="btn btn-sm btn-link" data-action="mousedown->block-editor#cancelLink">Cancel</button>
            </div>
        `;
  }

  /**
   * Selects the editing surface appropriate for the block type.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {unknown} - The editor markup for this block control.
   */
  #bodyTemplate(block) {
    if (block.type === "image") {
      return this.#imageTemplate(block);
    }

    if (block.type === "code") {
      return this.#codeTemplate(block);
    }

    if (block.type === "embed") {
      return this.#embedTemplate(block);
    }

    if (block.type === "list") {
      return this.#listTemplate(block);
    }

    return this.#textTemplate(block);
  }

  /**
   * Builds the editable surface for paragraph, quote or heading content.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {string} - The editor markup for this block control.
   */
  #textTemplate(block) {
    const tag = block.type === "heading" ? this.#headingTag(block.level) : "p";
    const html = sanitizeInlineHtml(block.html ?? textToHtml(block.text ?? ""));

    return `
            <div class="block-editor-rich-text">
                <${tag}
                    class="block-editor-body block-editor-${block.type}"
                    data-block-content="true"
                    data-placeholder="${escapeAttribute(this.#placeholder(block.type))}"
                    data-action="input->block-editor#updateText keydown->block-editor#keydown paste->block-editor#paste"
                    contenteditable="${!this.#isLocked()}"
                    spellcheck="true">${html}</${tag}>
            </div>
        `;
  }

  /**
   * Builds the editable entries for a list block.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {string} - The editor markup for this block control.
   */
  #listTemplate(block) {
    const placeholder = escapeAttribute(this.#placeholder("list"));

    const items = this.#compactListItems(block.items)
      .map((item, index) => {
        const attribute = index === 0 ? ` data-placeholder="${placeholder}"` : "";

        return `<li${attribute}>${escapeHtml(item)}</li>`;
      })
      .join("");

    return `<ul class="block-editor-body block-editor-list" data-block-content="true" data-placeholder="${placeholder}" data-action="input->block-editor#updateList keydown->block-editor#keydown paste->block-editor#paste" contenteditable="${!this.#isLocked()}">${items}</ul>`;
  }

  /**
   * Builds the image preview and associated file picker.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {string} - The editor markup for this block control.
   */
  #imageTemplate(block) {
    return `
            <div class="block-editor-image">
                ${imageSource(block.src) ? `<img src="${escapeAttribute(imageSource(block.src))}" alt="${escapeAttribute(block.alt ?? "")}">` : ""}
                <div class="block-editor-image-actions">
                    <button type="button" class="btn btn-sm btn-light" data-action="block-editor#chooseImage" ${this.#disabledAttr()}>
                        ${block.src ? "Replace image" : "Upload image"}
                    </button>
                    <span class="block-editor-image-name">${escapeHtml(block.name || block.src || this.#placeholder("image"))}</span>
                    <span class="small text-muted" data-upload-status role="status" aria-live="polite"></span>
                    <input type="file" accept="image/*" class="d-none" data-action="change->block-editor#uploadImage" ${this.#disabledAttr()}>
                </div>
            </div>
        `;
  }

  /**
   * Builds the source input for a code block.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {string} - The editor markup for this block control.
   */
  #codeTemplate(block) {
    return `
            <div class="block-editor-code">
                <textarea class="form-control block-editor-code-input"
                          rows="6"
                          placeholder="${escapeAttribute(this.#placeholder("code"))}"
                          data-action="input->block-editor#updateCode"
                          ${this.#readonlyAttr()}
                          ${this.#disabledAttr()}>${escapeHtml(block.code ?? "")}</textarea>
            </div>
        `;
  }

  /**
   * Builds the video URL input and its preview.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {string} - The editor markup for this block control.
   */
  #embedTemplate(block) {
    return `
            <div class="block-editor-embed">
                <input type="url"
                       class="form-control form-control-sm block-editor-embed-input"
                       placeholder="${escapeAttribute(this.#placeholder("embed"))}"
                       value="${escapeAttribute(block.url ?? "")}"
                       data-action="input->block-editor#updateEmbed"
                       ${this.#readonlyAttr()}
                       ${this.#disabledAttr()}>
                <div class="block-editor-embed-preview" data-embed-preview="true">${block.html || ""}</div>
            </div>
        `;
  }

  /**
   * Builds the selector for converting a block to another supported format.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {string} - The editor markup for this block control.
   */
  #typeTemplate(block) {
    const types = this.#availableTypes();

    if (types.length === 0) {
      return "";
    }

    if (!types.includes(block.type)) {
      types.push(block.type);
    }

    return `
            <select class="form-select form-select-sm block-editor-type"
                    data-action="change->block-editor#changeType"
                    ${this.#disabledAttr()}>
                ${types
                  .map(
                    (type) => `
                    <option value="${type}" ${type === block.type ? "selected" : ""}>
                        ${escapeHtml(BLOCKS[type]?.title ?? type)}
                    </option>
                `,
                  )
                  .join("")}
            </select>
        `;
  }

  /**
   * Builds the selector for the heading hierarchy.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {string} - The editor markup for this block control.
   */
  #headingLevelTemplate(block) {
    return `
            <select class="form-select form-select-sm block-editor-heading-level"
                    data-action="change->block-editor#changeHeadingLevel"
                    ${this.#disabledAttr()}>
                ${HEADING_LEVELS.map(
                  (level) => `
                    <option value="${level}" ${level === this.#headingLevel(block.level) ? "selected" : ""}>
                        H${level}
                    </option>
                `,
                ).join("")}
            </select>
        `;
  }

  /**
   * Builds the syntax-language selector for a code block.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {string} - The editor markup for this block control.
   */
  #codeLanguageTemplate(block) {
    return `
            <input type="text"
                   class="form-control form-control-sm block-editor-code-language"
                   placeholder="Language"
                   value="${escapeAttribute(block.language ?? "")}"
                   data-action="input->block-editor#updateCodeLanguage"
                   ${this.#readonlyAttr()}
                   ${this.#disabledAttr()}>
        `;
  }

  /**
   * Places a block at the requested position and refreshes the editor.
   *
   * @param {number} index - The zero-based position in the editor or row collection.
   * @param {object} block - The block record from the editor document.
   */
  #insertAt(index, block) {
    const insertAt = Math.min(this.blocks.length, Math.max(0, index));

    this.blocks.splice(insertAt, 0, this.#normalize(block));
    this.#commitAndFocus(insertAt);
  }

  /**
   * Places a block immediately after the current block.
   *
   * @param {number} index - The zero-based position in the editor or row collection.
   * @param {object} block - The block record from the editor document.
   */
  #insertAfter(index, block) {
    const insertAt = Math.min(this.blocks.length, Math.max(0, index) + 1);

    this.blocks.splice(insertAt, 0, this.#normalize(block));
    this.#commitAndFocus(insertAt);
  }

  /**
   * Removes a block and retains an editable row when necessary.
   *
   * @param {number} index - The zero-based position in the editor or row collection.
   */
  #deleteAt(index) {
    this.blocks.splice(index, 1);

    if (this.blocks.length === 0) {
      this.blocks = [
        { ...DEFAULT_BLOCK },
      ];
    }

    this.#commitAndFocus(Math.max(0, index - 1));
  }

  /**
   * Replaces the selected block using a transformation of its current value.
   *
   * @param {number | Event} source - The block index or event that identifies the active row.
   * @param {(block: object) => object} transform - The operation that produces the replacement block.
   */
  #replaceBlock(source, transform) {
    this.#withBlock(source, (block, index) => {
      const nextBlock = transform(block, index);

      if (!nextBlock) {
        return;
      }

      this.blocks[index] = { ...block, ...this.#normalize(nextBlock) };
      this.#commit();
    });
  }

  /**
   * Merges field changes into the selected block and optionally rerenders it.
   *
   * @param {number | Event} source - The block index or event that identifies the active row.
   * @param {object} patch - The field updates to merge into the existing block.
   * @param {object} [options] - The configuration for the operation.
   */
  #patchBlock(source, patch, options = {}) {
    if (!this.#canEdit()) {
      return;
    }

    this.#withBlock(source, (block, index) => {
      const attributes = typeof patch === "function" ? patch(block, index) : patch;

      if (!attributes) {
        return;
      }

      Object.assign(block, attributes);
      options.render ? this.#commit() : this.#sync();
    });
  }

  /**
   * Runs a callback only when its source identifies an existing block.
   *
   * @param {number | Event} source - The block index or event that identifies the active row.
   * @param {(block: object, index: number) => void} callback - The operation to run for the resolved block and its index.
   * @returns {unknown} - Runs a callback only when its source identifies an existing block.
   */
  #withBlock(source, callback) {
    const index = this.#blockIndex(source);
    const block = index === null ? null : this.blocks[index];

    return this.#supportedBlock(block) ? callback(block, index) : null;
  }

  /**
   * Synchronizes the hidden field and refreshes the canvas.
   */
  #commit() {
    this.#sync();
    this.#render();
  }

  /**
   * Commits the edited document and restores focus to the requested row.
   *
   * @param {number} index - The zero-based position in the editor or row collection.
   */
  #commitAndFocus(index) {
    this.#commit();
    this.#focusWhenReady(index);
  }

  /**
   * Serializes the document to the form control and signals a change.
   */
  #sync() {
    this.textareaTarget.value = JSON.stringify({
      ...this.documentData,
      blocks: this.blocks,
    });
    this.textareaTarget.dispatchEvent(new Event("change", { bubbles: true }));
  }

  /**
   * Reads saved blocks while retaining unrecognized or invalid source data.
   *
   * @param {string} [value] - The value supplied by the current field or editing action.
   * @returns {unknown[]} - Saved blocks while retaining unrecognized or invalid source data.
   */
  #parseBlocks(value = "") {
    try {
      const source = value === "" ? '{"blocks":[]}' : value;
      const parsed = JSON.parse(source);
      const isObject = parsed !== null && typeof parsed === "object" && !Array.isArray(parsed);

      if (isObject && Array.isArray(parsed.blocks)) {
        this.documentData = parsed;

        return parsed.blocks.length > 0
          ? parsed.blocks
          : [
              { ...DEFAULT_BLOCK },
            ];
      }
    } catch {
      // Keep malformed source intact rather than replacing it with an empty document.
    }

    return [];
  }

  /**
   * Checks whether the editor understands the block and its known fields.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {boolean} - Whether the editor can interpret the block without losing data.
   */
  #supportedBlock(block) {
    const hasObjectShape = block !== null && typeof block === "object" && !Array.isArray(block);

    if (!hasObjectShape || !Object.hasOwn(BLOCKS, block.type) || typeof block.type !== "string") {
      return false;
    }

    const stringFields = BLOCK_TEXT_FIELDS[block.type] ?? [
      "text",
      "html",
    ];

    if (stringFields.some((key) => !(block[key] === undefined || typeof block[key] === "string"))) {
      return false;
    }

    if (block.type === "heading") {
      return [
        "undefined",
        "number",
        "string",
      ].includes(typeof block.level);
    }

    if (block.type === "list" && block.items !== undefined) {
      return Array.isArray(block.items) && block.items.every((item) => typeof item === "string");
    }

    return true;
  }

  /**
   * Builds a display representation with safe defaults for missing fields.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {object} - A display representation with safe defaults for missing fields.
   */
  #normalize(block) {
    if (!block || typeof block !== "object") {
      return { ...DEFAULT_BLOCK };
    }

    if (
      [
        "image",
        "code",
      ].includes(block.type)
    ) {
      return this.#normalizeFileBlock(block);
    }

    if (block.type === "embed") {
      const url = asText(block.url);

      return {
        type: "embed",
        url,
        html: embedHtml(url),
      };
    }

    if (block.type === "list") {
      const items = Array.isArray(block.items)
        ? block.items
        : [
            "",
          ];

      return {
        type: "list",
        items: this.#compactListItems(items),
      };
    }

    return this.#normalizeText(block);
  }

  /**
   * Supplies empty string defaults for image and code fields.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {object} - Supplies empty string defaults for image and code fields.
   */
  #normalizeFileBlock(block) {
    if (block.type === "image") {
      return {
        type: "image",
        src: asText(block.src),
        alt: asText(block.alt),
        name: asText(block.name),
      };
    }

    return {
      type: "code",
      language: asText(block.language),
      code: asText(block.code),
    };
  }

  /**
   * Builds sanitized display markup for paragraphs, quotes and headings.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {object} - Sanitized display markup for paragraphs, quotes and headings.
   */
  #normalizeText(block) {
    const text = asText(block.text);
    const html = sanitizeInlineHtml(block.html ?? textToHtml(text));

    if (block.type === "heading") {
      return {
        type: "heading",
        level: this.#headingLevel(block.level, block.tag),
        text,
        html,
      };
    }

    if (block.type === "quote") {
      return {
        type: "quote",
        text,
        html,
      };
    }

    return {
      type: "paragraph",
      text,
      html,
    };
  }

  /**
   * Builds a new block from its type defaults and supplied values.
   *
   * @param {string} type - The selected block type or notification style.
   * @param {object} [attributes] - Fields to override on the block or generated element.
   * @returns {object} - A new block from its type defaults and supplied values.
   */
  #newBlock(type, attributes = {}) {
    const base = {
      heading: { type: "heading", level: 2, text: "", html: "" },
      quote: { type: "quote", text: "", html: "" },
      list: {
        type: "list",
        items: [
          "",
        ],
      },
      image: { type: "image", src: "", alt: "", name: "" },
      code: { type: "code", language: "", code: "" },
      embed: { type: "embed", url: "", html: "" },
      paragraph: { ...DEFAULT_BLOCK },
    }[type] ?? { ...DEFAULT_BLOCK };

    return {
      ...base,
      ...attributes,
    };
  }

  /**
   * Translates the current content to the selected block format.
   *
   * @param {object} block - The block record from the editor document.
   * @param {string} type - The selected block type or notification style.
   * @returns {object} - Translates the current content to the selected block format.
   */
  #convertBlock(block, type) {
    const text = this.#blockText(block);

    const isKeepsHtml = [
      "paragraph",
      "heading",
      "quote",
    ].includes(block.type);

    const existingHtml = isKeepsHtml ? block.html : undefined;
    const html = existingHtml ?? textToHtml(text);

    if (type === "list") {
      return {
        type: "list",
        items: block.type === "list" ? block.items : text.split("\n").filter((item) => item.trim() !== ""),
      };
    }

    if (type === "image") {
      return this.#newBlock("image", {
        src: block.type === "image" ? block.src : "",
        alt: text,
      });
    }

    if (type === "code") {
      return this.#newBlock("code", {
        code: block.type === "code" ? block.code : text,
        language: block.type === "code" ? block.language : "",
      });
    }

    if (type === "embed") {
      return this.#newBlock("embed", {
        url: block.type === "embed" ? block.url : "",
      });
    }

    return this.#newBlock(type, { text, html });
  }

  /**
   * Finds the plain-text representation used when converting a block.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {string} - The plain-text representation used when converting a block.
   */
  #blockText(block) {
    if (block.type === "list") {
      return (block.items ?? []).join("\n");
    }

    if (block.type === "code") {
      return block.code ?? "";
    }

    const text = block.text ?? block.alt;

    return text ?? block.url ?? "";
  }

  /**
   * Removes an empty block when the caret is at its start.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @param {number} index - The zero-based position in the editor or row collection.
   */
  #deleteEmptyBlock(event, index) {
    const content = this.#contentFromEvent(event);

    if (!(this.#isEmpty(content) && this.#isSelectionAtStart(content))) {
      return;
    }

    event.preventDefault();
    this.#deleteAt(index);
  }

  /**
   * Handles Enter when the current block supports a following text row.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @param {number} index - The zero-based position in the editor or row collection.
   * @param {object} block - The block record from the editor document.
   */
  #insertAfterEnter(event, index, block) {
    if (block.type === "list" && !this.#isEmpty(event.target)) {
      return;
    }

    event.preventDefault();
    this.#insertAfter(index, this.#newBlock("paragraph"));
  }

  /**
   * Resolves and validates a block index from an event or numeric position.
   *
   * @param {number | Event} source - The block index or event that identifies the active row.
   * @returns {number | null} - And validates a block index from an event or numeric position.
   */
  #blockIndex(source) {
    if (Number.isSafeInteger(source)) {
      const isInRange = source >= 0 && source < this.blocks.length;

      return isInRange ? source : null;
    }

    return this.#indexFromEvent(source);
  }

  /**
   * Reads the block index from the nearest editor row.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {number | null} - The block index from the nearest editor row.
   */
  #indexFromEvent(event) {
    const index = Number(this.#blockElement(event)?.dataset.blockIndex);

    const isInRange = Number.isSafeInteger(index) && index >= 0 && index < this.blocks.length;

    return isInRange ? index : null;
  }

  /**
   * Finds the row containing the event target.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {Element | null | undefined} - The row containing the event target.
   */
  #blockElement(event) {
    return event?.target?.closest("[data-block='true']");
  }

  /**
   * Finds the editable content containing the event target.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {Element | null} - The editable content containing the event target.
   */
  #contentFromEvent(event) {
    return event.target.closest(EDITABLE_SELECTOR);
  }

  /**
   * Finds the requested insertion position or the end of the document.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {number} - The requested insertion position or the end of the document.
   */
  #insertIndexFromEvent(event) {
    const index = Number(event.currentTarget.dataset.insertIndex);

    return Number.isSafeInteger(index) ? index : this.blocks.length;
  }

  /**
   * Moves focus to the editable field in a given row.
   *
   * @param {number} index - The zero-based position in the editor or row collection.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  #focus(index) {
    const field = this.canvasTarget.querySelector(
      `[data-block-index="${index}"] [data-block-content="true"], ` +
        `[data-block-index="${index}"] textarea, ` +
        `[data-block-index="${index}"] input[type="url"]`,
    );

    if (!field) {
      return false;
    }

    field.focus({ preventScroll: true });

    if (field.matches("[contenteditable='true']")) {
      this.#placeCaretAtEnd(field);
    }

    return document.activeElement === field;
  }

  /**
   * Schedules focus after the refreshed canvas has been painted.
   *
   * @param {number} index - The zero-based position in the editor or row collection.
   */
  #focusWhenReady(index) {
    requestAnimationFrame(() => {
      if (this.connected) {
        this.#focus(index);
      }
    });
  }

  /**
   * Moves the browser selection to the end of an editable field.
   *
   * @param {HTMLElement} element - The element associated with the current operation.
   */
  #placeCaretAtEnd(element) {
    const range = document.createRange();
    const selection = getSelection();

    range.selectNodeContents(element);
    range.collapse(false);
    selection?.removeAllRanges();
    selection?.addRange(range);
  }

  /**
   * Finds the editor surface that currently holds browser focus.
   *
   * @returns {Element | null} - The editor surface that currently holds browser focus.
   */
  #focusedEditable() {
    return document.activeElement?.matches(EDITABLE_SELECTOR) ? document.activeElement : null;
  }

  /**
   * Saves the selected range and opens its URL field.
   *
   * @param {HTMLElement} editable - The contenteditable element associated with the block.
   */
  #openLinkEditor(editable) {
    const selection = getSelection();
    const range = this.#rangeInEditable(selection, editable);

    if (!range) {
      return;
    }

    const clickedAnchor = selection.anchorNode?.parentElement?.closest("a");
    const anchor = clickedAnchor ?? range.commonAncestorContainer.parentElement?.closest("a");

    const editor = editable.closest(".block-editor-content")?.querySelector(LINK_EDITOR_SELECTOR);
    const input = editor?.querySelector(LINK_URL_SELECTOR);

    if (!input) {
      return;
    }

    this.#closeLinkEditor();
    this.pendingLinkRange = range.cloneRange();
    this.pendingLinkAnchor = editable.contains(anchor) ? anchor : null;
    input.value = this.pendingLinkAnchor?.getAttribute("href") ?? "";
    editor.hidden = false;
    input.focus();
    input.select();
  }

  /**
   * Accepts the current browser range only if it belongs to the editable surface.
   *
   * @param {Selection | null} selection - The browser selection captured for the current editing action.
   * @param {HTMLElement} editable - The contenteditable element associated with the block.
   * @returns {Range | null} - The current browser range only if it belongs to the editable surface.
   */
  #rangeInEditable(selection, editable) {
    if (!selection?.rangeCount || !editable.contains(selection.anchorNode)) {
      return null;
    }

    return selection.getRangeAt(0);
  }

  /**
   * Hides the URL editor and clears any saved link selection.
   */
  #closeLinkEditor() {
    for (const editor of this.canvasTarget.querySelectorAll(LINK_EDITOR_SELECTOR)) {
      editor.hidden = true;
    }

    this.pendingLinkRange = null;
    this.pendingLinkAnchor = null;
  }

  /**
   * Applies the URL to the saved anchor or inserts a new anchor.
   *
   * @param {string} url - The URL supplied to the current operation.
   */
  #writeLink(url) {
    const anchor = this.pendingLinkAnchor ?? document.createElement("a");
    anchor.href = url;
    anchor.rel = "noopener noreferrer";
    anchor.target = "_blank";

    if (!this.pendingLinkRange || this.pendingLinkAnchor) {
      return;
    }

    anchor.textContent = this.pendingLinkRange.collapsed ? url : this.pendingLinkRange.toString();
    this.pendingLinkRange.deleteContents();
    this.pendingLinkRange.insertNode(anchor);
  }

  /**
   * Finds the floating URL editor that received the event.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {Element | null | undefined} - The floating URL editor that received the event.
   */
  #linkEditorFromEvent(event) {
    return event.currentTarget.closest("[data-link-editor='true']");
  }

  /**
   * Finds the rich-text surface associated with a URL editor.
   *
   * @param {HTMLElement} editor - The link editor panel belonging to this block.
   * @returns {Element | null | undefined} - The rich-text surface associated with a URL editor.
   */
  #editableForLinkEditor(editor) {
    return editor?.closest(".block-editor-content")?.querySelector(EDITABLE_SELECTOR);
  }

  /**
   * Resolves configured block tools and the default set of types.
   *
   * @returns {string[]} - Configured block tools and the default set of types.
   */
  #availableTypes() {
    const types = (this.toolsValue ?? [])
      .map((tool) => tool?.type)
      .filter((type) => Object.hasOwn(BLOCKS, type));

    const configured = types.length > 0 || this.hasToolsValue;

    return configured ? types : Object.keys(BLOCKS);
  }

  /**
   * Checks whether the current editing state allows block controls.
   *
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  #hasTools() {
    return this.#canEdit() && this.#availableTypes().length > 0;
  }

  /**
   * Selects the label shown in the block header.
   *
   * @param {object} block - The block record from the editor document.
   * @returns {string} - The label shown in the block header.
   */
  #label(block) {
    if (block.type === "heading") {
      return `H${this.#headingLevel(block.level)}`;
    }

    return BLOCKS[block.type]?.shortcut ?? block.type;
  }

  /**
   * Finds the hint shown for an empty block of the given type.
   *
   * @param {string} type - The selected block type or notification style.
   * @returns {string} - The hint shown for an empty block of the given type.
   */
  #placeholder(type) {
    return PLACEHOLDERS[type] ?? "Write something useful";
  }

  /**
   * Trims list entries and retains one editable entry for an empty list.
   *
   * @param {string[]} items - The entries stored in a list block.
   * @returns {string[]} - Trims list entries and retains one editable entry for an empty list.
   */
  #compactListItems(items) {
    const compacted = items.map((item) => asText(item).trim());

    while (compacted.length > 1 && compacted.at(-1) === "") {
      compacted.pop();
    }

    return compacted.length > 0
      ? compacted
      : [
          "",
        ];
  }

  /**
   * Interprets a saved heading level or a legacy heading tag.
   *
   * @param {number | string} level - The configured depth of a heading.
   * @param {string} tag - A heading tag retained in older block documents.
   * @returns {number} - Interprets a saved heading level or a legacy heading tag.
   */
  #headingLevel(level, tag) {
    const parsed = Number(level ?? asText(tag).replace("h", ""));

    return HEADING_LEVELS.includes(parsed) ? parsed : 2;
  }

  /**
   * Builds the HTML tag for the normalized heading depth.
   *
   * @param {number | string} level - The configured depth of a heading.
   * @returns {string} - The HTML tag for the normalized heading depth.
   */
  #headingTag(level) {
    return `h${this.#headingLevel(level)}`;
  }

  /**
   * Treats whitespace-only editable content as empty.
   *
   * @param {HTMLElement} element - The element associated with the current operation.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  #isEmpty(element) {
    return (element?.textContent ?? "").replaceAll(/\s+/g, "").length === 0;
  }

  /**
   * Checks whether the browser caret is at the start of the field.
   *
   * @param {HTMLElement} element - The element associated with the current operation.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  #isSelectionAtStart(element) {
    const selection = getSelection();

    if (!selection || selection.rangeCount === 0 || !element) {
      return false;
    }

    const range = selection.getRangeAt(0);

    if (!range.collapsed || !element.contains(range.startContainer)) {
      return false;
    }

    const probe = range.cloneRange();
    probe.selectNodeContents(element);
    probe.setEnd(range.startContainer, range.startOffset);

    return probe.toString().length === 0;
  }

  /**
   * Checks whether the editor has a valid document and accepts changes.
   *
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  #canEdit() {
    return this.documentData !== null && !this.#isLocked();
  }

  /**
   * Detects read-only or disabled editor state.
   *
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  #isLocked() {
    return this.readonlyValue || this.disabledValue;
  }

  /**
   * Builds the disabled attribute for controls that cannot be used.
   *
   * @returns {string} - The disabled attribute for controls that cannot be used.
   */
  #disabledAttr() {
    return this.#isLocked() ? "disabled" : "";
  }

  /**
   * Builds the readonly attribute for text surfaces.
   *
   * @returns {string} - The readonly attribute for text surfaces.
   */
  #readonlyAttr() {
    return this.readonlyValue ? "readonly" : "";
  }

  /**
   * Sends a bubbling input event after a programmatic rich-text change.
   *
   * @param {HTMLElement} editable - The contenteditable element associated with the block.
   */
  #syncEditable(editable) {
    editable.dispatchEvent(new Event("input", { bubbles: true }));
  }
}
