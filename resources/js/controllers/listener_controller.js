import AppController from "./application_controller";

const FIELD_CHANGE_DELAY = 200;

export default class ListenerController extends AppController {
  static classes = [
    "loading",
  ];
  static values = {
    url: {
      type: String,
    },
    watched: {
      type: Array,
      default: [],
    },
  };

  /**
   * Watches the configured screen inputs for changes.
   */
  connect() {
    this.boundFieldHandlers = [];

    for (const name of this.watchedValue) {
      for (const field of document.querySelectorAll(`[name="${CSS.escape(name)}"]`)) {
        const handler = () => this.debouncedHandleFieldChange();
        field.addEventListener("change", handler);
        this.boundFieldHandlers.push({ field, handler });
      }
    }
  }

  /**
   * Removes the listeners registered in `connect` so that fields left in the DOM after a stream update do not keep triggering requests through a controller instance that is no longer connected.
   */
  disconnect() {
    for (const { field, handler } of this.boundFieldHandlers) {
      field.removeEventListener("change", handler);
    }

    this.boundFieldHandlers = [];
  }

  /**
   * Handles the change event on the target fields by asynchronously loading data.
   */
  handleFieldChange() {
    const formElement = this.element.closest("form");
    formElement.classList.add(...this.loadingClasses);

    const data = new FormData(formElement);

    const state = document.querySelector("#screen-state").value;

    // Added state to send
    if (state.length > 0) {
      data.append("_state", state);
    }

    this.loadStream(this.urlValue, data, () => {
      formElement.classList.remove(...this.loadingClasses);
    });
  }

  /**
   * Debounced version of handleFieldChange to prevent multiple rapid requests.
   */
  debouncedHandleFieldChange = this.debounce(() => this.handleFieldChange(), FIELD_CHANGE_DELAY);

  /**
   * Utility function to debounce another function.
   *
   * @param {(...args: unknown[]) => unknown} callback - The callback invoked after the operation is ready.
   * @param {number} wait - The debounce delay in milliseconds.
   * @returns {(...args: unknown[]) => void} - A debounced function.
   */
  debounce(callback, wait) {
    let timeout;

    return (...args) => {
      clearTimeout(timeout);
      timeout = setTimeout(() => callback.apply(this, args), wait);
    };
  }
}
