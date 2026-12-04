import { Controller } from "@hotwired/stimulus";

const REFRESH_DRAG_DISTANCE = 150;

export default class PullToRefreshController extends Controller {
  /**
   * Records where the current drag gesture started.
   *
   * @param {TouchEvent} event - The touch event at the start of the drag.
   */
  touchstart(event) {
    this.startPageY = event.touches[0].screenY;
  }

  /**
   * Recognizes a downward pull when the page is already at its top edge.
   *
   * @param {TouchEvent} event - The touch movement used to measure the pull distance.
   */
  touchmove(event) {
    if (this.willRefresh) {
      return;
    }

    const scrollTop = document.body.scrollTop;
    const dy = event.changedTouches[0].screenY - this.startPageY;

    if (!(scrollTop < 1 && dy > REFRESH_DRAG_DISTANCE)) {
      return;
    }

    this.willRefresh = true;
    this.element.style = "filter: blur(1px);opacity: 0.2;touch-action: none;";
  }

  /**
   * Refreshes the page when the completed drag crossed the threshold.
   */
  touchend() {
    if (this.willRefresh) {
      Turbo.visit(location.toString(), { action: "replace" });
    }
  }
}
