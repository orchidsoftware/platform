import * as Turbo from "@hotwired/turbo";
import { Application } from "@hotwired/stimulus";
import ApplicationController from "./controllers/application_controller";
import Orchid from "./orchid";
import { anchorPopover } from "./helpers/overlay";
import { registerControllers } from "stimulus-vite-helpers";

window.Turbo = Turbo;
window.application = Application.start();
window.Controller = ApplicationController;
window.Orchid = Orchid;

const controllers = import.meta.glob("./**/*_controller.js", { eager: true });
registerControllers(application, controllers);

window.addEventListener("turbo:before-fetch-request", event => {
    const state = document.getElementById("screen-state");
    const body = event.detail.fetchOptions.body;
    if (state?.value && body instanceof FormData)
        body.append("_state", state.value);
});

function openDropdown(trigger) {
    const menu = trigger.nextElementSibling;
    if (!menu?.matches(".dropdown-menu")) return;

    if (!menu.hasAttribute("popover")) {
        menu.setAttribute("popover", "auto");
        menu.addEventListener("toggle", event => {
            trigger.ariaExpanded = String(event.newState === "open");
        });
    }

    if (menu.matches(":popover-open")) {
        menu.hidePopover();
        return;
    }

    // Measure the menu without the previous placement affecting its intrinsic width.
    menu.classList.remove("orchid-anchored-popover");
    menu.showPopover({ source: trigger });
    trigger.ariaExpanded = "true";
    positionDropdown(menu, trigger);
    trigger.dispatchEvent(new Event("show.bs.dropdown", { bubbles: true }));
}

function positionDropdown(menu, trigger) {
    const anchor = trigger.getBoundingClientRect();
    const { width, height } = menu.getBoundingClientRect();
    const alignedRight =
        menu.classList.contains("dropdown-menu-end") !==
        (document.dir === "rtl");
    const gap = 2;
    const above =
        (trigger.closest(".dropup") ||
            anchor.bottom + height + gap > innerHeight) &&
        anchor.top >= height + gap;
    const origin = trigger
        .closest(".btn-group:not(.dropup)")
        ?.getBoundingClientRect();
    const snap = (value, start = 0) =>
        start +
        Math.round((value - start) * devicePixelRatio) / devicePixelRatio;
    const left = alignedRight
        ? snap(anchor.right, origin?.left) - width
        : snap(anchor.left, origin?.left);
    const top = above
        ? snap(anchor.top - gap, origin?.top) - height
        : snap(anchor.bottom + gap, origin?.top);

    anchorPopover(
        menu,
        anchor,
        Math.max(4, Math.min(left, innerWidth - width - 4)),
        Math.max(4, top)
    );
}

const collapseTriggers = '[data-bs-toggle="collapse"]';

function targetFor(trigger) {
    const selector = trigger.dataset.bsTarget || trigger.hash;
    return selector ? document.querySelector(selector) : null;
}

function setDisclosure(panel, open) {
    panel.classList.toggle("show", open);
    for (const trigger of document.querySelectorAll(collapseTriggers)) {
        if (targetFor(trigger) === panel) {
            trigger.ariaExpanded = String(open);
            trigger.classList.toggle("collapsed", !open);
        }
    }
}

function toggleDisclosure(trigger) {
    const panel = targetFor(trigger);
    if (!panel) return;

    const open = !panel.classList.contains("show");
    const selector = panel.dataset.bsParent;
    if (open && selector) {
        for (const sibling of document.querySelectorAll(
            `${selector} .collapse.show[data-bs-parent="${selector}"]`
        )) {
            setDisclosure(sibling, false);
        }
    }
    setDisclosure(panel, open);
}

document.addEventListener(
    "click",
    event => {
        const trigger = event.target.closest(
            "[data-bs-toggle], [data-bs-dismiss]"
        );
        if (!trigger) return;

        if (trigger.dataset.bsToggle === "dropdown") {
            event.preventDefault();
            openDropdown(trigger);
        } else if (trigger.dataset.bsToggle === "modal") {
            event.preventDefault();
            const dialog = targetFor(trigger);
            if (!(dialog instanceof HTMLDialogElement) || dialog.open) return;

            // Let the dialog restore focus to the control that opened it.
            trigger.focus({ preventScroll: true });
            const controller = application.getControllerForElementAndIdentifier(
                dialog,
                "modal"
            );
            if (controller) controller.showModal();
            else dialog.showModal();
        } else if (trigger.dataset.bsToggle === "collapse") {
            event.preventDefault();
            toggleDisclosure(trigger);
        } else if (trigger.dataset.bsDismiss === "modal") {
            trigger.closest("dialog")?.close();
        } else if (trigger.dataset.bsDismiss === "toast") {
            trigger.closest(".toast")?.remove();
        } else if (trigger.dataset.bsDismiss === "alert") {
            trigger.closest(".alert")?.remove();
        }
    },
    { capture: true }
);

// Handle Escape before a control inside the menu can consume it.
document.addEventListener(
    "keydown",
    event => {
        const { key, target } = event;
        if (
            event.defaultPrevented ||
            !["Escape", "ArrowUp", "ArrowDown"].includes(key)
        )
            return;

        const menu = target.closest(".dropdown-menu:popover-open");
        const toggle = '[data-bs-toggle="dropdown"]';
        const trigger = target.closest(toggle) ?? menu?.previousElementSibling;
        const dropdown = trigger?.nextElementSibling;
        if (!trigger?.matches(toggle) || !dropdown?.matches(".dropdown-menu"))
            return;

        if (key === "Escape") {
            if (!dropdown.matches(":popover-open")) return;

            event.preventDefault();
            event.stopPropagation();
            dropdown.hidePopover();
            trigger.focus();
            return;
        }
        if (target.matches("input, textarea")) return;

        event.preventDefault();
        if (!dropdown.matches(":popover-open")) openDropdown(trigger);

        const items = Array.from(
            dropdown.querySelectorAll(
                ".dropdown-item:is(a, button):not(.disabled, :disabled)"
            )
        ).filter(item => item.getClientRects().length);
        if (!items.length) return;

        const index = items.indexOf(target);
        if (key === "ArrowDown")
            items[Math.min(index + 1, items.length - 1)].focus();
        else
            items[
                index < 0 ? items.length - 1 : Math.max(0, index - 1)
            ].focus();
    },
    { capture: true }
);

// A click on a dialog's backdrop is retargeted to the dialog itself.
let pressTarget;
document.addEventListener("pointerdown", event => {
    pressTarget = event.target;
});
document.addEventListener("click", event => {
    const target = event.target;
    const menu = target.closest(".dropdown-menu:popover-open");
    const action = target.closest("a[href], button");
    if (
        menu?.contains(action) &&
        !action.matches("[data-bs-toggle]") &&
        menu.previousElementSibling?.dataset.bsAutoClose !== "outside"
    ) {
        menu.hidePopover();
    }

    if (
        target instanceof HTMLDialogElement &&
        target === pressTarget &&
        target.dataset.bsBackdrop !== "static"
    ) {
        target.close();
    }
});

window.addEventListener("resize", () => {
    document
        .querySelectorAll(".dropdown-menu:popover-open")
        .forEach(menu => menu.hidePopover());
});
document.addEventListener("turbo:before-cache", () => {
    document
        .querySelectorAll(":popover-open")
        .forEach(menu => menu.hidePopover());
    document.querySelectorAll("dialog[open]").forEach(dialog => dialog.close());
});
