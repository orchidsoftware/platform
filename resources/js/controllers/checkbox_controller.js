import AppController from "./application_controller";

export default class CheckboxController extends AppController {
  /**
   * Synchronizes the visible checkbox with the submitted form value.
   */
  connect() {
    const checkbox = this.element.querySelector("input:not([hidden])");

    if (checkbox) {
      checkbox.indeterminate = this.data.get("indeterminate");
    }
  }
}
