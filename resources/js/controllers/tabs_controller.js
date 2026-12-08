import ApplicationController from "./application_controller";

export default class extends ApplicationController {
    connect() {
        const tabs = this.tabs();
        const saved = document.getElementById(tabs[this.location]?.[this.slug]);
        const active = this.data.get("active-tab") ? null : saved;
        this.activate(
            active ?? this.controls.find(tab => tab.ariaSelected === "true")
        );
    }

    get location() {
        return location.href.split(/[?#]/)[0];
    }

    get slug() {
        return this.data.get("slug");
    }

    get controls() {
        return Array.from(this.element.querySelectorAll('[role="tab"]')).filter(
            tab => tab.closest('[data-controller~="tabs"]') === this.element
        );
    }

    setActiveTab(event) {
        event.preventDefault();
        this.select(event.currentTarget);
    }

    navigate(event) {
        const tabs = this.controls;
        const index = tabs.indexOf(event.target);
        if (index < 0) return;

        if (event.key === " ") {
            event.preventDefault();
            if (!event.repeat) this.select(tabs[index]);
            return;
        }

        let next;
        if (event.key === "Home") next = 0;
        else if (event.key === "End") next = tabs.length - 1;
        else if (event.key === "ArrowLeft" || event.key === "ArrowRight") {
            const step = event.key === "ArrowLeft" ? -1 : 1;
            const direction =
                getComputedStyle(this.element).direction === "rtl" ? -1 : 1;
            next = (index + step * direction + tabs.length) % tabs.length;
        } else return;

        event.preventDefault();
        tabs[next].focus();
        this.select(tabs[next]);
    }

    select(tab) {
        this.activate(tab);
        const tabs = this.tabs();
        tabs[this.location] ??= {};
        tabs[this.location][this.slug] = tab.id;
        localStorage.setItem("tabs", JSON.stringify(tabs));
    }

    activate(active) {
        const tabs = this.controls;
        if (!tabs.includes(active)) return;

        for (const tab of tabs) {
            const selected = tab === active;
            tab.ariaSelected = String(selected);
            tab.tabIndex = selected ? 0 : -1;
            tab.classList.toggle("active", selected);
            document
                .getElementById(tab.getAttribute("aria-controls"))
                ?.classList.toggle("active", selected);
        }
        active.dispatchEvent(new Event("shown.bs.tab", { bubbles: true }));
    }

    tabs() {
        return JSON.parse(localStorage.getItem("tabs")) ?? {};
    }
}
