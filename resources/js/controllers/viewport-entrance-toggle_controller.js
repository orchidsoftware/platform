import { Controller } from "@hotwired/stimulus";

const MINIMUM_SCROLL_DISTANCE = 400;

export default class ViewportEntranceToggleController extends Controller {
  /**
   * Creates an observer for the element's viewport intersection.
   */
  initialize() {
    this.intersectionObserver = new IntersectionObserver((entries) =>
      this.processIntersectionEntries(entries),
    );
  }

  /**
   * Starts observing the element when Stimulus connects it.
   */
  connect() {
    this.intersectionObserver.observe(this.element);
  }

  /**
   * Stops observing the element when it leaves the page.
   */
  disconnect() {
    this.intersectionObserver.unobserve(this.element);
  }

  // Private
  /**
   * Updates the configured class after crossing the viewport or scroll threshold.
   *
   * @param {IntersectionObserverEntry[]} entries - The intersection changes reported by the browser.
   */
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
