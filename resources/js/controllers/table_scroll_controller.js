import ApplicationController from "./application_controller";

export default class extends ApplicationController {
    static values = { label: String };

    connect() {
        this.observer = new ResizeObserver(() => this.updateFocus());
        this.observer.observe(this.element);
        this.observer.observe(this.element.firstElementChild);
    }

    disconnect() {
        this.observer.disconnect();
    }

    scroll(event) {
        if (event.target !== this.element || this.element.tabIndex !== 0) {
            return;
        }

        event.preventDefault();
        const step = event.key === "ArrowLeft" ? -40 : 40;
        this.element.scrollBy({ left: step });
    }

    updateFocus() {
        const { scrollWidth, clientWidth } = this.element;

        if (scrollWidth > clientWidth) {
            this.element.tabIndex = 0;
            this.element.setAttribute("role", "region");
            this.element.setAttribute("aria-label", this.labelValue);
            return;
        }

        this.element.removeAttribute("tabindex");
        this.element.removeAttribute("role");
        this.element.removeAttribute("aria-label");
    }
}
