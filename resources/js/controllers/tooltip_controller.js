import ApplicationController from "./application_controller";
import { attachHint } from "../helpers/hint";

export default class extends ApplicationController {
    connect() {
        this.title = this.element.title;
        if (!this.title) return;

        this.element.removeAttribute("title");
        this.disposeHint = attachHint(this.element, {
            text: this.title,
            placement: this.element.dataset.placement ?? "top",
            type: "tooltip",
        });
    }

    disconnect() {
        this.disposeHint?.();
        if (this.title) this.element.title = this.title;
    }
}
