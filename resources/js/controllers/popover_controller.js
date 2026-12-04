import { Popover } from "bootstrap";

import AppController from "./application_controller";

export default class PopoverController extends AppController {
  /**
   * Initializes the Bootstrap popover from the configured trigger.
   */
  connect() {
    this.popover = new Popover(this.element);
  }

  /**
   * Opens the popover in response to its associated control.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  trigger(event) {
    event.preventDefault();
    this.popover.toggle();
  }

  /**
   * Destroy popover on disconnect.
   */
  disconnect() {
    this.popover.dispose();
  }
}
