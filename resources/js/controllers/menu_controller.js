import ApplicationController from "./application_controller";

export default class extends ApplicationController {
    static targets = ["toggle"];

    toggle() {
        this.setOpen(!document.body.classList.contains("menu-open"));
    }

    close(event) {
        if (
            this.toggleTarget.ariaExpanded !== "true" ||
            event.target.closest("dialog:modal, :popover-open")
        )
            return;

        this.setOpen(false);
        this.toggleTarget.focus();
    }

    setOpen(open) {
        document.body.classList.toggle("menu-open", open);
        this.toggleTarget.ariaExpanded = String(open);
    }
}
