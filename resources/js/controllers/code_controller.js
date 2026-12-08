import { css } from "@codemirror/lang-css";
import { html } from "@codemirror/lang-html";
import { javascript } from "@codemirror/lang-javascript";
import {
    defaultKeymap,
    history,
    historyKeymap,
    indentWithTab,
} from "@codemirror/commands";
import {
    HighlightStyle,
    bracketMatching,
    syntaxHighlighting,
} from "@codemirror/language";
import { EditorState } from "@codemirror/state";
import {
    EditorView,
    drawSelection,
    highlightActiveLine,
    keymap,
    lineNumbers,
    placeholder,
} from "@codemirror/view";
import { tags } from "@lezer/highlight";
import ApplicationController from "./application_controller";
import { editorAccess } from "../helpers/code-mirror";

const markupHighlightStyle = HighlightStyle.define([
    { tag: tags.keyword, class: "cm-syntax-keyword" },
    { tag: [tags.string, tags.attributeValue], class: "cm-syntax-string" },
    { tag: tags.number, class: "cm-syntax-number" },
    { tag: tags.comment, class: "cm-syntax-comment" },
    { tag: tags.tagName, class: "cm-syntax-tag" },
    { tag: tags.attributeName, class: "cm-syntax-attribute" },
    { tag: tags.variableName, class: "cm-syntax-variable" },
    { tag: tags.propertyName, class: "cm-syntax-property" },
    { tag: [tags.operator, tags.punctuation], class: "cm-syntax-operator" },
]);

export default class extends ApplicationController {
    static targets = ["editor", "textarea"];

    static values = {
        language: { type: String, default: "js" },
        lineNumbers: { type: Boolean, default: true },
    };

    /**
     * Initializes the CodeMirror editor and synchronizes it with the form value.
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
                    syntaxHighlighting(markupHighlightStyle),
                    this.#languageExtension(),
                    this.#lineNumberExtension(),
                    placeholder(this.#placeholder()),
                    keymap.of([
                        indentWithTab,
                        ...historyKeymap,
                        ...defaultKeymap,
                    ]),
                    EditorView.lineWrapping,
                    editorAccess(this.textareaTarget),
                    EditorView.updateListener.of(update => {
                        if (update.docChanged) {
                            this.textareaTarget.value =
                                update.state.doc.toString();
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
     * Returns the configured placeholder for the hidden textarea.
     *
     * @returns {string}
     */
    #placeholder() {
        return this.textareaTarget.getAttribute("placeholder") || "";
    }

    /**
     * Enables line numbers when requested by the field.
     *
     * @returns {import("@codemirror/state").Extension}
     */
    #lineNumberExtension() {
        return this.lineNumbersValue ? lineNumbers() : [];
    }

    /**
     * Resolves a CodeMirror language extension from the field language.
     *
     * @returns {import("@codemirror/state").Extension}
     */
    #languageExtension() {
        switch (this.languageValue) {
            case "markup":
            case "html":
            case "xml":
            case "svg":
            case "mathml":
                return html();
            case "css":
                return css();
            case "json":
                return javascript();
            case "javascript":
            case "js":
            case "clike":
                return javascript();
            default:
                return javascript();
        }
    }
}
