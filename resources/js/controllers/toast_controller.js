import ApplicationController from "./application_controller";

export default class extends ApplicationController {
    /**
     *
     */
    connect() {
        if (!("content" in document.createElement("template"))) {
            console.warn("Your browser does not support <template>");
        }

        this.template = this.element.querySelector("#toast");

        this.showAllToasts();
    }

    /**
     *
     * @param title
     * @param message
     * @param type
     */
    alert(title, message, type = "warning") {
        this.toast(`<b>${title}</b><br> ${message}`, type);
    }

    /**
     *
     * @param message
     * @param type
     */
    toast(message, type = "warning") {
        const toast = this.template.content
            .querySelector(".toast")
            .cloneNode(true);
        toast.dataset.turboTemporary = "";

        toast.innerHTML = toast.innerHTML
            .replace(/{message}/, message)
            .replace(/{type}/, type);

        this.element.appendChild(toast);
        this.showAllToasts();
    }

    showAllToasts() {
        this.element.querySelectorAll(".toast:not(.show)").forEach(toast => {
            toast.classList.add("show");
            if (toast.dataset.bsAutohide === "false") return;

            let timer;
            const pause = () => clearTimeout(timer);
            const resume = () => {
                pause();
                if (!toast.matches(":hover, :focus-within")) {
                    timer = setTimeout(
                        () => toast.remove(),
                        Number(toast.dataset.bsDelay ?? 5000)
                    );
                }
            };

            toast.addEventListener("pointerenter", pause);
            toast.addEventListener("pointerleave", resume);
            toast.addEventListener("focusin", pause);
            toast.addEventListener("focusout", () => queueMicrotask(resume));
            resume();
        });
    }
}
