import AppController from "./application_controller";

export default class KeyValueController extends AppController {
  static targets = [
    "rows",
    "row",
    "template",
    "empty",
  ];
  static values = { name: String, locked: Boolean, disabled: Boolean };

  /**
   * Indexes the existing editable key-value rows.
   */
  connect() {
    this.reindex();
  }

  /**
   * Inserts a new editable entry in the key-value list.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  addRow(event) {
    event.preventDefault();
    if (this.lockedValue) {
      return;
    }

    const row = this.templateTarget.content.firstElementChild.cloneNode(true);
    this.rowsTarget.append(row);
    this.changed();
    row.querySelector("input:not([readonly]):not([disabled])")?.focus();
  }

  /**
   * Removes the entry associated with the event target.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  deleteRow(event) {
    event.preventDefault();
    if (this.lockedValue) {
      return;
    }

    const row = this.findRow(event.target);

    if (!row) {
      return;
    }

    const next = row.nextElementSibling || row.previousElementSibling;
    row.remove();
    this.changed();
    (next?.querySelector("input") || this.element.querySelector('[data-action="key-value#addRow"]'))?.focus();
  }

  /**
   * Moves the selected entry toward the beginning of the list.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  moveUp(event) {
    event.preventDefault();
    if (this.lockedValue) {
      return;
    }

    const row = this.findRow(event.target);
    const previous = row?.previousElementSibling;

    if (!previous) {
      return;
    }

    previous.before(row);
    this.changed();
    row.querySelector('[data-action="key-value#moveUp"]')?.focus();
  }

  /**
   * Moves the selected entry toward the end of the list.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  moveDown(event) {
    event.preventDefault();
    if (this.lockedValue) {
      return;
    }

    const row = this.findRow(event.target);
    const next = row?.nextElementSibling;

    if (!next) {
      return;
    }

    next.after(row);
    this.changed();
    row.querySelector('[data-action="key-value#moveDown"]')?.focus();
  }

  /**
   * Updates the input names to reflect the visible list order.
   */
  reindex() {
    for (const [
      index,
      row,
    ] of [
      ...this.rowsTarget.children,
    ].entries()) {
      for (const input of row.querySelectorAll("[data-key-value-cell]")) {
        input.name = `${this.nameValue}[${index}][${input.dataset.keyValueCell}]`;
      }
    }

    for (const input of this.emptyTargets) {
      input.disabled = this.rowsTarget.children.length > 0 || this.disabledValue;
    }
  }

  /**
   * Synchronizes row indices and notifies the form after an edit.
   */
  changed() {
    this.reindex();
    this.emptyTargets[0].dispatchEvent(new Event("change", { bubbles: true }));
  }

  /**
   * Finds the editable row that contains the supplied element.
   *
   * @param {HTMLElement} element - The element associated with the current operation.
   * @returns {unknown} - The owning row, if the element belongs to this collection.
   */
  findRow(element) {
    const row = element.closest("[data-key-value-row]");

    return row?.parentElement === this.rowsTarget ? row : null;
  }
}
