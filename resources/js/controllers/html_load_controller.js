import ApplicationController from "./application_controller";
import axios from "axios";

export default class extends ApplicationController {
    /**
     * Initialization & configuration Turbo
     */
    initialize() {
        this.axios();
        this.csrf();

        /**
         * Ensures the CSRF token is updated for pages that were reloaded,
         * such as when a user logs into the system.
         */
        window.addEventListener("turbo:load", () => this.csrf());
    }

    /**
     * Creating an instance Axios
     */
    axios() {
        window.axios = axios;
    }

    /**
     * We'll load the axios HTTP library which allows us to easily issue requests
     * to our Laravel back-end. This library automatically handles sending the
     * CSRF token as a header based on the value of the "XSRF" token cookie.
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
        window.axios.defaults.headers.common["X-CSRF-TOKEN"] = token.content;
        window.axios.defaults.headers.common["X-Requested-With"] =
            "XMLHttpRequest";
    }

    goToTop(event) {
        if (event?.detail === 0) {
            this.element
                .querySelector(".header-brand")
                ?.focus({ preventScroll: true });
        }

        const reduceMotion = window.matchMedia(
            "(prefers-reduced-motion: reduce)"
        ).matches;
        window.scrollTo({
            top: 0,
            behavior: reduceMotion ? "instant" : "smooth",
        });
    }
}
