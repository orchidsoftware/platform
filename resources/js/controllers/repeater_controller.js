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

  /**
   * Indexes the initial rows and enables readonly values to join form submission.
   */
  connect() {
    this.reindexRows();
    this.onFormData = (event) => this.appendReadonlyValues(event);
    document.addEventListener("formdata", this.onFormData);
    this.detectMaxRows();
  }

  /**
   * Removes this repeater's form-data listener.
   */
  disconnect() {
    document.removeEventListener("formdata", this.onFormData);
  }

  /**
   * Adds values that a readonly fieldset would otherwise omit from submission.
   *
   * @param {FormDataEvent} event - The form-data event that receives readonly field values.
   */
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

  /**
   * Checks whether a control represents a successful field for this form.
   *
   * @param {HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement} control - The native control belonging to the current repeater row.
   * @param {HTMLFormElement} form - The form whose field values are being collected.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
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

  /**
   * Checks whether an ancestor fieldset suppresses this control.
   *
   * @param {HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement} control - The native control belonging to the current repeater row.
   * @returns {boolean} - Whether the control is submitted by its ancestor fieldsets.
   */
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

  /**
   * Appends an editable row if the repeater can accept another entry.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  addRow(event) {
    event.preventDefault();
    if (this.locked || this.atLimit) {
      return;
    }

    this.rowsTarget.append(this.createRow());
    this.changed();
  }

  /**
   * Removes the row targeted by the action.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  deleteRow(event) {
    event.preventDefault();
    const row = this.findRow(event.target);

    if (!row || this.locked) {
      return;
    }

    row.remove();
    this.changed();
  }

  /**
   * Copies a row and initializes widgets without sharing their original nodes.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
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

  /**
   * Matches native controls by their field-name suffix and occurrence.
   *
   * @param {HTMLElement} row - The row whose fields or placement are being updated.
   * @param {HTMLElement} clone - The destination row containing the corresponding controls.
   */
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

  /**
   * Transfers the selected option or value into the cloned control.
   *
   * @param {HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement} source - The original control holding the current value.
   * @param {HTMLElement} target - The cloned element receiving the original field state.
   */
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

  /**
   * Lets each Stimulus widget copy state to its cloned element.
   *
   * @param {HTMLElement} source - The original row holding the live Stimulus widgets.
   * @param {HTMLElement} target - The cloned element receiving the original field state.
   */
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

  /**
   * Places the selected row above its previous sibling.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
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

  /**
   * Places the selected row below its next sibling.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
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

  /**
   * Clones the template and replaces identifiers with a fresh row index.
   *
   * @returns {HTMLElement} - Clones the template and replaces identifiers with a fresh row index.
   */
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

  /**
   * Reindexes rows and notifies the form that the collection changed.
   */
  changed() {
    this.reindexRows();
    this.detectMaxRows();
    this.emptyTarget.dispatchEvent(new Event("change", { bubbles: true }));
  }

  /**
   * Renames visible rows and retains each radio button's selected state.
   */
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

  /**
   * Rewrites nested field indices for a row in its new position.
   *
   * @param {HTMLElement} row - The row whose fields or placement are being updated.
   * @param {number} index - The zero-based position in the editor or row collection.
   */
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

  /**
   * Transforms field references and traverses nested row templates.
   *
   * @param {DocumentFragment | Element} root - The DOM subtree whose attributes are transformed.
   * @param {string[]} attributes - The attribute names eligible for transformation.
   * @param {(value: string) => string} transform - The transformation applied to the existing text or attribute.
   */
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

  /**
   * Finds a row owned by this repeater from a descendant element.
   *
   * @param {HTMLElement} element - The element associated with the current operation.
   * @returns {HTMLElement | null} - The owning row, if the element belongs to this collection.
   */
  findRow(element) {
    const row = element.closest("[data-repeater-row]");

    return this.rowTargets.includes(row) ? row : null;
  }

  /**
   * Checks whether the configured maximum row count has been reached.
   *
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  get atLimit() {
    const value = this.data.get("rows");

    return value !== null && value !== "" && this.rowTargets.length >= Number(value);
  }

  /**
   * Checks whether readonly or disabled state blocks row edits.
   *
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  get locked() {
    return this.data.get("readonly") === "true" || this.data.get("disabled") === "true";
  }

  /**
   * Updates the availability of the add and duplicate controls.
   */
  detectMaxRows() {
    this.addRowTarget.classList.toggle("d-none", this.locked || this.atLimit);
    for (const button of this.element.querySelectorAll("[data-repeater-clone]")) {
      if (button.closest('[data-controller~="repeater"]') === this.element) {
        button.disabled = this.atLimit;
      }
    }
  }
}
