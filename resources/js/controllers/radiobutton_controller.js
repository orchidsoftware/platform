import AppController from "./application_controller";

export default class RadiobuttonController extends AppController {
  /**
   * Updates the radio group from the selected option.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  checked(event) {
    for (const input of event.target.offsetParent.querySelectorAll("input")) {
      input.removeAttribute("checked");
    }

    for (const label of event.target.offsetParent.querySelectorAll("label")) {
      label.classList.remove("active");
    }

    event.target.classList.add("active");
    event.target.setAttribute("checked", "checked");
    event.target.dispatchEvent(new Event("change"));
  }
}
