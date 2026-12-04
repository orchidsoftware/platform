import { BarChart, LineChart, MixedChart, PercentageChart, PieChart } from "@orchidsoftware/charts";

import AppController from "./application_controller";

export default class ChartController extends AppController {
  static targets = [
    "canvas",
  ];
  static values = {
    type: { type: String, default: "line" },
    height: { type: Number, default: 250 },
    labels: Array,
    datasets: Array,
    markers: Array,
    regions: Array,
    width: Number,
    colors: Array,
    legend: Boolean,
    tooltip: Boolean,
    axes: Boolean,
    grid: Boolean,
    valueLabels: Boolean,
    frameless: { type: Boolean, default: false },
    smooth: { type: Boolean, default: true },
    dots: Boolean,
    dotSize: { type: Number, default: 3 },
    line: { type: Boolean, default: true },
    area: { type: Boolean, default: false },
    gradient: { type: Boolean, default: false },
    gradientFromOpacity: { type: Number, default: 0.42 },
    gradientToOpacity: { type: Number, default: 0 },
    strokeWidth: { type: Number, default: 2 },
    stacked: { type: Boolean, default: false },
    horizontal: { type: Boolean, default: false },
    radius: { type: Number, default: 3 },
    maxSlices: { type: Number, default: 20 },
    startAngle: { type: Number, default: 0 },
    padAngle: { type: Number, default: 1.5 },
  };

  /**
   * Stores the chart mount element and renders the configured series.
   *
   * @param {HTMLElement} canvas - The mount element declared as the chart canvas target.
   */
  canvasTargetConnected(canvas) {
    this.canvas = canvas;
    this.render();
  }

  /**
   * Destroys the rendered chart when its active mount disappears.
   *
   * @param {HTMLElement} canvas - The mount element declared as the chart canvas target.
   */
  canvasTargetDisconnected(canvas) {
    if (this.canvas !== canvas) {
      return;
    }

    this.chart?.destroy();
    this.chart = null;
    this.canvas = null;
  }

  /**
   * Renders again after the category labels change.
   */
  labelsValueChanged() {
    this.render();
  }

  /**
   * Renders again after the series data changes.
   */
  datasetsValueChanged() {
    this.render();
  }

  /**
   * Renders again after reference markers change.
   */
  markersValueChanged() {
    this.render();
  }

  /**
   * Renders again after the shaded regions change.
   */
  regionsValueChanged() {
    this.render();
  }

  /**
   * Builds and renders a replacement chart from the active Stimulus values.
   */
  render() {
    if (!this.canvas || document.readyState !== "complete") {
      return;
    }

    if (!this.hasLabelsValue || !this.hasDatasetsValue) {
      throw new Error("Chart requires labels and datasets values.");
    }

    const builder = this.createBuilder().height(this.heightValue).labels(this.labelsValue);

    this.#applyDisplayOptions(builder);

    for (const dataset of this.datasetsValue) {
      builder.dataset(dataset);
    }

    for (const marker of this.markersValue) {
      builder.marker(marker);
    }

    for (const region of this.regionsValue) {
      builder.region(region);
    }

    this.chart?.destroy();
    this.chart = null;
    this.chart = builder.render();
  }

  /**
   * Applies optional presentation overrides without replacing chart defaults.
   *
   * @param {object} builder - The Charts or CodeMirror builder that receives the configured values.
   */
  #applyDisplayOptions(builder) {
    if (this.hasWidthValue) {
      builder.width(this.widthValue);
    }

    if (this.hasColorsValue) {
      builder.colors(this.colorsValue);
    }

    if (this.hasLegendValue) {
      builder.legend(this.legendValue);
    }

    if (this.hasTooltipValue) {
      builder.tooltip(this.tooltipValue);
    }

    if (this.hasAxesValue) {
      builder.axes(this.axesValue);
    }

    if (this.hasGridValue) {
      builder.grid(this.gridValue);
    }

    if (this.hasValueLabelsValue) {
      builder.valueLabels(this.valueLabelsValue);
    }

    if (this.hasDotsValue) {
      builder.dots(this.dotsValue);
    }
  }

  /**
   * Resolves the optional area gradient from its configured opacities.
   *
   * @returns {{ fromOpacity: number, toOpacity: number } | false} - The optional area gradient from its configured opacities.
   */
  get gradient() {
    return this.gradientValue
      ? {
          fromOpacity: this.gradientFromOpacityValue,
          toOpacity: this.gradientToOpacityValue,
        }
      : false;
  }

  /**
   * Selects the Charts builder for the requested visualization.
   *
   * @returns {object} - The Charts builder for the requested visualization.
   */
  createBuilder() {
    switch (this.typeValue) {
      case "bar": {
        return BarChart.make(this.canvas)
          .frameless(this.framelessValue)
          .stacked(this.stackedValue)
          .horizontal(this.horizontalValue)
          .radius(this.radiusValue);
      }

      case "line": {
        return this.#createLineChart();
      }

      case "mixed": {
        return MixedChart.make(this.canvas).frameless(this.framelessValue).gradient(this.gradient);
      }

      case "percentage": {
        return PercentageChart.make(this.canvas).maxSlices(this.maxSlicesValue);
      }

      case "pie": {
        return PieChart.make(this.canvas)
          .maxSlices(this.maxSlicesValue)
          .startAngle(this.startAngleValue)
          .padAngle(this.padAngleValue);
      }

      default: {
        throw new Error(`Unsupported chart type: ${this.typeValue}`);
      }
    }
  }

  /**
   * Downloads the currently rendered chart.
   */
  export() {
    this.chart?.download();
  }

  /**
   * Applies line- and area-specific settings to the chart builder.
   *
   * @returns {object} - Applies line- and area-specific settings to the chart builder.
   */
  #createLineChart() {
    return LineChart.make(this.canvas)
      .frameless(this.framelessValue)
      .smooth(this.smoothValue)
      .line(this.lineValue)
      .area(this.areaValue)
      .dotSize(this.dotSizeValue)
      .strokeWidth(this.strokeWidthValue)
      .gradient(this.gradient);
  }
}
