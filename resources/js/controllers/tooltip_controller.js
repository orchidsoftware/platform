import { Tooltip } from "bootstrap";

import AppController from "../controller";

export default class TooltipController extends AppController {
  /**
   * Creates the Bootstrap tooltip for the trigger element.
   */
  connect() {
    this.tooltip = new Tooltip(this.element, {
      boundary: "window",
    });
  }
}
