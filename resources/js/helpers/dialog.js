/**
 * Waits for a user decision in a modal dialog, with an optional text input.
 *
 * @param {string} message - The instruction displayed inside the dialog.
 * @param {boolean} [isPrompt] - Whether to include a text field in the dialog.
 * @returns {Promise<boolean | string | null>} - Confirmation, or the submitted text when prompting.
 */
export function openDialog(message, isPrompt = false) {
  const dialog = document.createElement("dialog");
  dialog.className = "border-0 rounded shadow p-4";
  dialog.setAttribute("aria-label", message);

  const form = document.createElement("form");
  form.method = "dialog";

  const label = document.createElement(isPrompt ? "label" : "p");
  label.textContent = message;
  const input = isPrompt ? appendTextField(label) : null;

  const cancel = dialogButton("Cancel", "cancel", "btn btn-secondary me-2");
  cancel.type = "button";
  cancel.autofocus = !input;
  cancel.addEventListener("click", () => dialog.close("cancel"));
  const accept = dialogButton("OK", "confirm", "btn btn-primary");
  form.append(label, cancel, accept);
  dialog.append(form);
  document.body.append(dialog);

  return new Promise((resolve) => {
    dialog.addEventListener(
      "close",
      () => {
        const isConfirmed = dialog.returnValue === "confirm";
        dialog.remove();
        resolve(input ? confirmedText(isConfirmed, input) : isConfirmed);
      },
      { once: true },
    );
    dialog.showModal();
  });
}

/**
 * Returns the entered text only after the user confirms the dialog.
 *
 * @param {boolean} isConfirmed - Whether the user accepted the dialog.
 * @param {HTMLInputElement} input - The input containing the user-entered value.
 * @returns {string | null} - The entered text only after the user confirms the dialog.
 */
function confirmedText(isConfirmed, input) {
  return isConfirmed ? input.value : null;
}

/**
 * Adds the focusable input associated with the dialog message.
 *
 * @param {HTMLLabelElement} label - The dialog label that will contain the input.
 * @returns {HTMLInputElement} - Adds the focusable input associated with the dialog message.
 */
function appendTextField(label) {
  const input = document.createElement("input");
  input.autofocus = true;
  input.className = "form-control my-3";
  label.append(input);

  return input;
}

/**
 * Builds a form action that closes the dialog with a known result.
 *
 * @param {string} text - The plain text supplied by the editor or form field.
 * @param {string} value - The value supplied by the current field or editing action.
 * @param {string} classes - CSS classes applied to the generated control.
 * @returns {HTMLButtonElement} - A form action that closes the dialog with a known result.
 */
function dialogButton(text, value, classes) {
  const button = document.createElement("button");
  button.type = "submit";
  button.value = value;
  button.textContent = text;
  button.className = classes;

  return button;
}
