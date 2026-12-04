import { Application } from "@hotwired/stimulus";
import * as Turbo from "@hotwired/turbo";
import * as Bootstrap from "bootstrap";
import { registerControllers } from "stimulus-vite-helpers";

import AppController from "./controller";
import Orchid from "./orchid";

Object.assign(globalThis, { Turbo, Bootstrap });
Object.assign(globalThis, { application: Application.start(), Controller: AppController, Orchid });

const controllers = import.meta.glob("./**/*_controller.js", { eager: true });
application.register("application", AppController);
registerControllers(application, controllers);

addEventListener("turbo:before-fetch-request", (event) => {
  const state = document.querySelector("#screen-state")?.value;

  if (state && state.length > 0) {
    event.detail?.fetchOptions?.body?.append("_state", state);
  }
});
