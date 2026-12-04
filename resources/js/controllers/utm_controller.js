import ApplicationController from "./application_controller";

const PARAMETERS = ["source", "medium", "campaign", "term", "content"];

export default class extends ApplicationController {
    static targets = ["url", ...PARAMETERS];

    connect() {
        if (!this.urlTarget.value) {
            return;
        }

        const { searchParams } = new URL(this.urlTarget.value);

        for (const name of PARAMETERS) {
            this[name + "Target"].value = searchParams.get("utm_" + name) ?? "";
        }
    }

    generate() {
        const url = new URL(this.urlTarget.value);
        url.username = "";
        url.password = "";
        url.search = "";
        url.hash = "";

        for (const name of PARAMETERS) {
            const slug = this.slugify(this[name + "Target"].value);

            if (slug) {
                url.searchParams.set("utm_" + name, slug);
            }
        }

        this.urlTarget.value = url.href;
    }

    slugify(text) {
        return text
            .toLowerCase()
            .trim()
            .replace(/\s+/g, "-")
            .replace(/&/g, "-and-")
            .replace(/[^\w-]+/g, "")
            .replace(/--+/g, "-");
    }
}
