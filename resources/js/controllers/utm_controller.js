import ApplicationController from "./application_controller";

export default class extends ApplicationController {
    /**
     *
     * @type {string[]}
     */
    static targets = ["url", "source", "medium", "campaign", "term", "content"];

    /**
     *
     */
    connect() {
        if (!this.urlTarget.value) {
            return;
        }

        const url = new URL(this.urlTarget.value);

        this.sourceTarget.value = this.loadParam(url, "source");
        this.mediumTarget.value = this.loadParam(url, "medium");
        this.campaignTarget.value = this.loadParam(url, "campaign");
        this.termTarget.value = this.loadParam(url, "term");
        this.contentTarget.value = this.loadParam(url, "content");
    }

    /**
     *
     */
    generate() {
        const url = new URL(this.urlTarget.value);
        this.urlTarget.value = url.protocol + "//" + url.host + url.pathname;

        this.addParams("source", this.sourceTarget.value);
        this.addParams("medium", this.mediumTarget.value);
        this.addParams("campaign", this.campaignTarget.value);
        this.addParams("term", this.termTarget.value);
        this.addParams("content", this.contentTarget.value);
    }

    /**
     *
     * @param text
     * @returns {string}
     */
    slugify(text) {
        return text
            .toString()
            .toLowerCase()
            .trim()
            .replace(/\s+/g, "-") // Replace spaces with -
            .replace(/&/g, "-and-") // Replace & with 'and'
            .replace(/[^\w-]+/g, "") // Remove all non-word chars
            .replace(/--+/g, "-"); // Replace multiple - with single -
    }

    /**
     * @param {string} name
     * @param {string} value
     */
    addParams(name, value) {
        const slug = this.slugify(value);

        if (!slug) {
            return;
        }

        const url = new URL(this.urlTarget.value);
        url.searchParams.set("utm_" + name, slug);
        this.urlTarget.value = url.href;
    }

    /**
     *
     * @param url
     * @param param
     * @returns {string | null}
     */
    loadParam(url, param) {
        return url.searchParams.get("utm_" + param);
    }
}
