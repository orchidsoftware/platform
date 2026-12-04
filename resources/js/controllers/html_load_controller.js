import axios from "axios";

import AppController from "../controller";

export default class HtmlLoadController extends AppController {
  /**
   * Initialization & configuration Turbo.
   */
  initialize() {
    this.axios();
    this.csrf();

    /**
     * Ensures the CSRF token is updated for pages that were reloaded,
     * such as when a user logs into the system.
     */
    addEventListener("turbo:load", () => this.csrf());
  }

  /**
   * Creating an instance Axios.
   */
  axios() {
    Object.assign(globalThis, { axios });
  }

  /**
   * We'll load the axios HTTP library which allows us to easily issue requests to our Laravel back-end. This library automatically handles sending the CSRF token as a header based on the value of the "XSRF" token cookie.
   */
  csrf() {
    const token = document.head.querySelector('meta[name="csrf_token"]');

    if (!token) {
      return;
    }

    /**
     * Next we will register the CSRF Token as a common header with Axios so that
     * all outgoing HTTP requests automatically have it attached. This is just
     * a simple convenience so we don't have to attach every token manually.
     */
    globalThis.axios.defaults.headers.common["X-CSRF-TOKEN"] = token.content;
    globalThis.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";
  }

  /**
   * Scrolls the document back to its top edge.
   */
  goToTop() {
    window.scrollTo({ top: 0, behavior: "smooth" });
  }
}
