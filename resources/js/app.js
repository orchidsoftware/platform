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
    menu.classList.remove(
        "orchid-anchored-popover",
        "dropdown-menu-scrollable"
    );
    menu.showPopover({ source: trigger });
    trigger.ariaExpanded = "true";
    positionDropdown(menu, trigger);
    watchTableDropdown(menu, trigger);
    trigger.dispatchEvent(new Event("show.bs.dropdown", { bubbles: true }));
}

function watchTableDropdown(menu, trigger) {
    const scroller = trigger.closest(".table-responsive");
    if (!scroller) return;

    const scroll = new AbortController();
    const origin = trigger.getBoundingClientRect();
    const { left, top } = menu.getBoundingClientRect();

    // WebKit can leave the anchor behind during horizontal table scrolling.
    scroller.addEventListener(
        "scroll",
        () => {
            const anchor = trigger.getBoundingClientRect();
            anchorPopover(
                menu,
                anchor,
                left + anchor.left - origin.left,
                top + anchor.top - origin.top
            );
        },
        { passive: true, signal: scroll.signal }
    );

    // An anchor touching the clip edge can intersect with zero visible area.
    const observer = new IntersectionObserver(
        entries => {
            const { width, height } = entries.at(-1).intersectionRect;
            if (width > 0 && height > 0) return;

            observer.disconnect();
            if (!menu.matches(":popover-open")) return;

            const { activeElement } = document;
            const hadFocus =
                activeElement === trigger || menu.contains(activeElement);

            menu.hidePopover();
            if (hadFocus && scroller.tabIndex === 0) {
                scroller.focus({ preventScroll: true });
            }
        },
        { root: scroller, threshold: Number.EPSILON }
    );

    menu.addEventListener(
        "beforetoggle",
        () => {
            scroll.abort();
            observer.disconnect();
        },
        { once: true }
    );
    observer.observe(trigger);
}

function positionDropdown(menu, trigger) {
    const anchor = trigger.getBoundingClientRect();
    let { width, height } = menu.getBoundingClientRect();
    const rtl = getComputedStyle(menu).direction === "rtl";
    const alignedRight = menu.classList.contains("dropdown-menu-end") !== rtl;
    const gap = 2;
    const viewportInset = 4;
    const roomAbove = anchor.top - gap;
    const roomBelow = innerHeight - anchor.bottom - gap;
    const scrollable = height > Math.max(roomAbove, roomBelow) - viewportInset;
    const above = scrollable
        ? roomAbove > roomBelow
        : (trigger.closest(".dropup") || height > roomBelow) &&
          height <= roomAbove;

    if (scrollable) {
        const available = Math.max(
            0,
            (above ? roomAbove : roomBelow) - viewportInset
        );
        menu.style.setProperty(
            "--dropdown-available-block-size",
            `${available}px`
        );
        menu.classList.add("dropdown-menu-scrollable");
        ({ width, height } = menu.getBoundingClientRect());
        menu.scrollTop = 0;
    }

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

    menu.dataset.placement = above ? "top" : "bottom";
    anchorPopover(
        menu,
        anchor,
        Math.max(
            viewportInset,
            Math.min(left, innerWidth - width - viewportInset)
        ),
        Math.max(viewportInset, top)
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
        } else if (trigger.dataset.bsToggle === "collapse") {
            event.preventDefault();
            toggleDisclosure(trigger);
        } else if (trigger.dataset.bsDismiss === "toast") {
            trigger.closest(".toast")?.remove();
        } else if (trigger.dataset.bsDismiss === "alert") {
            trigger.closest(".alert")?.remove();
        }
    },
    { capture: true }
);

const hasDialogCommands = "commandForElement" in HTMLButtonElement.prototype;

document.addEventListener("click", event => {
    if (event.defaultPrevented) return;

    const button = event.target.closest(
        'button[commandfor]:is([command="show-modal"], [command="close"])'
    );
    if (!button) return;

    const dialog = document.getElementById(button.getAttribute("commandfor"));
    if (!(dialog instanceof HTMLDialogElement)) return;

    if (button.getAttribute("command") === "show-modal") {
        // Pointer activation does not focus buttons in every browser.
        button.focus({ preventScroll: true });
        if (!hasDialogCommands && !dialog.open) dialog.showModal();
    } else if (!hasDialogCommands) {
        dialog.close();
    }
});

