import AppController from "./application_controller";

const CONTROLS_SELECTOR = "input[name], select[name], textarea[name]";

export default class RepeaterController extends AppController {
  static targets = [
    "addRow",
    "rows",
    "row",
    "template",
    "empty",
  ];

  connect() {
    this.reindexRows();
    this.onFormData = (event) => this.appendReadonlyValues(event);
    document.addEventListener("formdata", this.onFormData);
    this.detectMaxRows();
  }

  disconnect() {
    document.removeEventListener("formdata", this.onFormData);
  }

  appendReadonlyValues(event) {
    if (
      this.data.get("readonly") !== "true" ||
      this.data.get("disabled") === "true" ||
      this.element.parentElement?.closest(
        '[data-controller~="repeater"][data-repeater-readonly="true"]:not([data-repeater-disabled="true"])',
      )
    ) {
      return;
    }

    for (const control of this.rowsTarget.querySelectorAll(CONTROLS_SELECTOR)) {
      if (!this.#canSubmitReadonlyControl(control, event.target)) {
        continue;
      }

      const values =
        control.tagName === "SELECT"
          ? [
              ...control.selectedOptions,
            ]
              .filter((option) => !option.disabled && !option.parentElement?.disabled)
              .map((option) => option.value)
          : [
              control.value,
            ];

      for (const value of values) {
        event.formData.append(control.name, value);
      }
    }
  }

  #canSubmitReadonlyControl(control, form) {
    const ignoredTypes = [
      "file",
      "submit",
      "image",
      "button",
      "reset",
    ];

    const isBelongsToForm = control.form === form && Boolean(control.name);

    if (!isBelongsToForm || control.disabled || ignoredTypes.includes(control.type)) {
      return false;
    }

    if (
      [
        "checkbox",
        "radio",
      ].includes(control.type) &&
      !control.checked
    ) {
      return false;
    }

