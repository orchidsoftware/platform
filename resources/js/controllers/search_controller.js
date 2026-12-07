import ApplicationController from "./application_controller";

export default class extends ApplicationController {
    static values = {
        failedMessage: {
            type: String,
            default: "Search is temporarily unavailable.",
        },
    };

    static targets = ["query", "result", "placeholder"];

    static classes = ["hidden"];

    connect() {
        this.requestId = 0;
    }

    query() {
        const query = this.queryTarget.value.trim();

        if (query === "") {
            this.requestId++;
            this.hidePlaceholder();
            this.resultTarget.innerHTML = "";
            this.resultTarget.classList.add(this.hiddenClass);
            return;
        }

        this.fetchResults(query);
    }

    fetchResults(query) {
        const requestId = ++this.requestId;

        if (this.resultTarget.childElementCount === 0) {
            this.showPlaceholder();
            this.resultTarget.classList.add(this.hiddenClass);
        } else {
            this.hidePlaceholder();
        }

        fetch(this.prefix(`/search/${encodeURIComponent(query)}`), {
            method: "POST",
            headers: {
                "X-CSRF-Token": document.head.querySelector(
                    'meta[name="csrf_token"]'
                ).content,
            },
        })
            .then(response => {
                if (!response.ok) {
                    return Promise.reject(response);
                }

                return response.text();
            })
            .then(html => {
                if (requestId !== this.requestId) {
                    return;
                }

                if (query !== this.queryTarget.value.trim()) {
                    this.hidePlaceholder();
                    this.resultTarget.classList.remove(this.hiddenClass);
                    return;
                }

                this.hidePlaceholder();
                this.resultTarget.innerHTML = html;
                this.resultTarget.classList.remove(this.hiddenClass);
                this.revealResults();
            })
            .catch(() => {
                if (requestId !== this.requestId) {
                    return;
                }

                this.hidePlaceholder();
                this.resultTarget.classList.remove(this.hiddenClass);
                alert(this.failedMessageValue);
            });
    }

    revealResults() {
        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
            return;
        }

        this.resultTarget.animate([{ opacity: 0.92 }, { opacity: 1 }], {
            duration: 120,
            easing: "ease-out",
        });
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
        const items = this.items;
        if (!items.length) {
            return;
        }

        const item = event.target.closest("[data-search-item]");
        if (event.key === "Enter" && event.target === item) {
            event.preventDefault();
            item.querySelector("a")?.click();
        }

        if (event.key !== "ArrowDown" && event.key !== "ArrowUp") {
            return;
        }

        event.preventDefault();
        const index = items.indexOf(item);
        const next =
            event.key === "ArrowDown"
                ? (index + 1) % items.length
                : (index <= 0 ? items.length : index) - 1;
        items[next].focus();
    }

    get items() {
        return Array.from(
            this.resultTarget.querySelectorAll("[data-search-item]")
        );
    }
}
