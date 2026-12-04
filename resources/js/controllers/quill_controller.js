import Quill from "quill";

import AppController from "../controller";
import { openDialog } from "../helpers/dialog";
import { uploadFile } from "../helpers/upload";

const COLOR_PALETTE = [
  "#000000",
  "#e60000",
  "#ff9900",
  "#ffff00",
  "#008a00",
  "#0066cc",
  "#9933ff",
  "#ffffff",
  "#facccc",
  "#ffebcc",
  "#ffffcc",
  "#cce8cc",
  "#cce0f5",
  "#ebd6ff",
  "#bbbbbb",
  "#f06666",
  "#ffc266",
  "#ffff66",
  "#66b966",
  "#66a3e0",
  "#c285ff",
  "#888888",
  "#a10000",
  "#b26b00",
  "#b2b200",
  "#006100",
  "#0047b2",
  "#6b24b2",
  "#444444",
  "#5c0000",
  "#663d00",
  "#666600",
  "#003700",
  "#002966",
  "#3d1466",
  "custom-color",
];

export default class QuillController extends AppController {
  /**
   * Mounts Quill with the configured toolbar and exposes its setup event.
   */
  connect() {
    if (this.editor && this.element.contains(this.editor.root)) {
      return;
    }

    const quill = Quill;
    const selector = this.element.querySelector(".quill").id;
    const textarea = this.element.querySelector("textarea");

    const options = {
      placeholder: textarea.placeholder,
      readOnly: textarea.readOnly || textarea.disabled,
      theme: "snow",
      modules: {
        toolbar: {
          container: this.containerToolbar(),
        },
      },
    };

    // Dispatch the event for customization and installation of plugins
    document.dispatchEvent(
      new CustomEvent("orchid:quill", {
        detail: {
          quill,
          options,
        },
      }),
    );

    this.editor = new quill(`#${selector}`, options);

    this.#connectToolbar(textarea);
  }

  /**
   * Synchronizes the editor with the form and installs custom toolbar handlers.
   *
   * @param {HTMLTextAreaElement} textarea - The original form field synchronized with the editor.
   */
  #connectToolbar(textarea) {
    const isBase64Format = JSON.parse(this.data.get("base64"));

    if (!isBase64Format) {
      this.editor.getModule("toolbar").addHandler("image", () => {
        this.selectLocalImage();
      });
    }

    const field = textarea;
    this.editor.root.innerHTML = field.value;

    // save value
    this.editor.on("text-change", () => {
      // When usage this.editor.root.innerHtml "/n/r" has been lost
      field.value = this.element.querySelector(".ql-editor").getHTML() || "";
      field.dispatchEvent(new Event("change"));
    });

    const toolbar = this.editor.getModule("toolbar");
    toolbar.addHandler("color", (value) => this.#applyColor("color", value));
    toolbar.addHandler("background", (value) => this.#applyColor("background", value));
  }

  /**
   * Applies a toolbar color while preserving the original editor selection.
   *
   * @param {string} format - The Quill format key to apply.
   * @param {string} value - The value supplied by the current field or editing action.
   */
  async #applyColor(format, value) {
    const selection = this.editor.getSelection();
    const color = await this.customColor(value);

    if (color === null) {
      return;
    }

    if (selection) {
      this.editor.setSelection(selection);
    }

    this.editor.format(format, color);
  }

  /**
   * Uses a predefined color or asks the user for a CSS color value.
   *
   * @param {string} value - The value supplied by the current field or editing action.
   * @returns {string | Promise<boolean | string | null>} - Uses a predefined color or asks the user for a CSS color value.
   */
  customColor(value) {
    if (value !== "custom-color") {
      return value;
    }

    return openDialog("Enter Color Code (#c0ffee or rgba(255, 0, 0, 0.5))", true);
  }

  /**
   * Returns a fresh copy of the toolbar's color palette.
   *
   * @returns {string[]} - A fresh copy of the toolbar's color palette.
   */
  colors() {
    return [
      ...COLOR_PALETTE,
    ];
  }

  /**
   * Builds toolbar groups in the order configured on the field.
   *
   * @returns {unknown[]} - Toolbar groups in the order configured on the field.
   */
  containerToolbar() {
    const controlsGroup = {
      text: [
        "bold",
        "italic",
        "underline",
        "strike",
        "link",
        "clean",
      ],
      quote: [
        "blockquote",
        "code-block",
      ],
      color: [
        { color: this.colors() },
        { background: this.colors() },
      ],
      header: this.#headingOptions(),
      list: [
        { list: "ordered" },
        { list: "bullet" },
      ],
      format: [
        { indent: "-1" },
        { indent: "+1" },
        { align: [] },
      ],
      media: [
        "image",
        "video",
      ],
    };

    return JSON.parse(this.data.get("toolbar")).map((tool) => controlsGroup[tool]);
  }

  /**
   * Builds the toolbar entries for the supported heading depths.
   *
   * @returns {{ header: string }[]} - The toolbar entries for the supported heading depths.
   */
  #headingOptions() {
    return [
      "1",
      "2",
      "3",
      "4",
      "5",
      "6",
    ].map((header) => ({ header }));
  }

  /**
   * Step1. Select local image.
   */
  selectLocalImage() {
    const input = document.createElement("input");
    input.setAttribute("type", "file");
    input.click();

    // Listen upload local image and save to server
    input.addEventListener("change", () => {
      const file = input.files[0];

      // file type is only image.
      if (/^image\//.test(file.type)) {
        this.saveToServer(file);

        return;
      }

      this.alert("Validation error", "You could only upload images.", "danger");
      console.warn("You could only upload images.");
    });
  }

  /**
   * Step2. Save to server.
   *
   * @param {File} file - The file chosen for upload.
   */
  async saveToServer(file) {
    try {
      const data = await uploadFile(this.prefix("/files"), file, {
        field: "image",
        data: { group: this.data.get("groups") },
      });

      this.insertToEditor(data.url);
    } catch (error) {
      this.alert("Validation error", "Quill image upload failed");
      console.warn("quill image upload failed");
      console.warn(error);
    }
  }

  /**
   * Step3. Insert image url to rich editor.
   *
   * @param {string} url - The URL supplied to the current operation.
   */
  insertToEditor(url) {
    // push image url to rich editor.
    const range = this.editor.getSelection();
    this.editor.insertEmbed(range.index, "image", url);
  }
}
