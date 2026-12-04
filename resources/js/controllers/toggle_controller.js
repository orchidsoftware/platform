import AppController from "./application_controller";

export default class ToggleController extends AppController {
  static targets = [
    "button",
  ];

  /**
   * Updates the dependent content according to the switch's selected value.
   */
  toggle() {
    this.buttonTarget.click();
  }
}
