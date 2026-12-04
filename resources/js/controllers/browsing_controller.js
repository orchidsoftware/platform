import ApplicationController from "./application_controller";

export default class extends ApplicationController {
    /**
     *
     */
    connect() {
        // Selecting the iframe element
        var iframe = this.element.querySelector("iframe");

        // Resize for SPA
        this.resizeTimer = setInterval(() => {
            const body = iframe.contentDocument?.body;
            if (!body) {
                return;
            }

            body.style.backgroundColor = "initial";
            body.style.overflow = "hidden";
            body.style.height = "inherit";
            iframe.style.height =
                Math.max(body.scrollHeight, body.offsetHeight) + "px";
        }, 100);
    }

    disconnect() {
        clearTimeout(this.resizeTimer);
    }
}
