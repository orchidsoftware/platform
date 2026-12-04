import {
  asText,
  embedHtml,
  htmlAttribute,
  escapeHtml,
  imageSource,
  linkUrl,
  sanitizeInlineHtml,
  textToHtml,
} from "../block_editor_content";
import { uploadFile } from "../helpers/upload";

import AppController from "./application_controller";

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

  connect() {
    this.documentData = null;
    this.blocks = this.#parseBlocks(this.textareaTarget.value);
    this.uploads = new WeakMap();
    this.connected = true;
    this.pendingLinkRange = null;
    this.pendingLinkAnchor = null;

    this.#render();
  }

  disconnect() {
    this.connected = false;
    this.pendingLinkRange = null;
    this.pendingLinkAnchor = null;
  }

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

  #removeSelectedLink() {
    if (!this.pendingLinkAnchor) {
      document.execCommand("unlink", false);

      return;
    }

    this.pendingLinkAnchor.replaceWith(document.createTextNode(this.pendingLinkAnchor.textContent ?? ""));
  }

  cancelLink(event) {
    event.preventDefault();
    this.#closeLinkEditor();
  }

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

  updateText(event) {
    if (!this.#canEdit()) {
      return;
    }

    this.#patchBlock(event, {
      text: event.target.textContent ?? "",
      html: sanitizeInlineHtml(event.target.innerHTML),
    });
  }

  updateList(event) {
    const items = [
      ...event.target.querySelectorAll("li"),
    ].map((item) => item.textContent ?? "");

    this.#patchBlock(event, { items: this.#compactListItems(items) });
  }

  chooseImage(event) {
    event.preventDefault();

    if (!this.#canEdit()) {
      return;
    }

    this.#blockElement(event)?.querySelector("input[type='file']")?.click();
  }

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

  #uploadStatus(block, message) {
    const index = this.blocks.indexOf(block);

    const status = this.canvasTarget.querySelector?.(
      `[data-block-index="${CSS.escape(index)}"] [data-upload-status]`,
    );

    if (status) {
      status.textContent = message;
    }
  }

  updateCode(event) {
    this.#patchBlock(event, { code: event.target.value });
  }

  updateCodeLanguage(event) {
    this.#patchBlock(event, { language: event.target.value.trim() });
  }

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

  #headerTemplate(block) {
    return `
            <div class="block-editor-header">
                <span class="block-editor-label">${this.#label(block)}</span>
                ${this.#hasTools() ? this.#toolsTemplate(block) : ""}
            </div>
        `;
  }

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

  #textTemplate(block) {
    const tag = block.type === "heading" ? this.#headingTag(block.level) : "p";
    const html = sanitizeInlineHtml(block.html ?? textToHtml(block.text ?? ""));

    return `
            <div class="block-editor-rich-text">
                <${tag}
                    class="block-editor-body block-editor-${block.type}"
                    data-block-content="true"
                    ${htmlAttribute("data-placeholder", this.#placeholder(block.type))}
                    data-action="input->block-editor#updateText keydown->block-editor#keydown paste->block-editor#paste"
                    contenteditable="${!this.#isLocked()}"
                    spellcheck="true">${html}</${tag}>
            </div>
        `;
  }

  #listTemplate(block) {
    const placeholder = htmlAttribute("data-placeholder", this.#placeholder("list"));

    const items = this.#compactListItems(block.items)
      .map((item, index) => {
        const attribute = index === 0 ? ` ${placeholder}` : "";

        return `<li${attribute}>${escapeHtml(item)}</li>`;
      })
      .join("");

    return `<ul class="block-editor-body block-editor-list" data-block-content="true" ${placeholder} data-action="input->block-editor#updateList keydown->block-editor#keydown paste->block-editor#paste" contenteditable="${!this.#isLocked()}">${items}</ul>`;
  }

  #imageTemplate(block) {
    const source = imageSource(block.src);

    return `
            <div class="block-editor-image">
                ${source ? `<img ${htmlAttribute("src", source)} ${htmlAttribute("alt", block.alt)}>` : ""}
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

  #codeTemplate(block) {
    return `
            <div class="block-editor-code">
                <textarea class="form-control block-editor-code-input"
                          rows="6"
                          ${htmlAttribute("placeholder", this.#placeholder("code"))}
                          data-action="input->block-editor#updateCode"
                          ${this.#readonlyAttr()}
                          ${this.#disabledAttr()}>${escapeHtml(block.code ?? "")}</textarea>
            </div>
        `;
  }

  #embedTemplate(block) {
    return `
            <div class="block-editor-embed">
                <input type="url"
                       class="form-control form-control-sm block-editor-embed-input"
                       ${htmlAttribute("placeholder", this.#placeholder("embed"))}
                       ${htmlAttribute("value", block.url)}
                       data-action="input->block-editor#updateEmbed"
                       ${this.#readonlyAttr()}
                       ${this.#disabledAttr()}>
                <div class="block-editor-embed-preview" data-embed-preview="true">${block.html || ""}</div>
            </div>
        `;
  }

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

  #codeLanguageTemplate(block) {
    return `
            <input type="text"
                   class="form-control form-control-sm block-editor-code-language"
                   placeholder="Language"
                   ${htmlAttribute("value", block.language)}
                   data-action="input->block-editor#updateCodeLanguage"
                   ${this.#readonlyAttr()}
                   ${this.#disabledAttr()}>
        `;
  }

  #insertAt(index, block) {
    const insertAt = Math.min(this.blocks.length, Math.max(0, index));

    this.blocks.splice(insertAt, 0, this.#normalize(block));
    this.#commitAndFocus(insertAt);
  }

  #insertAfter(index, block) {
    const insertAt = Math.min(this.blocks.length, Math.max(0, index) + 1);

    this.blocks.splice(insertAt, 0, this.#normalize(block));
    this.#commitAndFocus(insertAt);
  }

  #deleteAt(index) {
    this.blocks.splice(index, 1);

    if (this.blocks.length === 0) {
      this.blocks = [
        { ...DEFAULT_BLOCK },
      ];
    }

    this.#commitAndFocus(Math.max(0, index - 1));
  }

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

  #withBlock(source, callback) {
    const index = this.#blockIndex(source);
    const block = index === null ? null : this.blocks[index];

    return this.#supportedBlock(block) ? callback(block, index) : null;
  }

  #commit() {
    this.#sync();
    this.#render();
  }

  #commitAndFocus(index) {
    this.#commit();
    this.#focusWhenReady(index);
  }

  #sync() {
    this.textareaTarget.value = JSON.stringify({
      ...this.documentData,
      blocks: this.blocks,
    });
    this.textareaTarget.dispatchEvent(new Event("change", { bubbles: true }));
  }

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

  #deleteEmptyBlock(event, index) {
    const content = this.#contentFromEvent(event);

    if (!(this.#isEmpty(content) && this.#isSelectionAtStart(content))) {
      return;
    }

    event.preventDefault();
    this.#deleteAt(index);
  }

  #insertAfterEnter(event, index, block) {
    if (block.type === "list" && !this.#isEmpty(event.target)) {
      return;
    }

    event.preventDefault();
    this.#insertAfter(index, this.#newBlock("paragraph"));
  }

  #blockIndex(source) {
    if (Number.isSafeInteger(source)) {
      const isInRange = source >= 0 && source < this.blocks.length;

      return isInRange ? source : null;
    }

    return this.#indexFromEvent(source);
  }

  #indexFromEvent(event) {
    const index = Number(this.#blockElement(event)?.dataset.blockIndex);

    const isInRange = Number.isSafeInteger(index) && index >= 0 && index < this.blocks.length;

    return isInRange ? index : null;
  }

  #blockElement(event) {
    return event?.target?.closest("[data-block='true']");
  }

  #contentFromEvent(event) {
    return event.target.closest(EDITABLE_SELECTOR);
  }

  #insertIndexFromEvent(event) {
    const index = Number(event.currentTarget.dataset.insertIndex);

    return Number.isSafeInteger(index) ? index : this.blocks.length;
  }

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

  #focusWhenReady(index) {
    requestAnimationFrame(() => {
      if (this.connected) {
        this.#focus(index);
      }
    });
  }

  #placeCaretAtEnd(element) {
    const range = document.createRange();
    const selection = getSelection();

    range.selectNodeContents(element);
    range.collapse(false);
    selection?.removeAllRanges();
    selection?.addRange(range);
  }

  #focusedEditable() {
    return document.activeElement?.matches(EDITABLE_SELECTOR) ? document.activeElement : null;
  }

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

  #rangeInEditable(selection, editable) {
    if (!selection?.rangeCount || !editable.contains(selection.anchorNode)) {
      return null;
    }

    return selection.getRangeAt(0);
  }

  #closeLinkEditor() {
    for (const editor of this.canvasTarget.querySelectorAll(LINK_EDITOR_SELECTOR)) {
      editor.hidden = true;
    }

    this.pendingLinkRange = null;
    this.pendingLinkAnchor = null;
  }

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

  #linkEditorFromEvent(event) {
    return event.currentTarget.closest("[data-link-editor='true']");
  }

  #editableForLinkEditor(editor) {
    return editor?.closest(".block-editor-content")?.querySelector(EDITABLE_SELECTOR);
  }

  #availableTypes() {
    const types = (this.toolsValue ?? [])
      .map((tool) => tool?.type)
      .filter((type) => Object.hasOwn(BLOCKS, type));

    const configured = types.length > 0 || this.hasToolsValue;

    return configured ? types : Object.keys(BLOCKS);
  }

  #hasTools() {
    return this.#canEdit() && this.#availableTypes().length > 0;
  }

  #label(block) {
    if (block.type === "heading") {
      return `H${this.#headingLevel(block.level)}`;
    }

    return BLOCKS[block.type]?.shortcut ?? block.type;
  }

  #placeholder(type) {
    return PLACEHOLDERS[type] ?? "Write something useful";
  }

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

  #headingLevel(level, tag) {
    const parsed = Number(level ?? asText(tag).replace("h", ""));

    return HEADING_LEVELS.includes(parsed) ? parsed : 2;
  }

  #headingTag(level) {
    return `h${this.#headingLevel(level)}`;
  }

  #isEmpty(element) {
    return (element?.textContent ?? "").replaceAll(/\s+/g, "").length === 0;
  }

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

  #canEdit() {
    return this.documentData !== null && !this.#isLocked();
  }

  #isLocked() {
    return this.readonlyValue || this.disabledValue;
  }

  #disabledAttr() {
    return this.#isLocked() ? "disabled" : "";
  }

  #readonlyAttr() {
    return this.readonlyValue ? "readonly" : "";
  }

  #syncEditable(editable) {
    editable.dispatchEvent(new Event("input", { bubbles: true }));
  }
}
