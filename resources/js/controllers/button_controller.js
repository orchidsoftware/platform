import AppController from "./application_controller";

export default class ButtonController extends AppController {
  /**
   * Runs the configured confirmation flow before the button's form action.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {boolean | undefined} - Runs the configured confirmation flow before the button's form action.
   */
  confirm(event) {
    const button = this.element.outerHTML
      .replace("btn-link", "btn-dark")
      .replaceAll(/data-action="(.*?)"/g, "");

    this.application.getControllerForElementAndIdentifier(this.confirmModal, "confirm").open({
      message: this.data.get("confirm"),
      button,
      trigger: this.element,
    });

    event.preventDefault();

    return false;
  }

  /**
   * Finds the Bootstrap modal used to confirm the action.
   *
   * @returns {HTMLElement | null} - The Bootstrap modal used to confirm the action.
   */
  get confirmModal() {
    return document.querySelector(`#confirm-dialog`);
  }
}