const dropdownToggle = '[data-bs-toggle="dropdown"]';
const openDropdownMenu = ".dropdown-menu:popover-open";

function dropdownActions(menu) {
    const selector = menu.hasAttribute("data-dropdown-actions")
        ? "a[href], button"
        : ":scope > :is(a[href], button), .dropdown-item:is(a[href], button)";
    return Array.from(menu.querySelectorAll(selector)).filter(
        item =>
            item.closest(".dropdown-menu") === menu &&
            item.tabIndex >= 0 &&
            !item.matches(':disabled, .disabled, [aria-disabled="true"]') &&
            !item.closest("[inert]") &&
            item.getClientRects().length &&
            getComputedStyle(item).visibility === "visible"
    );
}

document.addEventListener(
    "keydown",
    event => {
        const { key, target } = event;
        if (
            !(target instanceof Element) ||
            event.defaultPrevented ||
            event.altKey ||
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            !["Escape", "ArrowUp", "ArrowDown", "Home", "End"].includes(key)
        )
            return;

        const containingMenu = target.closest(openDropdownMenu);
        const trigger = target.closest(dropdownToggle);
        const adjacent = trigger?.nextElementSibling;
        const triggeredMenu = adjacent?.matches(".dropdown-menu")
            ? adjacent
            : null;

        if (key === "Escape") {
            const menu = triggeredMenu?.matches(openDropdownMenu)
                ? triggeredMenu
                : containingMenu;
            if (!menu) return;

            event.preventDefault();
            event.stopPropagation();
            menu.hidePopover();
            menu.previousElementSibling?.focus();
            return;
        }

        if (
            target.matches("input, textarea, select") ||
            target.isContentEditable ||
            target.closest(
                '[role="combobox"], [role="listbox"], .flatpickr-calendar'
            )
        )
            return;

        const boundary = key === "Home" || key === "End";
        const menu = boundary
            ? containingMenu
            : (triggeredMenu ?? containingMenu);
        if (!menu) return;

        if (!menu.matches(openDropdownMenu)) openDropdown(trigger);

        const items = dropdownActions(menu);
        if (!items.length) return;

        event.preventDefault();
        if (key === "Home") {
            items[0].focus();
        } else if (key === "End") {
            items.at(-1).focus();
        } else {
            const index = items.indexOf(target);
            if (key === "ArrowDown") {
                items[Math.min(index + 1, items.length - 1)].focus();
            } else {
                items[
                    index < 0 ? items.length - 1 : Math.max(0, index - 1)
                ].focus();
            }
        }
    },
    { capture: true }
);

document.addEventListener(
    "beforetoggle",
    event => {
        const dialog = event.target;
        if (
            !(dialog instanceof HTMLDialogElement) ||
            event.newState !== "open" ||
            document.querySelector("dialog:modal")
        )
            return;

        const root = document.documentElement;
        root.classList.remove("modal-scrollbar-space");
        if (root.clientWidth === innerWidth) return;

        const before = root.getBoundingClientRect();
        queueMicrotask(() => {
            if (!dialog.matches(":modal")) return;

            const after = root.getBoundingClientRect();
            const left = Math.max(0, before.left - after.left);
            const right = Math.max(0, after.right - before.right);
            root.style.setProperty("--modal-scrollbar-left", `${left}px`);
            root.style.setProperty("--modal-scrollbar-right", `${right}px`);
            root.classList.toggle(
                "modal-scrollbar-space",
                left > 0 || right > 0
            );
        });
    },
    { capture: true }
);

// The full-viewport dialog leaves the backdrop clickable outside its panel.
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
        target === pressTarget &&
        target.matches('dialog.modal:modal[closedby="any"]')
    ) {
        if (target.requestClose) target.requestClose();
        else target.close();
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
