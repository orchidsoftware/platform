import { Controller } from "@hotwired/stimulus";
import { Modal } from "bootstrap";

import Orchid from "../orchid";

export default class AppController extends Controller {
  /**
   * Builds a same-origin URL under the configured Orchid route prefix.
   *
   * @param {string} path - The route path relative to the Orchid prefix.
   * @returns {string} - A same-origin URL under the configured Orchid route prefix.
   */
  prefix(path) {
    const prefix = document.head.querySelector('meta[name="orchid-prefix"]');

    // Remove double slashes from url
    const pathname = `${prefix.content}${path}`.replaceAll(/\/\/+/g, "/");

    return `${location.origin}${pathname}`;
  }

  /**
   * Displays a titled notification inside the screen's toast region.
   *
   * @param {string} title - The heading shown with the notification message.
   * @param {string} message - The text to display to the user.
   * @param {string} [type] - The selected block type or notification style.
   */
  alert(title, message, type = "warning") {
    const toastWrapper = document.querySelector('[data-controller="toast"]');
    const toastController = application.getControllerForElementAndIdentifier(toastWrapper, "toast");
    toastController.alert(title, message, type);
  }

  /**
   * Displays a notification inside the screen's toast region.
   *
   * @param {string} message - The text to display to the user.
   * @param {string} [type] - The selected block type or notification style.
   */
  toast(message, type = "warning") {
    const toastWrapper = document.querySelector('[data-controller="toast"]');
    const toastController = application.getControllerForElementAndIdentifier(toastWrapper, "toast");
    toastController.toast(message, type);
  }

  /**
   * Collects successful form fields and groups repeated names into arrays.
   *
   * @param {HTMLElement} element - The element associated with the current operation.
   * @returns {Record<string, string | File | (string | File)[]>} - Submitted values indexed by their field names.
   */
  formToObject(element) {
    const output = {};

    const formData = new FormData(element);

    for (const [
      key,
      value,
    ] of formData) {
      if (!Object.hasOwn(output, key)) {
        output[key] = value;
        continue;
      }

      let current = output[key];

      if (!Array.isArray(current)) {
        current = [
          current,
        ];
        output[key] = current;
      }

      current.push(value);
    }

    return output;
  }

  /**
   * Loads a Turbo Stream from the given URL with the specified data, and optionally invokes a callback after the main handler.
   *
   * @param {string} url - The endpoint to send the request to.
   * @param {object} [data] - The data payload for the request.
   * @param {(html: string) => void} [callback] - Optional callback to execute after the main handler.
   * @returns {Promise<void>} - A promise that resolves when the stream message is processed.
   */
  async loadStream(url, data = {}, callback = null) {
    const { data: html } = await axios.post(url, data, {
      headers: { Accept: "text/vnd.turbo-stream.html" },
    });

    Turbo.renderStreamMessage(html);

    if (typeof callback === "function") {
      callback(html);
    }
  }

  /**
   * Updates or removes the Turbo cache control meta tag dynamically.
   *
   * @param {boolean|string} value - If `true`, sets "no-cache". If `false`, removes the meta tag. If a string is provided, sets it as the meta content.
   */
  updateTurboCacheControl(value) {
    const metaName = "turbo-cache-control";
    let metaTag = document.querySelector(`meta[name="${CSS.escape(metaName)}"]`);

    if (value === false) {
      // Remove the meta tag if explicitly disabling cache control
      if (metaTag) {
        metaTag.remove();
      }

      return;
    }

    if (!metaTag) {
      metaTag = document.createElement("meta");
      metaTag.name = metaName;
      document.head.append(metaTag);
    }

    metaTag.content = value === true ? "no-cache" : String(value);
  }

  /**
   * Returns a unique ID for the current browser tab.
   *
   * @returns {string} - A unique ID for the current browser tab.
   */
  tabId() {
    return Orchid.id();
  }

  /**
   * Get the currently open Bootstrap modal instance.
   *
   * @returns {Modal | null} - The topmost modal instance, if one is shown.
   */
  getActiveModal() {
    const modals = document.querySelectorAll(".modal.show");
    const element = modals[modals.length - 1];

    if (!element) {
      return null;
    }

    return Modal.getOrCreateInstance(element);
  }
}
