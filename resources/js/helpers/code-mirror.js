import { EditorState } from "@codemirror/state";
import { EditorView } from "@codemirror/view";

export function editorAccess(textarea) {
    const disabled = textarea.matches(":disabled");
    const readOnly = disabled || textarea.readOnly;
    const extensions = [
        EditorState.readOnly.of(readOnly),
        EditorView.editable.of(!readOnly),
    ];

    if (disabled) {
        extensions.push(EditorView.editorAttributes.of({ inert: "" }));
    } else if (readOnly) {
        extensions.push(EditorView.contentAttributes.of({ tabindex: "0" }));
    }

    return extensions;
}
