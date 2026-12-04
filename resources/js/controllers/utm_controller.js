import AppController from "./application_controller";

export default class UtmController extends AppController {
  /**
   *
   * @type {string[]}
   */
  static targets = [
    "url",
    "source",
    "medium",
    "campaign",
    "term",
    "content",
  ];

  /**
   * Populates the UTM fields from the URL currently in the input.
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
   * Builds a campaign URL from the form's current UTM fields.
   */
  generate() {
    const url = new URL(this.urlTarget.value);
    this.urlTarget.value = `${url.protocol}//${url.host}${url.pathname}`;

    this.addParams("source", this.sourceTarget.value);
    this.addParams("medium", this.mediumTarget.value);
    this.addParams("campaign", this.campaignTarget.value);
    this.addParams("term", this.termTarget.value);
    this.addParams("content", this.contentTarget.value);
  }

  /**
   * Converts a campaign field to its normalized query value.
   *
   * @param {string} text - The plain text supplied by the editor or form field.
   * @returns {string} - A campaign field to its normalized query value.
   */
  slugify(text) {
    return text
      .toLowerCase()
      .trim()
      .replaceAll(/\s+/g, "-") // Replace spaces with -
      .replaceAll("&", "-and-") // Replace & with 'and'
      .replaceAll(/[^\w-]+/g, "") // Remove all non-word chars
      .replaceAll(/-{2,}/g, "-"); // Replace multiple - with single -
  }

  /**
   * Adds or replaces one UTM parameter when its normalized value is populated.
   *
   * @param {string} name - The field name or identifier used by the current operation.
   * @param {string} value - The value supplied by the current field or editing action.
   */
  addParams(name, value) {
    const slug = this.slugify(value);

    if (!slug) {
      return;
    }

    const url = new URL(this.urlTarget.value);
    url.searchParams.set(`utm_${name}`, slug);
    this.urlTarget.value = url.href;
  }

  /**
   * Looks up a campaign field in the current URL query string.
   *
   * @param {URL} url - The parsed campaign URL.
   * @param {string} parameter - The campaign field name without the UTM prefix.
   * @returns {string | null} - Looks up a campaign field in the current URL query string.
   */
  loadParam(url, parameter) {
    return url.searchParams.get(`utm_${parameter}`);
  }
}
