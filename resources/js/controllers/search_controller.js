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

  connect() {
    this.index = -1;
    this.requestId = 0;
  }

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

  #finishRequest(requestId) {
    if (requestId !== this.requestId) {
      return false;
    }

    this.hidePlaceholder();
    this.resultTarget.classList.remove(this.hiddenClass);

    return true;
  }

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

  showPlaceholder() {
    if (!this.hasPlaceholderTarget) {
      return;
    }

    this.placeholderTarget.classList.remove(this.hiddenClass);
  }

  hidePlaceholder() {
    if (!this.hasPlaceholderTarget) {
      return;
    }

    this.placeholderTarget.classList.add(this.hiddenClass);
  }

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

  open() {
    const link = this.items[this.index]?.querySelector("a");
    link?.click();
  }

  get items() {
    return [
      ...this.resultTarget.querySelectorAll("[data-search-item]"),
    ];
  }
}
