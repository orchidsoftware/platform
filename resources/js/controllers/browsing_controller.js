import AppController from "./application_controller";

const IFRAME_RESIZE_INTERVAL = 100;

export default class BrowsingController extends AppController {
  /**
   * Keeps the embedded page's iframe height aligned with its contents.
   */
  connect() {
    // Selecting the iframe element
    const iframe = this.element.querySelector("iframe");

    // Resize for SPA
    this.resizeTimer = setInterval(() => {
      // Set color background
      iframe.contentDocument.body.style.backgroundColor = "initial";
      iframe.contentDocument.body.style.overflow = "hidden";

      const body = iframe.contentWindow.document.body;

      iframe.contentDocument.body.style.height = "inherit";
      iframe.style.height = `${Math.max(body.scrollHeight, body.offsetHeight)}px`;
    }, IFRAME_RESIZE_INTERVAL);
  }

  /**
   * Stops the iframe resize timer when the widget is removed.
   */
  disconnect() {
    clearTimeout(this.resizeTimer);
  }
}
