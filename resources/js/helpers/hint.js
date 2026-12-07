let nextId = 0;

export function attachHint(
    trigger,
    { text, placement, type, showDelay = 0, hideDelay = 0 }
) {
    const hint = document.createElement("span");
    hint.id = `orchid-hint-${++nextId}`;
    hint.className = `orchid-hint orchid-hint-${type}`;
    hint.setAttribute("role", "tooltip");
    hint.popover = "manual";
    hint.textContent = text;

    const bridge = document.createElement("span");
    bridge.className = "orchid-hint-bridge";
    bridge.setAttribute("aria-hidden", "true");
    hint.append(bridge);

    const gap = type === "popover" ? 8 : 6;
    hint.style.setProperty("--hint-gap", `${gap}px`);
    trigger.after(hint);

    const baseDescription = trigger.getAttribute("aria-describedby");
    let hoveringTrigger = false;
    let hoveringHint = false;
    let focused = false;
    let dismissed = false;
    let timer;
    let tracking;
    let frame;

    function clearOpenState() {
        hoveringHint = false;
        tracking?.abort();
        tracking = undefined;
        if (frame !== undefined) {
            cancelAnimationFrame(frame);
            frame = undefined;
        }

        if (baseDescription !== null) {
            trigger.setAttribute("aria-describedby", baseDescription);
        } else {
            trigger.removeAttribute("aria-describedby");
        }
    }

    function hide() {
        if (hint.matches(":popover-open")) {
            hint.hidePopover();
        } else {
            clearOpenState();
        }
    }

    function schedulePosition() {
        if (frame !== undefined) return;

        frame = requestAnimationFrame(() => {
            frame = undefined;
            if (!positionHint(hint, trigger, placement, gap)) hide();
        });
    }

    function dismissOnEscape(event) {
        if (event.key !== "Escape") return;

        event.preventDefault();
        event.stopPropagation();
        dismissed = true;
        clearTimeout(timer);
        hide();
    }

    function update(open) {
        clearTimeout(timer);
        timer = setTimeout(
            () => {
                if (!open) {
                    hide();
                    return;
                }
                if (hint.matches(":popover-open")) return;

                hint.showPopover({ source: trigger });
                if (!hint.matches(":popover-open")) return;
                if (!positionHint(hint, trigger, placement, gap)) {
                    hide();
                    return;
                }

                trigger.setAttribute(
                    "aria-describedby",
                    [baseDescription, hint.id].filter(Boolean).join(" ")
                );

                tracking = new AbortController();
                const options = {
                    capture: true,
                    passive: true,
                    signal: tracking.signal,
                };
                window.addEventListener("scroll", schedulePosition, options);
                window.addEventListener("resize", schedulePosition, options);
                window.addEventListener("keydown", dismissOnEscape, {
                    capture: true,
                    signal: tracking.signal,
                });
            },
            open ? showDelay : hideDelay
        );
    }

    function updateFromInteraction() {
        const active = hoveringTrigger || hoveringHint || focused;
        if (!active) dismissed = false;

        update(active && !dismissed);
    }

    const controller = new AbortController();
    const options = { signal: controller.signal };
    trigger.addEventListener(
        "pointerenter",
        () => {
            hoveringTrigger = true;
            updateFromInteraction();
        },
        options
    );
    trigger.addEventListener(
        "pointerleave",
        () => {
            hoveringTrigger = false;
            updateFromInteraction();
        },
        options
    );
    trigger.addEventListener(
        "focus",
        () => {
            focused = true;
            updateFromInteraction();
        },
        options
    );
    trigger.addEventListener(
        "blur",
        () => {
            focused = false;
            updateFromInteraction();
        },
        options
    );
    hint.addEventListener(
        "pointerenter",
        () => {
            hoveringHint = true;
            updateFromInteraction();
        },
        options
    );
    hint.addEventListener(
        "pointerleave",
        () => {
            hoveringHint = false;
            updateFromInteraction();
        },
        options
    );
    hint.addEventListener(
        "beforetoggle",
        event => {
            if (event.newState === "closed") clearOpenState();
        },
        options
    );
    document.addEventListener(
        "turbo:before-cache",
        () => {
            clearTimeout(timer);
            hide();
        },
        options
    );

    return () => {
        controller.abort();
        clearTimeout(timer);
        clearOpenState();
        hint.remove();
    };
}

const opposite = {
    right: "left",
    bottom: "top",
    left: "right",
    top: "bottom",
};

function positionHint(hint, trigger, placement, gap) {
    const target = trigger.getBoundingClientRect();
    const viewportWidth = window.innerWidth;
    const viewportHeight = window.innerHeight;
    if (
        target.right <= 0 ||
        target.bottom <= 0 ||
        target.left >= viewportWidth ||
        target.top >= viewportHeight
    ) {
        return false;
    }

    const { width, height } = hint.getBoundingClientRect();
    const space = {
        right: viewportWidth - target.right - width,
        bottom: viewportHeight - target.bottom - height,
        left: target.left - width,
        top: target.top - height,
    };
    const sides = Object.keys(opposite);
    if (Object.hasOwn(opposite, placement)) {
        sides.unshift(placement, opposite[placement]);
    }

    const side = sides.find(side => space[side] >= gap) ?? sides[0];
    const centerX = target.left + target.width / 2;
    const centerY = target.top + target.height / 2;
    const positions = {
        right: [target.right + gap, centerY - height / 2],
        bottom: [centerX - width / 2, target.bottom + gap],
        left: [target.left - width - gap, centerY - height / 2],
        top: [centerX - width / 2, target.top - height - gap],
    };
    const [x, y] = positions[side];
    const snap = value =>
        Math.round(value * devicePixelRatio) / devicePixelRatio;
    const left = snap(Math.max(0, Math.min(x, viewportWidth - width)));
    const top = snap(Math.max(0, Math.min(y, viewportHeight - height)));

    hint.dataset.placement = side;
    hint.style.setProperty("--hint-left", `${left}px`);
    hint.style.setProperty("--hint-top", `${top}px`);
    hint.style.setProperty("--hint-source-x", `${target.left}px`);
    hint.style.setProperty("--hint-source-y", `${target.top}px`);
    hint.style.setProperty(
        "--hint-trigger-span",
        `${side === "left" || side === "right" ? target.height : target.width}px`
    );
    hint.style.setProperty(
        "--hint-anchor-x",
        `${Math.max(8, Math.min(centerX - left, width - 8))}px`
    );
    hint.style.setProperty(
        "--hint-anchor-y",
        `${Math.max(8, Math.min(centerY - top, height - 8))}px`
    );
    return true;
}
