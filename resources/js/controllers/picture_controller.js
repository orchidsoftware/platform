import { uploadFile } from "../helpers/upload";

import AppController from "./application_controller";

const BYTES_PER_MEBIBYTE = 1_048_576;
const PREVIEW_SELECTOR = ".picture-preview";
const REMOVE_SELECTOR = ".picture-remove";
const VALUE_SELECTOR = ".picture-path";

export default class PictureController extends AppController {
  /**
   * @type {string[]}
   */

  static targets = [
    "source",
    "upload",
  ];

  /**
   * Restores the image preview from the picture field's current value.
   */
  connect() {
    const image = this.data.get("url") || this.data.get("value");

    if (image) {
      this.element.querySelector(PREVIEW_SELECTOR).src = image;

      return;
    }

    this.element.querySelector(PREVIEW_SELECTOR).classList.add("none");
    this.element.querySelector(REMOVE_SELECTOR).classList.add("none");
  }

  /**
   * Event for uploading image.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  async upload(event) {
    const input = event.target;
    const file = input.files[0];

    if (!file) {
      return;
    }

    const maxFileSize = this.data.get("max-file-size");

    if (file.size / BYTES_PER_MEBIBYTE > maxFileSize) {
      this.alert("Validation error", `The download file is too large. Max size: ${maxFileSize} MB`);
      input.value = "";

      return;
    }

    try {
      const data = await uploadFile(this.prefix("/files"), file, {
        data: {
          storage: this.data.get("storage"),
          group: this.data.get("groups"),
          path: this.data.get("path"),
          acceptedFiles: this.data.get("accepted-files"),
        },
      });

      this.#renderUpload(data);
    } catch (error) {
      this.alert("Validation error", "File upload error");
      console.warn(error);
    }
  }

  /**
   * Shows the uploaded image and updates the form value.
   *
   * @param {object} data - The data returned by the endpoint or editor integration.
   */
  #renderUpload(data) {
    const preview = this.element.querySelector(PREVIEW_SELECTOR);
    const value = this.element.querySelector(VALUE_SELECTOR);
    preview.src = data.url;
    preview.classList.remove("none");
    this.element.querySelector(REMOVE_SELECTOR).classList.remove("none");
    value.value = data[this.data.get("target")];
    value.dispatchEvent(new Event("change"));
  }

  /**
   * Resets the picture input, preview and submitted value.
   */
  clear() {
    this.element.querySelector(VALUE_SELECTOR).value = "";
    this.element.querySelector(".picture-input").value = "";
    this.element.querySelector(PREVIEW_SELECTOR).src = "";
    this.element.querySelector(PREVIEW_SELECTOR).classList.add("none");
    this.element.querySelector(REMOVE_SELECTOR).classList.add("none");
  }
}
