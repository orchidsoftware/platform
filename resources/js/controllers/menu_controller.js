import AppController from "./application_controller";

export default class MenuController extends AppController {
  /**
   * Opens or closes the navigation menu from its trigger.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  toggle(event) {
    document.body.classList.toggle("menu-open");
    event.preventDefault();
  }
}
