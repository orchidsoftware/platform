import flatpickr from "flatpickr";
import rangePlugin from "flatpickr/dist/plugins/rangePlugin";

import AppController from "./application_controller";
import "flatpickr/dist/l10n";

const DATE_OPTIONS = {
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

export default class DatetimeController extends AppController {
  /**
   * Builds the Flatpickr instance from the field's data attributes.
   */
  connect() {
    const plugins = [];

    if (this.data.get("range")) {
      plugins.push(new rangePlugin({ input: this.data.get("range") }));
    }

    const config = {
      locale: document.documentElement.lang,
      plugins,
      appendTo: this.element.closest(".dropdown") || undefined,
    };

    for (const [
      key,
      value,
    ] of Object.entries(DATE_OPTIONS)) {
      if (!this.data.has(key)) {
        continue;
      }

      if (typeof this.data.get(value) !== "string") {
        config[key] = this.data.get(value);

        continue;
      }

      try {
        config[key] = JSON.parse(this.data.get(value));
      } catch {
        config[key] = this.data.get(value);
      }
    }

    this.fp = flatpickr(this.element.querySelector("input"), config);
  }

  /**
   * Destroys the picker when Stimulus disconnects the field.
   */
  disconnect() {
    this.fp?.destroy();
    this.fp = null;
  }

  /**
   * Selects the date encoded in the action target and fires the picker change event.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  setValue(event) {
    const value = JSON.parse(event.target.dataset.value);
    this.fp.setDate(value, true);
  }

  /**
   * Clear input time.
   */
  clear() {
    this.fp.clear();
  }
}
