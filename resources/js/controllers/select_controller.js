import TomSelect from "tom-select";

import AppController from "./application_controller";

export default class SelectController extends AppController {
  static targets = [
    "select",
  ];

  static values = {
    placeholder: { type: String, default: "" },
    allowEmpty: { type: Boolean, default: false },
    messageNotfound: { type: String, default: "No results found" },
    allowCreate: { type: Boolean, default: false },
    messageAdd: { type: String, default: "Add" },
    route: { type: String, default: "" },
    choices: { type: String, default: "" },
    chunk: { type: Number, default: 10 },
  };

  /**
   * Create the TomSelect instance for the wrapped select element.
   */
  connect() {
    this.request = null;
    this.requestId = 0;
    this.select = this.hasSelectTarget ? this.selectTarget : this.element.querySelector("select");

    this.choices = new TomSelect(this.select, this.options);
    this.choices.on("item_add", () => {
      this.choices.setTextboxValue("");
      this.choices.refreshOptions(false);
    });
  }

  /**
   * Whether options should be loaded from the encrypted choices endpoint.
   *
   * @returns {boolean} - Whether the current state satisfies the check.
   */
  get isLazy() {
    return Boolean(this.routeValue && this.choicesValue);
  }

  /**
   * TomSelect configuration shared by eager and lazy select fields.
   *
   * @returns {object} - The settings passed to the widget during construction.
   */
  get options() {
    const options = {
      create: this.allowCreateValue,
      allowEmptyOption: true,
      placeholder: this.placeholder,
      preload: this.isLazy ? "focus" : true,
      plugins: this.plugins,
      maxItems: this.maxItems,
      render: this.renderers,
      onDelete: () => this.allowEmptyValue,
    };

    if (!this.isLazy) {
      return options;
    }

    return {
      ...options,
      maxOptions: this.chunkValue,
      valueField: "value",
      labelField: "label",
      searchField: [],
      sortField: [
        { field: "$order" },
        { field: "$score" },
      ],
      load: (query, callback) => this.loadChoices(query, callback),
    };
  }

  /**
   * Plugins enabled for the current select mode.
   *
   * @returns {string[]} - Plugins enabled for the current select mode.
   */
  get plugins() {
    return this.select.hasAttribute("multiple")
      ? [
          "change_listener",
          "remove_button",
          "clear_button",
        ]
      : [
          "change_listener",
        ];
  }

  /**
   * Placeholder text resolved from Stimulus values and native attributes.
   *
   * @returns {string} - Placeholder text resolved from Stimulus values and native attributes.
   */
  get placeholder() {
    if (this.select.getAttribute("placeholder") === "false") {
      return "";
    }

    return this.placeholderValue || this.select.getAttribute("placeholder") || "";
  }

  /**
   * Maximum number of items allowed by TomSelect.
   *
   * @returns {string | number | null} - Maximum number of items allowed by TomSelect.
   */
  get maxItems() {
    const configured =
      this.select.getAttribute("maximumSelectionLength") || this.select.dataset.maximumSelectionLength;

    return configured || (this.select.hasAttribute("multiple") ? null : 1);
  }

  /**
   * HTML render callbacks consumed by TomSelect.
   *
   * @returns {object} - HTML render callbacks consumed by TomSelect.
   */
  get renderers() {
    return {
      item: (data, escape) => this.renderOption(data, escape),
      option: (data, escape) => this.renderOption(data, escape),
      option_create: (data, escape) => this.renderCreateOption(data, escape),
      no_results: (data, escape) => this.renderNoResults(escape),
    };
  }

  /**
   * Render a selected item or dropdown option.
   *
   * @param {object} data - The data returned by the endpoint or editor integration.
   * @param {(text: string) => string} escape - The HTML escaping helper supplied by Tom Select.
   * @returns {string} - Render a selected item or dropdown option.
   */
  renderOption(data, escape) {
    return `
            <div>
                ${escape(this.optionLabel(data))}
            </div>
        `.trim();
  }

  /**
   * Render the create-option row when custom values are allowed.
   *
   * @param {object} data - The data returned by the endpoint or editor integration.
   * @param {(text: string) => string} escape - The HTML escaping helper supplied by Tom Select.
   * @returns {string} - Render the create-option row when custom values are allowed.
   */
  renderCreateOption(data, escape) {
    return `
            <div class="create">
                ${escape(this.messageAddValue)}
                <strong>${escape(data.input)}</strong>&hellip;
            </div>
        `.trim();
  }

  /**
   * Render the empty-search result row.
   *
   * @param {(text: string) => string} escape - The HTML escaping helper supplied by Tom Select.
   * @returns {string} - Render the empty-search result row.
   */
  renderNoResults(escape) {
    return `
            <div class="no-results">
                ${escape(this.messageNotfoundValue)}
            </div>
        `.trim();
  }

  /**
   * Resolve an option label from lazy endpoint and native option shapes.
   *
   * @param {object} data - The data returned by the endpoint or editor integration.
   * @returns {string} - Resolve an option label from lazy endpoint and native option shapes.
   */
  optionLabel(data) {
    const label = data.label ?? data.text;

    return label ?? data.value ?? "";
  }

  /**
   * Load lazy choices and ignore stale responses from older searches.
   *
   * @param {string} search - The current Tom Select search input.
   * @param {(options: object[]) => void} callback - The callback Tom Select uses to receive the remote options.
   */
  async loadChoices(search, callback) {
    if (!this.choicesValue) {
      callback([]);

      return;
    }

    this.request?.abort();
    this.request = new AbortController();
    const requestId = ++this.requestId;

    try {
      const { data } = await axios.post(
        this.routeValue,
        { search, choices: this.choicesValue, chunk: this.chunkValue },
        { signal: this.request.signal },
      );

      if (requestId === this.requestId) {
        this.choices.clearOptions();
        callback(Array.isArray(data) ? data : []);
      }
    } catch (error) {
      if (!axios.isCancel?.(error) && error.name !== "CanceledError") {
        callback([]);
      }
    }
  }

  /**
   * Tear down TomSelect and cancel an active lazy choices request.
   */
  disconnect() {
    this.request?.abort();
    this.choices?.destroy();
  }
}
