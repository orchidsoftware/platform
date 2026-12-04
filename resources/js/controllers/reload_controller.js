import AppController from "./application_controller";

const DEFAULT_RELOAD_INTERVAL = 1000;

export default class ReloadController extends AppController {
  /**
   * Periodically loads fresh HTML into the associated widget.
   */
  connect() {
    const url = this.data.get("url");
    const method = this.data.get("method") || "get";

    /*
    Time in seconds
    */
    const interval = this.data.get("interval") || DEFAULT_RELOAD_INTERVAL;

    setInterval(async () => {
      const response = await axios({ method, url });
      this.element.innerHTML = response.data;
    }, interval);
  }
}
