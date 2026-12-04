import AppController from "./application_controller";

export default class ModalToggleController extends AppController {
  static values = {
    title: {
      type: String,
      default: null,
    },
    key: {
      type: String,
    },
    action: {
      type: String,
    },
    parameters: {
      type: Object,
    },
    open: {
      type: Boolean,
      default: false,
    },
  };

  /**
   * Displays the target modal when the toggle is configured to open immediately.
   */
  connect() {
    setTimeout(() => {
      if (!this.openValue) {
        return;
      }

      this.modal.classList.remove("fade", "in");
      this.targetModal();
    }, 0);
  }

  /**
   * Passes the configured screen action and parameters to the target modal.
   *
   * @param {Event} [event] - The optional click that opened the modal.
   */
  targetModal(event) {
    this.application.getControllerForElementAndIdentifier(this.modal, "modal").open({
      title: this.titleValue || this.modal.dataset.modalTitle,
      submit: this.actionValue,
      params: this.parametersValue,
    });

    event?.preventDefault();
  }

  /**
   * Locates the dialog for this toggle's configured key.
   *
   * @returns {HTMLElement | null} - Locates the dialog for this toggle's configured key.
   */
  get modal() {
    const modalId = `screen-modal-${this.keyValue}`;
    const modal = document.querySelector(`#${CSS.escape(modalId)}`);

    if (modal === null) {
      this.toast("The modal element does not exist.", "warning");
    }

    return modal;
  }
}
