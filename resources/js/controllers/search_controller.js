import AppController from "./application_controller";

export default class SearchController extends AppController {
  static values = {
    failedMessage: {
      type: String,
      default: "Search is temporarily unavailable.",
    },
  };

  static targets = [
    "query",
    "result",
    "placeholder",
  ];

  static classes = [
    "hidden",
  ];

  /**
   * Initializes the request state and keyboard selection for search results.
   */
  connect() {
    this.index = -1;
    this.requestId = 0;
  }

  /**
   * Schedules search results for the current input.
   */
  query() {
    const query = this.queryTarget.value.trim();

    if (query === "") {
      this.requestId++;
      this.hidePlaceholder();
      this.resultTarget.replaceChildren();
      this.resultTarget.classList.add(this.hiddenClass);

      return;
    }

    this.fetchResults(query);
  }

  /**
   * Refreshes the results for the latest outstanding search.
   *
   * @param {string} query - The search text entered in the field.
   */
  async fetchResults(query) {
    const requestId = ++this.requestId;
    const hasResults = this.resultTarget.childElementCount > 0;
    this.resultTarget.classList.toggle(this.hiddenClass, !hasResults);
    hasResults ? this.hidePlaceholder() : this.showPlaceholder();

    try {
      const html = await this.#requestResults(query);

      if (!this.#finishRequest(requestId) || query !== this.queryTarget.value.trim()) {
        return;
      }

      this.resultTarget.innerHTML = html;
      this.revealResults();
    } catch {
      if (this.#finishRequest(requestId)) {
        // eslint-disable-next-line no-alert -- Preserve the native search failure notice.
        alert(this.failedMessageValue);
      }
    }
  }

  /**
   * Posts a search query and reads the returned results fragment.
   *
   * @param {string} query - The search text entered in the field.
   * @returns {Promise<string>} - Completion of the asynchronous operation.
   */
  async #requestResults(query) {
    const response = await fetch(this.prefix(`/search/${encodeURIComponent(query)}`), {
      method: "POST",
      headers: { "X-CSRF-Token": document.head.querySelector('meta[name="csrf_token"]').content },
    });

    if (!response.ok) {
      throw response;
    }

    return response.text();
  }

  /**
   * Clears the loading state only for the current request.
   *
   * @param {number} requestId - The sequence number assigned when the request starts.
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  #finishRequest(requestId) {
    if (requestId !== this.requestId) {
      return false;
    }

    this.hidePlaceholder();
    this.resultTarget.classList.remove(this.hiddenClass);

    return true;
  }

  /**
   * Animates the refreshed list when reduced motion is disabled.
   */
  revealResults() {
    if (matchMedia("(prefers-reduced-motion: reduce)").matches) {
      return;
    }

    this.resultTarget.animate(
      [
        { opacity: 0.92 },
        { opacity: 1 },
      ],
      {
        duration: 120,
        easing: "ease-out",
      },
    );
  }

  /**
   * Shows the loading placeholder when one is configured.
   */
  showPlaceholder() {
    if (!this.hasPlaceholderTarget) {
      return;
    }

    this.placeholderTarget.classList.remove(this.hiddenClass);
  }

  /**
   * Hides the loading placeholder when one is configured.
   */
  hidePlaceholder() {
    if (!this.hasPlaceholderTarget) {
      return;
    }

    this.placeholderTarget.classList.add(this.hiddenClass);
  }

  /**
   * Routes keyboard selection and activation within the search results.
   *
   * @param {Event} event - The browser event dispatched for the controller action.
   */
  keydown(event) {
    if (this.items.length === 0) {
      return;
    }

    switch (event.key) {
      case "ArrowDown": {
        event.preventDefault();
        this.move(1);
        break;
      }

      case "ArrowUp": {
        event.preventDefault();
        this.move(-1);
        break;
      }

      case "Enter": {
        this.open();
        break;
      }
    }
  }

  /**
   * Moves the active result by the requested number of positions.
   *
   * @param {number} step - The signed number of search results to move.
   */
  move(step) {
    this.index += step;

    if (this.index < 0) {
      this.index = this.items.length - 1;
    }

    if (this.index >= this.items.length) {
      this.index = 0;
    }

    this.items[this.index].focus();
  }

  /**
   * Activates the currently selected search result.
   */
  open() {
    const link = this.items[this.index]?.querySelector("a");
    link?.click();
  }

  /**
   * Finds the selectable items in the rendered search results.
   *
   * @returns {HTMLElement[]} - The selectable items in the rendered search results.
   */
  get items() {
    return [
      ...this.resultTarget.querySelectorAll("[data-search-item]"),
    ];
  }
}
