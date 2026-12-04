import { Controller } from "@hotwired/stimulus";

const MINIMUM_SCROLL_DISTANCE = 400;

export default class ViewportEntranceToggleController extends Controller {
  initialize() {
    this.intersectionObserver = new IntersectionObserver((entries) =>
      this.processIntersectionEntries(entries),
    );
  }

  connect() {
    this.intersectionObserver.observe(this.element);
  }

  disconnect() {
    this.intersectionObserver.unobserve(this.element);
  }

  // Private
  processIntersectionEntries(entries) {
    for (const entry of entries) {
      this.element.classList.toggle(
        this.data.get("class"),
        entry.isIntersecting &&
          document.body.scrollHeight > document.body.clientHeight + MINIMUM_SCROLL_DISTANCE,
      );
    }
  }
}
