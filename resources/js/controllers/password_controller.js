import AppController from "./application_controller";

export default class PasswordController extends AppController {
  /**
   *
   * @type {string[]}
   */
  static targets = [
    "password",
    "toggle",
    "iconShow",
    "iconLock",
  ];

  /**
   * Toggles whether the password input displays its characters.
   */
  change() {
    const isShowPassword = this.passwordTarget.type === "password";

    this.passwordTarget.type = isShowPassword ? "text" : "password";
    this.iconShowTarget.classList.toggle("d-none", isShowPassword);
    this.iconLockTarget.classList.toggle("d-none", !isShowPassword);
    this.toggleTarget.ariaLabel = isShowPassword
      ? this.toggleTarget.dataset.hideLabel
      : this.toggleTarget.dataset.showLabel;
  }
}
