import { Modal } from "bootstrap";
import Cropper from "cropperjs";

import { uploadFile } from "../helpers/upload";

import AppController from "./application_controller";

const BYTES_PER_MEBIBYTE = 1_048_576;
const MOVE_DISTANCE = 10;
const ZOOM_STEP = 0.1;
const ROTATION_STEP = 5;
const PREVIEW_SELECTOR = ".cropper-preview";
const REMOVE_SELECTOR = ".cropper-remove";
const VALUE_SELECTOR = ".cropper-path";

export default class CropperController extends AppController {
  static values = {
    maxSizeMessage: {
      type: String,
      default: "The download file is too large. Max size: {value} MB",
    },
    type: {
      type: String,
      default: "image/png",
    },
    keepOriginalType: {
      type: Boolean,
      default: false,
    },
  };

  /**
   * @type {string[]}
   */

  static targets = [
    "source",
    "upload",
  ];

  /**
   * Initializes the cropper and restores any image already stored in the field.
   */
  connect() {
    const image = this.data.get("url") || this.data.get("value");

    const preview = this.element.querySelector(PREVIEW_SELECTOR);
    preview.classList.toggle("none", !image);
    this.element.querySelector(REMOVE_SELECTOR).classList.toggle("none", !image);

    if (image) {
      preview.src = image;
    }

    const cropPanel = this.element.querySelector(".upload-panel");

    cropPanel.width = this.data.get("width");
    cropPanel.height = this.data.get("height");

    this.cropper = new Cropper(cropPanel, {
      viewMode: 2,
      aspectRatio: this.data.get("width") / this.data.get("height"),
      minContainerHeight: 500,
    });
  }

  /**
   * Returns the Bootstrap modal for the image adjustment surface.
   *
   * @returns {Modal} - The Bootstrap modal for the image adjustment surface.
   */
  getModal() {
    if (!this.modal) {
      this.modal = new Modal(this.element.querySelector(".modal"));
    }

    return this.modal;
  }

  /**
   * Event for uploading image.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  upload(event) {
    const input = event.target;
    const file = input.files[0];

    if (!file) {
      return;
    }

    const maxFileSize = this.data.get("max-file-size");

    if (this.keepOriginalTypeValue) {
      this.typeValue = file.type;
    }

    if (file.size / BYTES_PER_MEBIBYTE > maxFileSize) {
      this.toast(this.maxSizeMessageValue.replace(/{value}/, () => maxFileSize));
      input.value = "";

      return;
    }

    const reader = new FileReader();
    reader.readAsDataURL(file);
    reader.onloadend = () => this.cropper.replace(reader.result);
    this.getModal().show();
  }

  /**
   * Shows the cropper when a file has been selected.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  openModal(event) {
    if (!event.target.files[0]) {
      return;
    }

    this.getModal().show();
  }

  /**
   * Action on click button "Crop".
   */
  crop() {
    this.cropper
      .getCroppedCanvas({
        width: this.data.get("width"),
        height: this.data.get("height"),
        minWidth: this.data.get("min-width"),
        minHeight: this.data.get("min-height"),
        maxWidth: this.data.get("max-width"),
        maxHeight: this.data.get("max-height"),
        imageSmoothingEnabled: this.data.get("image-smoothing-enabled"),
        imageSmoothingQuality: this.data.get("image-smoothing-quality"),
        fillColor: this.data.get("fill-color"),
      })
      .toBlob((blob) => this.#saveCrop(blob), this.typeValue);
  }

  async #saveCrop(blob) {
    try {
      const data = await uploadFile(this.prefix("/files"), blob, {
        data: {
          storage: this.data.get("storage"),
          group: this.data.get("groups"),
          path: this.data.get("path"),
          acceptedFiles: this.data.get("accepted-files"),
        },
      });

      const preview = this.element.querySelector(PREVIEW_SELECTOR);
      const value = this.element.querySelector(VALUE_SELECTOR);
      preview.src = data.url;
      preview.classList.remove("none");
      this.element.querySelector(REMOVE_SELECTOR).classList.remove("none");
      value.value = data[this.data.get("target")];
      value.dispatchEvent(new Event("change"));
      this.getModal().hide();
    } catch (error) {
      this.alert("Validation error", error.response?.data?.message ?? "File upload error");
      console.warn(error);
    }
  }

  /**
   * Clears the current image and hides its controls.
   */
  clear() {
    this.element.querySelector(VALUE_SELECTOR).value = "";
    this.element.querySelector(PREVIEW_SELECTOR).src = "";
    this.element.querySelector(PREVIEW_SELECTOR).classList.add("none");
    this.element.querySelector(REMOVE_SELECTOR).classList.add("none");
  }

  /**
   * Action on click buttons.
   */
  moveleft() {
    this.cropper.move(-MOVE_DISTANCE, 0);
  }

  moveright() {
    this.cropper.move(MOVE_DISTANCE, 0);
  }

  moveup() {
    this.cropper.move(0, -MOVE_DISTANCE);
  }

  movedown() {
    this.cropper.move(0, MOVE_DISTANCE);
  }

  zoomin() {
    this.cropper.zoom(ZOOM_STEP);
  }

  zoomout() {
    this.cropper.zoom(-ZOOM_STEP);
  }

  rotateleft() {
    this.cropper.rotate(-ROTATION_STEP);
  }

  rotateright() {
    this.cropper.rotate(ROTATION_STEP);
  }

  scalex() {
    const dataScaleX = this.element.querySelector(".cropper-dataScaleX");
    this.cropper.scaleX(-dataScaleX.value);
  }

  scaley() {
    const dataScaleY = this.element.querySelector(".cropper-dataScaleY");
    this.cropper.scaleY(-dataScaleY.value);
  }

  aspectratiowh() {
    this.cropper.setAspectRatio(this.data.get("width") / this.data.get("height"));
  }

  aspectratiofree() {
    this.cropper.setAspectRatio(NaN);
  }
}
