import { Application } from "@hotwired/stimulus";
import * as Turbo from "@hotwired/turbo";
import * as Bootstrap from "bootstrap";
import { registerControllers } from "stimulus-vite-helpers";

import AppController from "./controllers/application_controller";
import Orchid from "./orchid";

globalThis.Turbo = Turbo;
globalThis.Bootstrap = Bootstrap;
globalThis.application = Application.start();
globalThis.Controller = AppController;
globalThis.Orchid = Orchid;

const controllers = import.meta.glob("./**/*_controller.js", { eager: true });
registerControllers(application, controllers);

addEventListener("turbo:before-fetch-request", (event) => {
  const state = document.querySelector("#screen-state")?.value;

  if (state && state.length > 0) {
    event.detail?.fetchOptions?.body?.append("_state", state);
  }
});
