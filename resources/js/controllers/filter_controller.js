import * as Turbo from "@hotwired/turbo";
import qs from "qs";

import AppController from "./application_controller";

const FILTER_RIGHT_INSET = 4;

export default class FilterController extends AppController {
  /**
   * Lists the dropdown panels managed by this controller.
   *
   * @returns {string[]} - Lists the dropdown panels managed by this controller.
   */
  static get targets() {
    return [
      "filterItem",
    ];
  }

  /**
   * Sets up dropdown focus and keyboard submission.
   */
  connect() {
    // set focus first element for open dropdown
    this.element.addEventListener("show.bs.dropdown", () => {
      setTimeout(() => {
        this.element.querySelector("input,textarea,select")?.focus();
      }, 0);
    });
    for (const element of this.element.querySelectorAll("input,textarea,select")) {
      element.addEventListener("keydown", (event) => {
        if (event.key === "Enter") {
          this.element.querySelector("button[type='submit']").click();
        }
      });
    }
  }

  /**
   * Notifies screen listeners and navigates to the selected filters.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  submit(event) {
    const screenEventSubmit = new Event("orchid:screen-submit");
    event.target.dispatchEvent(screenEventSubmit);

    this.setAllFilter();
    event.preventDefault();
  }

  /**
   * Opens or toggles the chosen panel and positions it beside its trigger.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  onFilterClick(event) {
    const currentIndex = this.filterItemTargets.findIndex((target) => target.classList.contains("show"));
    const element = event.currentTarget;
    const index = parseInt(element.dataset.filterIndex);
    const filterItem = this.filterItemTargets[index];

    if (currentIndex !== -1) {
      // hidden current filter item
      this.filterItemTargets[currentIndex].classList.remove("show");

      if (currentIndex === index) {
        return;
      }
    }

    // show and position
    filterItem.classList.add("show");
    filterItem.style.top = `${element.offsetTop}px`;
    filterItem.style.left = `${element.offsetParent.offsetWidth - FILTER_RIGHT_INSET}px`;
  }

  /**
   * Keeps dropdown clicks from reaching the surrounding menu handler.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  onMenuClick(event) {
    event.stopPropagation();
  }

  /**
   * Serializes the filter form and retains the active sort order.
   */
  setAllFilter() {
    const formElement = document.querySelector("#filters");

    const filters = this.formToObject(formElement);
    filters.sort = this.getUrlParameter("sort");

    const params = qs.stringify(this.removeEmpty(filters), {
      encodeValuesOnly: true,
      arrayFormat: "repeat",
    });

    Turbo.visit(this.getUrl(params), { action: "replace" });
  }

  /**
   * Keeps only populated filter fields for the query string.
   *
   * @param {Record<string, unknown>} filter - The filter values collected from the form.
   * @returns {Record<string, unknown>} - Keeps only populated filter fields for the query string.
   */
  removeEmpty(filter) {
    const entries = Object.entries(filter).filter(
      ([
        ,
        value,
      ]) =>
        ![
          null,
          undefined,
          "",
        ].includes(value),
    );

    return Object.fromEntries(entries);
  }

  /**
   * Clears filter parameters and retains the active sort order.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  clear(event) {
    const filters = {
      sort: this.getUrlParameter("sort"),
    };

    const params = qs.stringify(this.removeEmpty(filters), {
      encodeValuesOnly: true,
      arrayFormat: "repeat",
    });

    Turbo.visit(this.getUrl(params), { action: "replace" });
    event.preventDefault();
  }

  /**
   * Resets the controls for one filter badge and submits the remaining filters.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  clearFilter(event) {
    const { filter } = event.currentTarget.dataset;

    for (const element of document.querySelectorAll(`input[name^='filter[${CSS.escape(filter)}]']`)) {
      element.value = "";
    }

    for (const element of document.querySelectorAll(`select[name^='filter[${CSS.escape(filter)}]']`)) {
      element.selectedIndex = -1;
    }

    this.element.remove();
    this.setAllFilter();
    event.preventDefault();
  }

  /**
   * Reads the first matching query parameter on the current page.
   *
   * @param {string} property - The query parameter name to look up.
   * @returns {string} - The first matching query parameter on the current page.
   */
  getUrlParameter(property) {
    return new URLSearchParams(location.search).get(property) ?? "";
  }

  /**
   * Builds the filter destination for the current route.
   *
   * @param {string | Record<string, string>} params - The query parameters sent to the destination.
   * @returns {string} - The filter destination for the current route.
   */
  getUrl(params) {
    return `${location.origin + location.pathname}?${params}`;
  }
}
