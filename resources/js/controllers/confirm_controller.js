import ApplicationController from "./application_controller";

export default class extends ApplicationController {
    /**
     *
     * @type {[string, string]}
     */
    static targets = ["message", "button"];

    /**
     *
     * @param message
     */
    setMessage(message) {
        this.messageTarget.innerHTML = message;

        return this;
    }

    /**
     *
     * @param button
     */
    setButton(button) {
        this.buttonTarget.innerHTML = button;

        return this;
    }

    /**
     *
     */
    open(options) {
        this.setButton(options.button).setMessage(options.message);

        options.trigger?.focus({ preventScroll: true });
        this.element.showModal();
    }
}