    return this.#isInsideEnabledFieldsets(control);
  }

  #isInsideEnabledFieldsets(control) {
    for (let parent = control.parentElement; parent; parent = parent.parentElement) {
      if (
        parent.tagName !== "FIELDSET" ||
        !parent.disabled ||
        Object.hasOwn(parent.dataset, "repeaterReadonlyFieldset")
      ) {
        continue;
      }

      const legend = [
        ...parent.children,
      ].find((child) => child.tagName === "LEGEND");

      if (!legend?.contains(control)) {
        return false;
      }
    }

    return true;
  }

  addRow(event) {
    event.preventDefault();
    if (this.locked || this.atLimit) {
      return;
    }

    this.rowsTarget.append(this.createRow());
    this.changed();
  }

  deleteRow(event) {
    event.preventDefault();
    const row = this.findRow(event.target);

    if (!row || this.locked) {
      return;
    }

    row.remove();
    this.changed();
  }

  cloneRow(event) {
    event.preventDefault();
    const row = this.findRow(event.target);

    if (!row || this.locked || this.atLimit) {
      return;
    }

    const clone = this.createRow();

    this.#copyRowControls(row, clone);
    this.prepareWidgetClones(row, clone);
    row.after(clone);
    this.changed();
  }

  #copyRowControls(row, clone) {
    const controls = [
      ...row.querySelectorAll(CONTROLS_SELECTOR),
    ];

    const prefix = `${this.data.get("name")}[`;
    const suffix = (name) => name.slice(name.indexOf("]", prefix.length) + 1);
    const used = new Map();

    for (const target of clone.querySelectorAll(CONTROLS_SELECTOR)) {
      const key = suffix(target.name);
      const offset = used.get(key) || 0;
      const source = controls.filter((control) => suffix(control.name) === key)[offset];
      used.set(key, offset + 1);
      if (!source || target.type === "file") {
        continue;
      }

      this.#copyControl(source, target);
    }
  }

  #copyControl(source, target) {
    if (target.tagName === "SELECT") {
      target.replaceChildren(
        ...Array.from(source.options, (option) => {
          const copy = option.cloneNode(true);
          copy.selected = option.selected;

          return copy;
        }),
      );

      return;
    }

    target.value = source.value;
    target.checked = source.checked;
  }

  prepareWidgetClones(source, target) {
    const sources = new Map();

    for (const element of source.querySelectorAll("[data-controller]")) {
      const identifiers = element.dataset.controller.match(/\S+/g) ?? [];

      for (const identifier of identifiers) {
        if (!sources.has(identifier)) {
          sources.set(identifier, []);
        }

        sources.get(identifier).push(element);
      }
    }

    for (const element of target.querySelectorAll("[data-controller]")) {
      const identifiers = element.dataset.controller.match(/\S+/g) ?? [];

      for (const identifier of identifiers) {
        const original = sources.get(identifier)?.shift();

        if (!original) {
          continue;
        }

        // Widgets own any state that fresh native controls cannot represent.
        this.application.getControllerForElementAndIdentifier(original, identifier)?.prepareClone?.(element);
      }
    }
  }

  moveUp(event) {
    event.preventDefault();
    const row = this.findRow(event.target);
    const previous = row?.previousElementSibling;

    if (!previous || this.locked) {
      return;
    }

    previous.before(row);
    this.changed();
  }

  moveDown(event) {
    event.preventDefault();
    const row = this.findRow(event.target);
    const next = row?.nextElementSibling;

    if (!next || this.locked) {
      return;
    }

    next.after(row);
    this.changed();
  }

  createRow() {
    const row = this.templateTarget.content.firstElementChild.cloneNode(true);
    const index = Number(this.data.get("index")) || 0;
    this.data.set("index", index + 1);
    const placeholder = this.data.get("placeholder");
    this.mapAttributes(
      row,
      [
        "name",
        "id",
        "for",
        "aria-describedby",
        "aria-labelledby",
        "data-datetime-range",
      ],
      (value) => value.replaceAll(placeholder, () => index),
    );

    return row;
  }

  changed() {
    this.reindexRows();
    this.detectMaxRows();
    this.emptyTarget.dispatchEvent(new Event("change", { bubbles: true }));
  }

  reindexRows() {
    const radios = this.rowTargets
      .flatMap((row) => [
        ...row.querySelectorAll('input[type="radio"]'),
      ])
      .filter((control) => control.type === "radio")
      .map((control) => [
        control,
        control.checked,
      ]);

    for (const [
      index,
      row,
    ] of this.rowTargets.entries()) {
      this.renameRow(row, index);
    }

    for (const [
      control,
      checked,
    ] of radios) {
      control.checked = checked;
    }
  }

  renameRow(row, index) {
    const prefix = `${this.data.get("name")}[`;
    this.mapAttributes(
      row,
      [
        "name",
      ],
      (value) => {
        if (!value.startsWith(prefix)) {
          return value;
        }

        const end = value.indexOf("]", prefix.length);

        return `${prefix}${index}${value.slice(end)}`;
      },
    );
  }

  mapAttributes(root, attributes, transform) {
    for (const element of root.querySelectorAll("*")) {
      for (const attribute of element.attributes) {
        const fieldName =
          /^data-.+-name(?:-value)?$/.test(attribute.name) &&
          attribute.value.startsWith(`${this.data.get("name")}[`);

        if (attributes.includes(attribute.name) || fieldName) {
          element.setAttribute(attribute.name, transform(attribute.value));
        }
      }

      if (element.tagName === "TEMPLATE") {
        this.mapAttributes(element.content, attributes, transform);
      }
    }
  }

  findRow(element) {
    const row = element.closest("[data-repeater-row]");

    return this.rowTargets.includes(row) ? row : null;
  }

  get atLimit() {
    const value = this.data.get("rows");

    return value !== null && value !== "" && this.rowTargets.length >= Number(value);
  }

  get locked() {
    return this.data.get("readonly") === "true" || this.data.get("disabled") === "true";
  }

  detectMaxRows() {
    this.addRowTarget.classList.toggle("d-none", this.locked || this.atLimit);
    for (const button of this.element.querySelectorAll("[data-repeater-clone]")) {
      if (button.closest('[data-controller~="repeater"]') === this.element) {
        button.disabled = this.atLimit;
      }
    }
  }
}
