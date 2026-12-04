import AppController from "./application_controller";

export default class ToggleController extends AppController {
  static targets = [
    "button",
  ];

  toggle() {
    this.buttonTarget.click();
  }
}
