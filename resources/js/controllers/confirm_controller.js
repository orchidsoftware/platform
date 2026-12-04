import { Modal } from "bootstrap";

import AppController from "./application_controller";

export default class ConfirmController extends AppController {
  /**
   *
   * @type {[string, string]}
   */
  static targets = [
    "message",
    "button",
  ];

  /**
   * Updates the confirmation message shown in the modal.
   *
   * @param {string} message - The text to display to the user.
   * @returns {unknown} - Updates the confirmation message shown in the modal.
   */
  setMessage(message) {
    this.messageTarget.innerHTML = message;

    return this;
  }

  /**
   * Copies the action button's settings to the confirmation submit control.
   *
   * @param {HTMLElement} button - The original action button whose settings are copied.
   * @returns {unknown} - Copies the action button's settings to the confirmation submit control.
   */
  setButton(button) {
    this.buttonTarget.innerHTML = button;

    return this;
  }

  /**
   * Populates the confirmation modal and displays it.
   *
   * @param {object} options - The configuration for the operation.
   */
  open(options) {
    this.setButton(options.button).setMessage(options.message);

    this.element.addEventListener(
      "hidden.bs.modal",
      () => {
        if (options.trigger?.isConnected) {
          options.trigger.focus();
        }
      },
      { once: true },
    );

    /**
     * Added focus button for Mac OS firefox/safari.
     */
    for (const button of document.querySelectorAll("button[type=submit]")) {
      button.addEventListener("click", (event) => {
        event.target.focus();
      });
    }

    new Modal(this.element).show(options.trigger);
  }
}
