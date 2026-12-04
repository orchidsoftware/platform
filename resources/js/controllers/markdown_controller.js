import { defaultKeymap, history, historyKeymap, indentWithTab } from "@codemirror/commands";
import { markdown } from "@codemirror/lang-markdown";
import { HighlightStyle, bracketMatching, syntaxHighlighting } from "@codemirror/language";
import { EditorState, RangeSetBuilder, StateField } from "@codemirror/state";
import {
  Decoration,
  EditorView,
  ViewPlugin,
  drawSelection,
  highlightActiveLine,
  keymap,
  placeholder,
} from "@codemirror/view";
import { tags } from "@lezer/highlight";

import { uploadFile } from "../helpers/upload";

import AppController from "./application_controller";

const markdownHighlightStyle = HighlightStyle.define([
  { tag: tags.heading1, class: "cm-md-token-heading-1" },
  { tag: tags.heading2, class: "cm-md-token-heading-2" },
  { tag: tags.heading3, class: "cm-md-token-heading-3" },
  { tag: tags.heading4, class: "cm-md-token-heading-4" },
  { tag: tags.heading5, class: "cm-md-token-heading-5" },
  { tag: tags.heading6, class: "cm-md-token-heading-5" },
  { tag: tags.strong, class: "cm-md-token-strong" },
  { tag: tags.emphasis, class: "cm-md-token-emphasis" },
  { tag: tags.link, class: "cm-md-token-link" },
  { tag: tags.url, class: "cm-md-token-url" },
  { tag: tags.quote, class: "cm-md-token-quote" },
  { tag: tags.monospace, class: "cm-md-token-code" },
  { tag: tags.contentSeparator, class: "cm-md-token-separator" },
  { tag: tags.processingInstruction, class: "cm-md-token-markup" },
]);

const activeLineTheme = EditorView.theme({
  ".cm-activeLine": {
    backgroundColor: "transparent",
  },
  "&.cm-focused .cm-activeLine": {
    backgroundColor: "rgba(0, 0, 0, 0.04)",
  },
});

const headingLineDecorations = StateField.define({
  /**
   * Builds the initial decorations for the editor state.
   *
   * @param {import("@codemirror/state").EditorState} state - The CodeMirror state used to build the initial decorations.
   * @returns {unknown} - The initial decorations for the editor state.
   */
  create(state) {
    return buildHeadingLineDecorations(state.doc);
  },
  /**
   * Recomputes the decorations when CodeMirror changes the visible text.
   *
   * @param {import("@codemirror/state").RangeSet<Decoration>} decorations - The previous CodeMirror decoration set.
   * @param {import("@codemirror/state").Transaction} transaction - The CodeMirror transaction that changed the document.
   * @returns {unknown} - Recomputes the decorations when CodeMirror changes the visible text.
   */
  update(decorations, transaction) {
    if (!transaction.docChanged) {
      return decorations;
    }

    return buildHeadingLineDecorations(transaction.newDoc);
  },
  /**
   * Registers the markdown decoration field with CodeMirror.
   *
   * @param {import("@codemirror/state").StateField<unknown>} field - The state field supplying markdown decorations.
   * @returns {object} - Registers the markdown decoration field with CodeMirror.
   */
  provide(field) {
    return EditorView.decorations.from(field);
  },
});

const markdownMarkerDecorations = ViewPlugin.fromClass(
  class {
    /**
     * Initializes the decoration plugin from the current editor view.
     *
     * @param {EditorView} view - The CodeMirror view being decorated.
     */
    constructor(view) {
      this.decorations = buildMarkdownMarkerDecorations(view);
    }

    /**
     * Recomputes the decorations when CodeMirror changes the visible text.
     *
     * @param {import("@codemirror/view").ViewUpdate} update - The CodeMirror update delivered to the decoration plugin.
     */
    update(update) {
      if (update.docChanged || update.viewportChanged) {
        this.decorations = buildMarkdownMarkerDecorations(update.view);
      }
    }
  },
  {
    decorations: (value) => value.decorations,
  },
);

/**
 * Builds line decorations used to scale markdown heading rows.
 *
 * @param {import("@codemirror/state").Text} editorDocument - The CodeMirror document whose lines are inspected.
 * @returns {import("@codemirror/state").RangeSet<Decoration>} - Line decorations used to scale markdown heading rows.
 */
