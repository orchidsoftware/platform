import AppController from "./application_controller";

export default class MatrixController extends AppController {
  /**
   *
   * @type {string[]}
   */
  static targets = [
    "index",
  ];

  /**
   * Updates the add-row control from the current matrix size.
   */
  connect() {
    this.template = this.element.querySelector(".matrix-template");
    this.keyValueMode = this.data.get("key-value") === "true";

    this.detectMaxRows();
  }

  /**
   * Removes the selected row and rechecks the row limit.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  deleteRow(event) {
    const path = event.path || (event.composedPath && event.composedPath());

    for (const element of path) {
      if (element.tagName !== "TR") {
        continue;
      }

      element.remove();
    }

    this.detectMaxRows();
    event.preventDefault();

    return false;
  }

  /**
   * Adds a row from the matrix template with unique input names.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  addRow(event) {
    this.index++;

    const row = this.template.content.querySelector("tr").cloneNode(true);
    row.innerHTML = row.innerHTML.replaceAll(/{index}/gi, () => this.index);

    const creatingRows = this.element.querySelector(".add-row");

    this.element.querySelector("tbody").insertBefore(row, creatingRows);

    this.detectMaxRows();
    event.preventDefault();

    return false;
  }

  /**
   * Reads or updates the counter used to name new matrix rows.
   *
   * @returns {number} - Or updates the counter used to name new matrix rows.
   */
  get index() {
    return parseInt(this.data.get("index"));
  }

  /**
   * Reads or updates the counter used to name new matrix rows.
   *
   * @param {string} value - The value supplied by the current field or editing action.
   */
  set index(value) {
    this.data.set("index", value);
  }

  /**
   * Shows or hides the addition of a new line based on line counting.
   */
  detectMaxRows() {
    const max = parseInt(this.data.get("rows"));

    if (max === 0) {
      return;
    }

    const current = this.element.querySelectorAll("tbody tr:not(.add-row)").length;
    const addRow = this.element.querySelector(".add-row th");
    addRow.style.display = max <= current ? "none" : "";
  }
}
