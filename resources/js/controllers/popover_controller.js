import ApplicationController from "./application_controller";
import { attachHint } from "../helpers/hint";

export default class extends ApplicationController {
    connect() {
        const { bsContent, bsPlacement } = this.element.dataset;
        this.disposeHint = attachHint(this.element, {
            text: bsContent,
            placement: bsPlacement,
            type: "popover",
        });
    }

    disconnect() {
        this.disposeHint?.();
    }
}
