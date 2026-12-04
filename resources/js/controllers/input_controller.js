import Inputmask from "inputmask";

import AppController from "./application_controller";

export default class InputController extends AppController {
  /**
   * Decodes the Inputmask configuration or uses the original mask string.
   *
   * @returns {string | object} - Decodes the Inputmask configuration or uses the original mask string.
   */
  get mask() {
    let mask = this.data.get("mask");

    try {
      mask = JSON.parse(mask);
      mask.autoUnmask ||= mask.removeMaskOnSubmit || undefined;

      return mask;
    } catch {
      // as string
      return mask;
    }
  }

  /**
   * Applies the mask and removes it before submit when configured.
   */
  connect() {
    const element = this.element.querySelector("input");
    const mask = this.mask;

    // mask
    if (mask.length === 0) {
      return;
    }

    const form = element.form || this.element.closest("form");

    form.addEventListener("orchid:screen-submit", () => {
      if (mask.removeMaskOnSubmit) {
        element.inputmask.remove();
      }
    });

    Inputmask(mask).mask(element);
  }
}
