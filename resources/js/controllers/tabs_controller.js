import { Tab } from "bootstrap";

import AppController from "./application_controller";

export default class TabsController extends AppController {
  /**
   * Activates Bootstrap tabs and restores the last selected tab for the screen.
   */
  connect() {
    const tabs = this.tabs();
    const location = globalThis.location.href.split(/[?#]/, 1)[0];
    const activeId = tabs[location][this.data.get("slug")];

    for (const element of this.element.querySelectorAll('a[role="tablist"]')) {
      const tab = Tab.getOrCreateInstance(element);

      element.addEventListener("click", (event) => {
        event.preventDefault();
        tab.show();
      });
    }

    if (activeId !== null && !this.data.get("active-tab")) {
      Tab.getOrCreateInstance(document.querySelector(`#${CSS.escape(activeId)}`)).show();
    }
  }

  /**
   * Stores the tab selected by the user for the current screen.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   * @returns {unknown} - Stores the tab selected by the user for the current screen.
   */
  setActiveTab(event) {
    const activeId = event.target.id;
    const tabs = this.tabs();
    const location = globalThis.location.href.split(/[?#]/, 1)[0];

    tabs[location][this.data.get("slug")] = activeId;
    localStorage.setItem("tabs", JSON.stringify(tabs));

    Tab.getOrCreateInstance(document.querySelector(`#${CSS.escape(activeId)}`)).show();

    return event.preventDefault();
  }

  /**
   * Reads the saved tab selection state from local storage.
   *
   * @returns {object} - The saved tab selection state from local storage.
   */
  tabs() {
    let tabs = JSON.parse(localStorage.getItem("tabs"));
    const location = globalThis.location.href.split(/[?#]/, 1)[0];

    if (tabs === null) {
      tabs = {};
    }

    if (tabs[location] === undefined) {
      tabs[location] = {};
    }

    if (tabs[location][this.data.get("slug")] === undefined) {
      tabs[location][this.data.get("slug")] = null;
    }

    return tabs;
  }
}
