import AppController from "./application_controller";

export default class TableController extends AppController {
  /**
   * Restores the hidden column set from the saved preferences.
   */
  initialize() {
    const hiddenColumns = JSON.parse(localStorage.getItem(this.slug));

    this.hiddenColumns = hiddenColumns || [];
  }

  /**
   * Applies column visibility and keeps the column menu open during selection.
   */
  connect() {
    this.allowDefaultHidden();
    this.renderColumn();

    if (this.element.querySelector(".dropdown-column-menu") !== null) {
      this.element.querySelector(".dropdown-column-menu").addEventListener("click", (event) => {
        event.stopPropagation();
      });
    }
  }

  /**
   * Sets default hidden columns.
   */
  allowDefaultHidden() {
    if (localStorage.getItem(this.slug) !== null) {
      return;
    }

    for (const checkbox of this.element.querySelectorAll('input[data-default-hidden="true"]')) {
      this.hideColumn(checkbox.dataset.column);
    }
  }

  /**
   * Toggles a column and saves the resulting user preference.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  toggleColumn(event) {
    const columnName = event.target.dataset.column;

    this.hiddenColumns.includes(columnName) ? this.showColumn(columnName) : this.hideColumn(columnName);

    const columns = JSON.stringify(this.hiddenColumns);
    this.renderColumn();
    localStorage.setItem(this.slug, columns);
  }

  /**
   * Removes a column from the hidden set.
   *
   * @param {string} columnName - The column key stored in the visibility settings.
   */
  showColumn(columnName) {
    this.hiddenColumns = this.hiddenColumns.filter((value) => value !== columnName);
  }

  /**
   * Records that the column should be hidden.
   *
   * @param {string} columnName - The column key stored in the visibility settings.
   */
  hideColumn(columnName) {
    this.hiddenColumns.push(columnName);
  }

  /**
   * Shows or hides columns.
   */
  renderColumn() {
    for (const column of this.element.querySelectorAll("td[data-column], th[data-column]")) {
      column.style.display = "";
    }

    const showClass = this.hiddenColumns
      .map((column) => `td[data-column="${column}"], th[data-column="${column}"]`)
      .join(",");

    if (showClass.length === 0) {
      return;
    }

    for (const column of this.element.querySelectorAll(showClass)) {
      column.style.display = "none";
    }

    const hiddenCheckboxes = this.hiddenColumns.map((column) => `input[data-column="${column}"]`).join(",");

    for (const checkbox of this.element.querySelectorAll(hiddenCheckboxes)) {
      checkbox.checked = false;
    }
  }

  /**
   * Reads the storage key for this table's column preferences.
   *
   * @returns {string} - The storage key for this table's column preferences.
   */
  get slug() {
    return this.data.get("slug");
  }
}
