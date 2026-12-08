import ApplicationController from "./application_controller";

export default class extends ApplicationController {
    static targets = ["toggle"];

    toggle() {
        const toggle = this.toggleTarget;
        toggle.ariaExpanded = String(toggle.ariaExpanded !== "true");
    }

    close(event) {
        if (
            this.toggleTarget.ariaExpanded !== "true" ||
            event.target.closest("dialog:modal, :popover-open")
        )
            return;

        this.toggleTarget.ariaExpanded = "false";
        this.toggleTarget.focus();
    }
}
