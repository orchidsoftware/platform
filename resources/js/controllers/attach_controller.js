import SortableList from "sortablejs";

import { uploadFile } from "../helpers/upload";

import AppController from "./application_controller";

const BYTES_PER_MEGABYTE = 1_000_000;

export default class AttachController extends AppController {
  static values = {
    name: {
      type: String,
      default: "attachment[]",
    },
    attachment: {
      type: Array,
      default: [],
    },
    group: {
      type: String,
      default: "",
    },
    storage: {
      type: String,
      default: "public",
    },
    path: {
      type: String,
      default: "",
    },
    count: {
      type: Number,
      default: 0,
    },
    size: {
      type: Number,
      default: 0,
    },
    loading: {
      type: Number,
      default: 0,
    },
    uploadUrl: {
      type: String,
    },
    sortUrl: {
      type: String,
    },
    errorSize: {
      type: String,
      default: 'File ":name" is too large to upload',
    },
    errorType: {
      type: String,
      default: "The attached file must be an image",
    },
  };

  static targets = [
    "files",
    "preview",
    "container",
    "template",
    "nullable",
  ];

  connect() {
    const dropzone = this.element.querySelector(".sortable-dropzone");

    if (this.previewElement !== dropzone) {
      for (const attachment of this.attachmentValue) {
        this.renderPreview(attachment);
      }

      this.previewElement = dropzone;
    }

    this.togglePlaceholderShow();

    if (this.sortable) {
      return;
    }

    this.sortable = new SortableList(dropzone, {
      disabled: this.locked,
      filter: ".attach-file-uploader",
      draggable: ".pip",
      animation: 150,
      onEnd: () => {
        this.reorderElements();
      },
    });
  }

  disconnect() {
    this.sortable?.destroy();
    this.sortable = null;
  }

  prepareClone(element) {
    element.dataset.attachAttachmentValue = JSON.stringify(this.orderedAttachments());
    element.querySelector('[data-attach-target="nullable"]').value = "0";
  }

  get locked() {
    return (
      this.filesTarget.closest("fieldset:disabled") !== null || this.filesTarget.hasAttribute("readonly")
    );
  }

  orderedAttachments() {
    const attachments = new Map(
      this.attachmentValue.map((attachment) => [
        String(attachment.id),
        attachment,
      ]),
    );

    return Array.from(this.element.querySelectorAll(".pip input"), (input) =>
      attachments.get(String(input.value)),
    ).filter(Boolean);
  }

  preventDefaults(event) {
    event.preventDefault();
    event.stopPropagation();
  }

  dropFiles(event) {
    if (this.locked) {
      return;
    }

    this.filesTarget.files = event.dataTransfer.files;

    this.filesTarget.dispatchEvent(new Event("change", { bubbles: true }));
  }

  selectFiles(event) {
    if (this.locked) {
      return;
    }

    const input = event.target;

    for (const file of input.files) {
      const sizeMB = file.size / BYTES_PER_MEGABYTE;

      if (this.sizeValue > 0 && sizeMB > this.sizeValue) {
        this.toast(this.errorSizeValue.replace(":name", () => file.name));

        continue;
      }

      this.upload(file);
    }

    // clear
    const data = new DataTransfer();
    input.files = data.files;
  }

  async upload(file) {
    if (this.locked) {
      return;
    }

    this.loadingValue += 1;
    this.element.ariaBusy = "true";

    try {
      const attachment = await uploadFile(this.uploadUrlValue, file, {
        data: {
          storage: this.storageValue,
          group: this.groupValue,
          path: this.pathValue,
          sort: this.countValue + 1,
        },
      });

      if (!this.countValue || this.attachmentValue.length < this.countValue) {
        this.attachmentValue = [
          ...this.attachmentValue,
          attachment,
        ];
        this.renderPreview(attachment);
      }
    } catch (error) {
      console.error("Error:", error);
      this.toast(error.response?.data?.message ?? this.errorTypeValue);
    } finally {
      this.loadingValue -= 1;
      this.element.ariaBusy = String(this.loadingValue > 0);
      this.togglePlaceholderShow();
    }
  }

  remove(event) {
    if (this.locked) {
      return;
    }

    const index = event.currentTarget.dataset.index;

    event.currentTarget.closest(".pip").remove();

    this.attachmentValue = this.attachmentValue.filter((file) => String(file.id) !== String(index));

    this.togglePlaceholderShow();
  }

  /**
   * Keeps the picker and nullable field in sync with the attachment count.
   */
  togglePlaceholderShow() {
    const isToggle = this.attachmentValue.length >= this.countValue && this.countValue !== 0;

    this.containerTarget.classList.toggle("d-none", isToggle);
    this.filesTarget.disabled = isToggle;

    this.nullableTarget.disabled = this.countValue !== 1 || this.attachmentValue.length > 0;
  }

  /**
   * Populates the preview template from the server's attachment metadata.
   *
   * @param {object} attachment - Server metadata used to populate the attachment preview.
   * @param {number | string | null} [replace] - The attachment preview to replace, when supplied.
   */
  renderPreview(attachment, replace = null) {
    const preview = this.templateTarget.content.querySelector("*").cloneNode(true);

    const values = {
      id: attachment.id,
      url: attachment.url,
      original_name: attachment.original_name,
      mime: attachment.mime,
      name: this.nameValue,
    };

    for (const element of [
      preview,
      ...preview.querySelectorAll("*"),
    ]) {
      for (const attribute of element.attributes) {
        element.setAttribute(
          attribute.name,
          attribute.value.replaceAll(
            /{(id|url|original_name|mime|name)}/gi,
            (_placeholder, key) => values[key.toLowerCase()],
          ),
        );
      }
    }

    if (replace !== null) {
      this.element.querySelector(`#attachment-${replace}`).replaceWith(preview);

      return;
    }

    this.containerTarget.insertAdjacentElement("beforebegin", preview);
  }

  reorderElements() {
    if (this.locked) {
      return;
    }

    this.attachmentValue = this.orderedAttachments();
    const items = {};
    const elements = this.element.querySelectorAll(`:scope .pip`);

    for (const [
      index,
      preview,
    ] of elements.entries()) {
      items[preview.querySelector("input").value] = index;
    }

    return fetch(this.sortUrlValue, {
      method: "POST",
      body: JSON.stringify({
        files: items,
      }),
      headers: {
        "Content-Type": "application/json;charset=utf-8",
        "X-CSRF-Token": document.head.querySelector('meta[name="csrf_token"]').content,
      },
    });
  }
}