function buildHeadingLineDecorations(editorDocument) {
  const builder = new RangeSetBuilder();

  for (let index = 1; index <= editorDocument.lines; index++) {
    const line = editorDocument.line(index);
    const level = line.text.match(/^(#{1,5})\s/);

    if (level === null) {
      continue;
    }

    builder.add(line.from, line.from, Decoration.line({ class: `cm-md-heading-${level[1].length}` }));
  }

  return builder.finish();
}

/**
 * Builds token decorations for markdown markers not fully covered by tags.
 *
 * @param {EditorView} view - The CodeMirror view being decorated.
 * @returns {import("@codemirror/state").RangeSet<Decoration>} - Token decorations for markdown markers not fully covered by tags.
 */
function buildMarkdownMarkerDecorations(view) {
  const builder = new RangeSetBuilder();
  const marker = Decoration.mark({ class: "cm-md-marker" });
  const codeFence = Decoration.mark({ class: "cm-md-code-fence" });

  for (const { from, to } of view.visibleRanges) {
    const editorDocument = view.state.doc;

    for (let position = from; position <= to;) {
      const line = editorDocument.lineAt(position);
      addMarkerDecorations(builder, line, marker);

      if (line.text.startsWith("```")) {
        builder.add(line.from, line.to, codeFence);
      }

      position = line.to + 1;
    }
  }

  return builder.finish();
}

/**
 * Adds decorations for heading, quote and list markers in one line.
 *
 * @param {RangeSetBuilder<Decoration>} builder - The builder collecting the line decorations.
 * @param {import("@codemirror/state").Line} line - The document line whose marker ranges are inspected.
 * @param {Decoration} marker - The CodeMirror mark applied to markdown punctuation.
 */
function addMarkerDecorations(builder, line, marker) {
  const patterns = [
    /^(#{1,5})(?=\s)/,
    /^(\s*>)(?=\s|$)/,
    /^(\s*[-*+])(?=\s|$)/,
  ];

  for (const pattern of patterns) {
    const match = line.text.match(pattern);

    if (match) {
      builder.add(line.from, line.from + match[1].length, marker);
    }
  }
}

export default class MarkdownController extends AppController {
  static targets = [
    "editor",
    "textarea",
  ];

  /**
   * Initializes the CodeMirror markdown editor and form synchronization.
   */
  connect() {
    this.view = new EditorView({
      parent: this.editorTarget,
      state: EditorState.create({
        doc: this.textareaTarget.value,
        extensions: [
          history(),
          drawSelection(),
          highlightActiveLine(),
          bracketMatching(),
          syntaxHighlighting(markdownHighlightStyle),
          markdown(),
          activeLineTheme,
          headingLineDecorations,
          markdownMarkerDecorations,
          placeholder(this.#placeholder()),
          keymap.of([
            indentWithTab,
            ...historyKeymap,
            ...defaultKeymap,
          ]),
          EditorView.domEventHandlers({
            paste: (event) => this.#paste(event),
          }),
          EditorView.lineWrapping,
          EditorView.editable.of(!this.textareaTarget.readOnly && !this.textareaTarget.disabled),
          EditorView.updateListener.of((update) => {
            if (update.docChanged) {
              this.textareaTarget.value = update.state.doc.toString();
            }
          }),
        ],
      }),
    });
  }

  /**
   * Destroys the CodeMirror instance when Stimulus disconnects.
   */
  disconnect() {
    this.view?.destroy();
  }

  /**
   * Toggles an H1 markdown prefix on the selected line range.
   */
  headingOne() {
    this.#toggleLinePrefix("# ");
  }

  /**
   * Toggles an H2 markdown prefix on the selected line range.
   */
  headingTwo() {
    this.#toggleLinePrefix("## ");
  }

  /**
   * Toggles an H3 markdown prefix on the selected line range.
   */
  headingThree() {
    this.#toggleLinePrefix("### ");
  }

  /**
   * Toggles an H4 markdown prefix on the selected line range.
   */
  headingFour() {
    this.#toggleLinePrefix("#### ");
  }

  /**
   * Toggles an H5 markdown prefix on the selected line range.
   */
  headingFive() {
    this.#toggleLinePrefix("##### ");
  }

  /**
   * Wraps the current selection in markdown bold markers.
   */
  bold() {
    this.#wrapSelection("**", "**", "bold text");
  }

  /**
   * Wraps the current selection in markdown italic markers.
   */
  italic() {
    this.#wrapSelection("*", "*", "italic text");
  }

  /**
   * Wraps the current selection in markdown link syntax.
   */
  link() {
    this.#wrapSelection("[", "](https://)", "link text");
  }

  /**
   * Toggles a markdown blockquote prefix on the selected line range.
   */
  quote() {
    this.#toggleLinePrefix("> ");
  }

  /**
   * Wraps the current selection in a fenced markdown code block.
   */
  code() {
    this.#wrapSelection("```\n", "\n```", "");
  }

  /**
   * Toggles an unordered markdown list prefix on the selected line range.
   */
  list() {
    this.#toggleLinePrefix("- ");
  }

  /**
   * Toggles an ordered markdown list prefix on the selected line range.
   */
  orderedList() {
    this.#toggleLinePrefix("1. ");
  }

  /**
   * Opens the hidden file input used by the upload button.
   */
  showDialogUpload() {
    this.element.querySelector(".upload").click();
  }

  /**
   * Uploads the selected file and inserts it as markdown image syntax.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  async upload(event) {
    const input = event.target;
    const file = input.files[0];

    if (!file) {
      return;
    }

    try {
      const data = await uploadFile(this.prefix("/files"), file);
      this.#insertText(`![](${data.url})`);
    } catch (error) {
      console.warn(error);
    } finally {
      input.value = "";
    }
  }

  /**
   * Returns the configured placeholder for the hidden textarea.
   *
   * @returns {string} - The configured placeholder for the hidden textarea.
   */
  #placeholder() {
    return this.textareaTarget.getAttribute("placeholder") || "";
  }

  /**
   * Normalizes pasted markdown before inserting it into the editor.
   *
   * @param {ClipboardEvent} event - The browser event dispatched for the controller action.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  #paste(event) {
    const clipboard = this.#readClipboard(event);
    const text = this.#getClipboardText(clipboard);

    if (text === undefined || text === null || text.length === 0) {
      return false;
    }

    event.preventDefault();
    this.#insertText(this.#normalizePastedText(text));

    return true;
  }

  /**
   * Reads plain and HTML clipboard payloads.
   *
   * @param {ClipboardEvent} event - The browser event dispatched for the controller action.
   * @returns {{plain: string, html: string}} - Plain and HTML clipboard payloads.
   */
  #readClipboard(event) {
    const clipboardData = event.clipboardData;

    return {
      plain: clipboardData?.getData("text/plain") || "",
      html: clipboardData?.getData("text/html") || "",
    };
  }

  /**
   * Chooses the cleanest available clipboard text representation.
   *
   * @param {{plain: string, html: string}} clipboard - The clipboard data accompanying the paste event.
   * @returns {string} - Chooses the cleanest available clipboard text representation.
   */
  #getClipboardText(clipboard) {
    const html = clipboard.html;

    if (html !== undefined && html !== null && html.trim() !== "") {
      const text = this.#textFromClipboardHtml(html);

      if (text.trim() !== "") {
        return text;
      }
    }

    return clipboard.plain;
  }

  /**
   * Extracts text from HTML clipboard payloads without browser block noise.
   *
   * @param {string} html - The markup to process before displaying it.
   * @returns {string} - Extracts text from HTML clipboard payloads without browser block noise.
   */
  #textFromClipboardHtml(html) {
    const template = document.createElement("template");
    template.innerHTML = html;

    const code = template.content.querySelector("pre, code");

    if (code !== null) {
      return code.textContent;
    }

    return [
      ...template.content.querySelectorAll("p, h1, h2, h3, h4, h5, h6, li, blockquote"),
    ]
      .map((element) => element.textContent.trim())
      .filter(Boolean)
      .join("\n\n");
  }

  /**
   * Normalizes pasted markdown text and unwraps hard-wrapped paragraphs.
   *
   * @param {string} text - The plain text supplied by the editor or form field.
   * @returns {string} - Normalizes pasted markdown text and unwraps hard-wrapped paragraphs.
   */
  #normalizePastedText(text) {
    const normalized = text
      .replaceAll(/\r\n?/g, "\n")
      .replaceAll("\u{A0}", " ")
      .split("\n")
      .map((line) => line.trimEnd())
      .join("\n");

    return this.#unwrapMarkdownParagraphs(
      normalized.replaceAll(/\n[ \t]+\n/g, "\n\n").replaceAll(/\n{3,}/g, "\n\n"),
    );
  }

  /**
   * Unwraps ordinary hard-wrapped markdown paragraphs.
   *
   * @param {string} text - The plain text supplied by the editor or form field.
   * @returns {string} - Unwraps ordinary hard-wrapped markdown paragraphs.
   */
  #unwrapMarkdownParagraphs(text) {
    return text
      .split(/\n{2,}/)
      .map((block) => this.#unwrapMarkdownBlock(block))
      .join("\n\n");
  }

  /**
   * Unwraps a single markdown block when it is safe to do so.
   *
   * @param {string} block - The block record from the editor document.
   * @returns {string} - Unwraps a single markdown block when it is safe to do so.
   */
  #unwrapMarkdownBlock(block) {
    const lines = block.split("\n");

    if (lines.length < 2 || this.#isPreformattedMarkdownBlock(lines)) {
      return block;
    }

    return lines.join(" ");
  }

  /**
   * Checks whether a block must preserve hard line breaks.
   *
   * @param {string[]} lines - The lines in a potential preformatted markdown block.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  #isPreformattedMarkdownBlock(lines) {
    const firstLine = lines[0] ?? "";

    const blockMarkers = [
      /^ {4,}/,
      /^(?:```|~~~)/,
      /^#{1,6}\s/,
      /^>/,
      /^(?:[-*+]|\d+\.)\s/,
      /^\|.*\|$/,
      /^(?:-{3,}|\*{3,}|_{3,})$/,
    ];

    return firstLine.includes("\t") || blockMarkers.some((pattern) => pattern.test(firstLine));
  }

  /**
   * Replaces the current selection with wrapped markdown text.
   *
   * @param {string} before - The markdown delimiter to insert before the selection.
   * @param {string} after - The markdown delimiter to insert after the selection.
   * @param {string} fallbackText - The text used when the editor selection is empty.
   */
  #wrapSelection(before, after, fallbackText) {
    const selection = this.view.state.selection.main;
    const selected = this.view.state.sliceDoc(selection.from, selection.to);
    const content = selected || fallbackText;
    const text = `${before}${content}${after}`;

    this.view.dispatch({
      changes: { from: selection.from, to: selection.to, insert: text },
      selection: { anchor: selection.from + text.length },
      scrollIntoView: true,
    });
    this.view.focus();
  }

  /**
   * Toggles a prefix across every selected line.
   *
   * @param {string} prefix - The markdown marker to toggle at the beginning of each selected line.
   */
  #toggleLinePrefix(prefix) {
    const selection = this.view.state.selection.main;
    const changes = [];
    let offset = 0;

    for (let position = selection.from; position <= selection.to;) {
      const line = this.view.state.doc.lineAt(position);
      const text = line.text;

      const prefixed = text.startsWith(prefix);
      const length = prefixed ? prefix.length : 0;
      const insert = prefixed ? "" : prefix;
      changes.push({ from: line.from, to: line.from + length, insert });
      offset += insert.length - length;

      if (line.to >= selection.to) {
        break;
      }

      position = line.to + 1;
    }

    this.view.dispatch({
      changes,
      selection: {
        anchor: Math.max(selection.from, selection.to + offset),
      },
      scrollIntoView: true,
    });
    this.view.focus();
  }

  /**
   * Inserts text at the current selection and focuses the editor.
   *
   * @param {string} text - The plain text supplied by the editor or form field.
   */
  #insertText(text) {
    const selection = this.view.state.selection.main;

    this.view.dispatch({
      changes: { from: selection.from, to: selection.to, insert: text },
      selection: { anchor: selection.from + text.length },
      scrollIntoView: true,
    });
    this.view.focus();
  }
}
