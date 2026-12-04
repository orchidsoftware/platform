import { Toast } from "bootstrap";

import AppController from "../controller";

export default class ToastController extends AppController {
  /**
   * Finds the notification template and displays any queued notifications.
   */
  connect() {
    if (!("content" in document.createElement("template"))) {
      console.warn("Your browser does not support <template>");
    }

    this.template = this.element.querySelector("#toast");

    this.showAllToasts();
  }

  /**
   * Renders a titled message in the notification region.
   *
   * @param {string} title - The heading shown with the notification message.
   * @param {string} message - The text to display to the user.
   * @param {string} [type] - The selected block type or notification style.
   */
  alert(title, message, type = "warning") {
    this.toast(`<b>${title}</b><br> ${message}`, type);
  }

  /**
   * Clones the notification template and applies the supplied message and type.
   *
   * @param {string} message - The text to display to the user.
   * @param {string} [type] - The selected block type or notification style.
   */
  toast(message, type = "warning") {
    const toast = this.template.content.querySelector(".toast").cloneNode(true);

    toast.innerHTML = toast
      .getHTML()
      .replace(/{message}/, () => message)
      .replace(/{type}/, () => type);

    this.element.append(toast);
    this.showAllToasts();
  }

  /**
   * Displays pending Bootstrap toasts and removes them when dismissed.
   */
  showAllToasts() {
    for (const element of this.element.querySelectorAll(".toast")) {
      if (Toast.getInstance(element) !== null) {
        continue;
      }

      element.addEventListener(
        "hidden.bs.toast",
        (event) => {
          event.target.remove();
        },
        { once: true },
      );

      new Toast(element).show();
    }
  }
}
