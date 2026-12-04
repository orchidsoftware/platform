import AppController from "./application_controller";

const UNREAD_DOT_THRESHOLD = 10;
const MILLISECONDS_PER_SECOND = 1000;

export default class NotificationController extends AppController {
  static targets = [
    "badge",
  ];

  static values = {
    count: { type: Number, default: 0 },
    url: { type: String },
    method: { type: String, default: "get" },
    interval: { type: Number, default: 60 },
    cursor: { type: String, default: "" },
  };

  #pollingTimer = null;
  #intersectionObserver = null;

  connect() {
    this.cursorValue ? this.#initSentinel() : this.#initBadge();
  }

  disconnect() {
    clearInterval(this.#pollingTimer);
    this.#intersectionObserver?.disconnect();
  }

  fetch() {
    this.loadStream(this.prefix("/notifications"));
  }

  // --- Badge (bell icon) mode ---

  render(count) {
    const total = parseInt(count) || 0;

    const countLabel = total > 0 ? total : "";

    const content =
      total >= UNREAD_DOT_THRESHOLD
        ? this.element.querySelector("#notification-circle").innerHTML.trim()
        : countLabel;

    this.countValue = total;
    this.badgeTarget.classList.remove("d-none");
    this.badgeTarget.innerHTML = content;
  }

  #initBadge() {
    this.render(this.countValue);
    this.#pollingTimer = setInterval(
      () => this.#pollUnreadCount(),
      this.intervalValue * MILLISECONDS_PER_SECOND,
    );
  }

  async #pollUnreadCount() {
    try {
      const { data } = await axios({ method: this.methodValue, url: this.urlValue });
      document.dispatchEvent(
        new CustomEvent("orchid:notification", {
          detail: { count: data.total, previousCount: this.countValue },
        }),
      );
      this.render(data.total);
    } catch (error) {
      console.error("Failed to fetch notifications:", error);
    }
  }

  // --- Sentinel (infinite scroll) mode ---

  #initSentinel() {
    const root = this.element.closest(".modal-body") ?? null;

    this.#intersectionObserver = new IntersectionObserver(
      ([
        entry,
      ]) => this.#onIntersect(entry),
      { root, threshold: 0.1 },
    );

    this.#intersectionObserver.observe(this.element);
  }

  #onIntersect(entry) {
    if (!entry.isIntersecting) {
      return;
    }

    this.#intersectionObserver.disconnect();
    this.loadStream(this.urlValue, { cursor: this.cursorValue });
  }
}
