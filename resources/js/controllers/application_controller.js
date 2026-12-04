import { Controller } from "@hotwired/stimulus";
import Orchid from "../orchid";
import { Modal } from "bootstrap";

export default class ApplicationController extends Controller {
    /**
     *
     * @param path
     * @returns {*}
     */
    prefix(path) {
        const prefix = document.head.querySelector(
            'meta[name="orchid-prefix"]'
        );

        // Remove double slashes from url
        const pathname = `${prefix.content}${path}`.replace(/\/\/+/g, "/");

        return `${location.protocol}//${location.hostname}${location.port ? `:${location.port}` : ""}${pathname}`;
    }

    /**
     *
     * @param title
     * @param message
     * @param type
     */
    alert(title, message, type = "warning") {
        const toastWrapper = document.querySelector(
            '[data-controller="toast"]'
        );
        const toastController =
            application.getControllerForElementAndIdentifier(
                toastWrapper,
                "toast"
            );
        toastController.alert(title, message, type);
    }

    /**
     *
     * @param message
     * @param type
     */
    toast(message, type = "warning") {
        const toastWrapper = document.querySelector(
            '[data-controller="toast"]'
        );
        const toastController =
            application.getControllerForElementAndIdentifier(
                toastWrapper,
                "toast"
            );
        toastController.toast(message, type);
    }

    /**
     *
     * @param elem
     */
    formToObject(elem) {
        const output = {};

        new FormData(elem).forEach((value, key) => {
            if (!Object.prototype.hasOwnProperty.call(output, key)) {
                output[key] = value;
                return;
            }

            let current = output[key];

            if (!Array.isArray(current)) {
                current = output[key] = [current];
            }

            current.push(value);
        });

        return output;
    }

    /**
     * Loads a Turbo Stream from the given URL with the specified data,
     * and optionally invokes a callback after the main handler.
     *
     * @param {string} url - The endpoint to send the request to.
     * @param {Object} data - The data payload for the request.
     * @param {Function} [callback] - Optional callback to execute after the main handler.
     *
     * @returns {Promise} - A promise that resolves when the stream message is processed.
     */
    loadStream(url, data = {}, callback = null) {
        return window.axios
            .post(url, data, {
                headers: {
                    Accept: "text/vnd.turbo-stream.html",
                },
            })
            .then(response => response.data)
            .then(html => {
                Turbo.renderStreamMessage(html);
                if (typeof callback === "function") {
                    callback(html);
                }
            });
    }

    /**
     * Updates or removes the Turbo cache control meta tag dynamically.
     *
     * @param {boolean|string} value - If `true`, sets "no-cache". If `false`, removes the meta tag.
     *                                 If a string is provided, sets it as the meta content.
     */
    updateTurboCacheControl(value) {
        const metaName = "turbo-cache-control";
        let metaTag = document.querySelector(`meta[name="${metaName}"]`);

        if (value === false) {
            // Remove the meta tag if explicitly disabling cache control
            if (metaTag) {
                metaTag.remove();
            }
            return;
        }

        if (!metaTag) {
            metaTag = document.createElement("meta");
            metaTag.name = metaName;
            document.head.appendChild(metaTag);
        }

        metaTag.content = value === true ? "no-cache" : String(value);
    }

    /**
     * Returns a unique ID for the current browser tab.
     * @returns {string}
     */
    tabId() {
        return Orchid.id();
    }

    /**
     * Get the currently open Bootstrap modal instance.
     *
     * @returns {bootstrap.Modal|null}
     */
    getActiveModal() {
        const modals = document.querySelectorAll(".modal.show");
        const element = modals[modals.length - 1];

        if (!element) {
            return null;
        }

        return Modal.getOrCreateInstance(element);
    }
}
