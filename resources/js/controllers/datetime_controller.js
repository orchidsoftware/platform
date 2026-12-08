import flatpickr from "flatpickr";
import rangePlugin from "flatpickr/dist/plugins/rangePlugin";
import ApplicationController from "./application_controller";
import "flatpickr/dist/l10n";

export default class extends ApplicationController {
    /**
     *
     */
    connect() {
        const plugins = [];

        if (this.data.get("range")) {
            plugins.push(new rangePlugin({ input: this.data.get("range") }));
        }

        const configsAttributes = {
            enableTime: "enable-time",
            time_24hr: "time_24hr",
            allowInput: "allow-input",
            dateFormat: "date-format",
            noCalendar: "no-calendar",
            minuteIncrement: "minute-increment",
            hourIncrement: "hour-increment",
            static: "static",
            disableMobile: "disable-mobile",
            inline: "inline",
            position: "position",
            shorthandCurrentMonth: "shorthand-current-month",
            showMonths: "show-months",
            weekNumbers: "week-numbers",
            allowEmpty: "allowEmpty",
            placeholder: "placeholder",
            enable: "enable",
            disable: "disable",
            maxDate: "max-date",
            minDate: "min-date",
            mode: "mode",
            defaultDate: "default-date",
            altInput: "alt-input",
            altFormat: "alt-format",
        };

        const config = {
            locale: document.documentElement.lang,
            plugins,
            appendTo: this.element.closest(".dropdown") || undefined,
        };

        Object.entries(configsAttributes).forEach(([key, value]) => {
            if (!this.data.has(key)) {
                return;
            }

            if (typeof this.data.get(value) !== "string") {
                config[key] = this.data.get(value);
                return;
            }

            try {
                config[key] = JSON.parse(this.data.get(value));
            } catch (error) {
                config[key] = this.data.get(value);
            }
        });

        const input = this.element.querySelector("input");
        if (input.readOnly || input.matches(":disabled")) {
            config.allowInput = false;
            config.clickOpens = false;
            config.disableMobile = true;
            config.inline = false;
        }

        const overlay = this.element.closest(
            "dialog, [popover], .dropdown-menu"
        );
        const floating = overlay && !config.inline && !config.static;
        if (overlay) {
            config.appendTo = config.inline ? undefined : overlay;
        }

        if (floating) {
            config.onPreCalendarPosition = (_, __, picker) => {
                const style = picker.calendarContainer.style;
                style.setProperty("--calendar-page-x", `${window.scrollX}px`);
                style.setProperty("--calendar-page-y", `${window.scrollY}px`);
            };
            config.onOpen = (_, __, picker) =>
                this.watchOverlay(overlay, picker);
            config.onClose = () => this.calendarEvents?.abort();
        }

        this.fp = flatpickr(input, config);
        const trigger = this.fp.altInput ?? input;
        trigger.classList.toggle(
            "datetime-inline-input",
            this.fp.config.inline
        );
        const calendar = this.fp.calendarContainer;
        calendar?.classList.add("orchid-calendar");
        if (floating) calendar?.classList.add("orchid-calendar-overlay");
    }

    disconnect() {
        this.calendarEvents?.abort();
        this.fp?.input.classList.remove("datetime-inline-input");
        this.fp?.destroy();
        this.fp = null;
    }

    watchOverlay(overlay, picker) {
        if (!picker.calendarContainer) return;

        this.calendarEvents?.abort();
        this.calendarEvents = new AbortController();
        const { signal } = this.calendarEvents;
        const focused = document.activeElement;
        const input = picker.config.ignoredFocusElements.includes(focused)
            ? focused
            : (picker.altInput ?? picker.input);
        overlay.addEventListener(
            "beforetoggle",
            event => {
                if (event.newState === "closed") picker.close();
            },
            { signal }
        );
        document.addEventListener(
            "scroll",
            event => {
                if (event.target.contains?.(input)) picker._positionCalendar();
            },
            { capture: true, passive: true, signal }
        );
        window.addEventListener(
            "keydown",
            event => {
                if (event.key !== "Escape") return;

                const target = event.target;
                if (
                    !(target instanceof Node) ||
                    (target !== input &&
                        !this.element.contains(target) &&
                        !picker.calendarContainer.contains(target))
                )
                    return;

                event.preventDefault();
                event.stopPropagation();
                input.focus({ preventScroll: true });
                picker.close();
            },
            { capture: true, signal }
        );
    }

    /**
     *
     * @param event
     */
    setValue(event) {
        if (this.locked) return;

        const value = JSON.parse(event.currentTarget.dataset.value);
        // Flatpickr's redraw hooks expect a calendar on desktop.
        this.fp.setDate(value, !this.fp.isMobile);

        if (this.fp.isMobile) {
            this.fp.input.dispatchEvent(new Event("change", { bubbles: true }));
            this.fp.input.dispatchEvent(new Event("input", { bubbles: true }));
        }
    }

    /**
     * Clear input time
     */
    clear() {
        if (this.locked) return;

        this.fp.clear();
    }

    get locked() {
        return (
            this.element.hasAttribute("data-field-readonly") ||
            this.fp.input.matches(":disabled")
        );
    }
}
