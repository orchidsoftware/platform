import SortableList from "sortablejs";

import AppController from "./application_controller";

export default class SortableController extends AppController {
  static values = {
    model: String,
    action: String,
    selector: {
      type: String,
      default: ".reorder-handle",
    },
    successMessage: {
      type: String,
      default: "Sorting saved successfully.",
    },
    failureMessage: {
      type: String,
      default: "Failed to save sorting.",
    },
  };

  connect() {
    this.sortable = new SortableList(this.element, {
      animation: 150,
      handle: this.selectorValue,
      onEnd: () => this.reorderElements(),
    });
  }

  disconnect() {
    this.sortable?.destroy();
  }

  moveUp(event) {
    this.moveItem(event, -1);
  }

  moveDown(event) {
    this.moveItem(event, 1);
  }

  moveItem(event, direction) {
    event.preventDefault();

    const item = event.currentTarget.closest("[data-model-id]");
    const sibling = direction < 0 ? item?.previousElementSibling : item?.nextElementSibling;

    if (!item || !sibling) {
      return;
    }

    this.element.insertBefore(direction < 0 ? item : sibling, direction < 0 ? sibling : item);

    this.reorderElements();
    event.currentTarget.focus();
  }

  /**
   * Reorder the elements based on the new order.
   */
  async reorderElements() {
    const params = {
      model: this.modelValue,
      items: [],
    };

    const elements = this.element.querySelectorAll(this.selectorValue);

    for (const [
      index,
      element,
    ] of elements.entries()) {
      params.items.push({
        id: element.closest("[data-model-id]").dataset.modelId,
        sortOrder: index,
      });
    }

    try {
      await axios.post(this.actionValue, params);
      this.toast(this.successMessageValue);
    } catch (error) {
      console.error(error);
      this.toast(this.failureMessageValue, "danger");
    }
  }
}
