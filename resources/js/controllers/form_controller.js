import AppController from "../controller";
import { openDialog } from "../helpers/dialog";

export default class FormController extends AppController {
  static values = {
    needPreventsFormAbandonment: { type: Boolean, default: true },
    hasBeenChanged: { type: Boolean, default: false },
    failedValidationMessage: {
      type: String,
      default: "Something went wrong.",
    },
    submitLoadingMessage: { type: String, default: "Loading..." },
    confirmCancelMessage: {
      type: String,
      default: "Do you really want to leave? You have unsaved changes.",
    },
  };

  /**
   * Focuses the chosen submit button so screen actions can read its form overrides.
   */
  connect() {
    /**
     * Added focus button for Mac OS firefox/safari.
     */
    for (const button of document.querySelectorAll("button[type=submit]")) {
      button.addEventListener("click", (event) => {
        event.target.focus();
      });
    }
  }

  /**
   * Routes a submit event from the associated form.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  submitByForm(event) {
    const formId = this.data.get("id");
    const formElement = document.querySelector(`#${CSS.escape(formId)}`);
    formElement.submit();

    event.preventDefault();

    return false;
  }

  /**
   * Prepares the screen state and submits the chosen form action.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  submit(event) {
    // When Turbo disable
    if (this.getActiveElementAttr("data-turbo") === "false") {
      this.addReserveState(event.target);

      return true;
    }

    if (!this.validateForm(event)) {
      event.preventDefault();

      return false;
    }

    if (this.isSubmit) {
      event.preventDefault();

      return false;
    }

    const action = this.loadFormAction(event);

    if (action === null) {
      event.preventDefault();

      return false;
    }

    this.isSubmit = true;
    this.animateButton(event);

    this.needPreventsFormAbandonmentValue = false;

    const screenEventSubmit = new Event("orchid:screen-submit");
    event.target.dispatchEvent(screenEventSubmit);

    return true;
  }

  /**
   * Applies pending styling to the button that submitted the screen.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  animateButton(event) {
    const button = event.submitter;

    if (button.tagName !== "BUTTON") {
      return;
    }

    button.disabled = true;
    button.setAttribute("aria-busy", "true");
    button.classList.add("cursor-wait", "btn-loading");

    button.innerHTML +=
      '<span class="spinner-loading position-absolute top-50 start-50 translate-middle"><span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span></span>';
  }

  /**
   * Form validation.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  validateForm(event) {
    // Cancellation
    if (
      this.getActiveElementAttr("data-novalidate") === "true" ||
      this.getActiveElementAttr("formnovalidate") === "true" ||
      this.getActiveElementAttr("formnovalidate") === "formnovalidate"
    ) {
      return true;
    }

    if (!event.target.reportValidity()) {
      this.toast(this.failedValidationMessageValue);
      event.target.classList.add("was-validated");

      return false;
    }

    event.target.classList.remove("was-validated");

    return true;
  }

  /**
   * Indicating whether the form is submitted or not.
   *
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  get isSubmit() {
    return this.data.get("submit") === "true";
  }

  /**
   * Reads a submit override from the focused control.
   *
   * @param {string} attribute - The name of the DOM attribute to read.
   * @returns {string | null} - A submit override from the focused control.
   */
  getActiveElementAttr(attribute) {
    return document.activeElement.getAttribute(attribute);
  }

  /**
   * Sets the status whether the form is submitted or not.
   *
   * @param {boolean} value - Whether the form is currently submitting.
   */
  set isSubmit(value) {
    this.data.set("submit", value);
  }

  /**
   * Returns the action address.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {string} - The action address.
   */
  loadFormAction(event) {
    const formAction = this.element.getAttribute("action");
    const activeElementAction = this.getActiveElementAttr("formaction");
    const submitterAction = event.submitter.formAction;

    return activeElementAction || formAction || submitterAction;
  }

  /**
   * Prevents Enter from submitting a single-line input implicitly.
   *
   * @param {KeyboardEvent} event - The key event from a field inside the screen form.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  disableKey(event) {
    const multiline = /textarea/i.test(event.target.tagName) || event.target.isContentEditable;

    if (multiline || event.key !== "Enter") {
      return true;
    }

    event.preventDefault();

    return false;
  }

  /**
   * Trigger for form has been changed.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  changed(event) {
    if (this.element === event.target.form) {
      this.hasBeenChangedValue = true;
    }
  }

  /**
   * Preserves edits by asking before navigation abandons the current form.
   *
   * @param {Event} event - The unload or Turbo navigation event that would discard changes.
   * @returns {Promise<string | undefined>} - The native unload message when the browser is leaving the page.
   */
  async confirmCancel(event) {
    if (event.type === "turbo:before-fetch-request" || event.target?.activeElement?.type === "submit") {
      return;
    }

    if (!(this.needPreventsFormAbandonmentValue === true && this.hasBeenChangedValue === true)) {
      return;
    }

    event.preventDefault();

    if (event.type === "beforeunload") {
      Object.assign(event, { returnValue: this.confirmCancelMessageValue });

      return this.confirmCancelMessageValue; //Gecko + Webkit, Safari, Chrome etc.
    }

    const confirmNavigation = Turbo.config.forms.confirm ?? openDialog;

    if (await confirmNavigation(this.confirmCancelMessageValue)) {
      event.detail.resume();
    }
  }

  /**
   * Adds or updates a hidden input field with name="_state" and id="reserve_state" in the form. Used in case Turbo is disabled.
   *
   * @param {HTMLFormElement} form - The form to which the field is added.
   */
  addReserveState(form) {
    // Get the state value
    const stateValue = this.getState();

    // Find the input element with id 'reserve_state'
    const existingInput = form.querySelector("#reserve_state");

    // If the element already exists, update its value
    if (existingInput) {
      existingInput.value = stateValue;

      return;
    }

    // If the element does not exist, create a new one
    const newInput = document.createElement("input");

    // Set its attributes
    newInput.type = "hidden";
    newInput.id = "reserve_state";
    newInput.name = "_state";
    newInput.value = stateValue;

    // Add the new element to the form
    form.append(newInput);
  }

  // Implement this method to return the state value
  /**
   * Reads the current serialized screen state.
   *
   * @returns {string} - The current serialized screen state.
   */
  getState() {
    return document.querySelector("#screen-state")?.value || "";
  }
}
