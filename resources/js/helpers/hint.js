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
    trigger.after(hint);

    const baseDescription = trigger.getAttribute("aria-describedby");
    let pointer = false;
    let focused = false;
    let timer;

    function update(open) {
        clearTimeout(timer);
        timer = setTimeout(
            () => {
                if (open && !hint.matches(":popover-open")) {
                    hint.showPopover({ source: trigger });
                    const target = trigger.getBoundingClientRect();
                    const { width, height } = hint.getBoundingClientRect();
                    const gap = type === "popover" ? 8 : 6;
                    const space = {
                        right: innerWidth - target.right - width,
                        bottom: innerHeight - target.bottom - height,
                        left: target.left - width,
                        top: target.top - height,
                    };
                    const opposite = {
                        right: "left",
                        left: "right",
                        bottom: "top",
                        top: "bottom",
                    };
                    const preferred =
                        placement in opposite
                            ? [placement, opposite[placement]]
                            : [];
                    const sides = [
                        ...preferred,
                        "right",
                        "bottom",
                        "left",
                        "top",
                    ];
                    const side =
                        sides.find(side => space[side] >= gap) ?? sides[0];
                    const horizontal = side === "left" || side === "right";
                    const centerX = target.left + target.width / 2;
                    const centerY = target.top + target.height / 2;
                    const x = horizontal
                        ? side === "left"
                            ? target.left - width - gap
                            : target.right + gap
                        : centerX - width / 2;
                    const y = horizontal
                        ? centerY - height / 2
                        : side === "top"
                          ? target.top - height - gap
                          : target.bottom + gap;
                    const snap = value =>
                        Math.round(value * devicePixelRatio) / devicePixelRatio;
                    const left = snap(
                        Math.max(0, Math.min(x, innerWidth - width))
                    );
                    const top = snap(
                        Math.max(0, Math.min(y, innerHeight - height))
                    );

                    hint.dataset.placement = side;
                    hint.style.left = `${left}px`;
                    hint.style.top = `${top}px`;
                    hint.style.setProperty(
                        "--hint-anchor-x",
                        `${Math.max(8, Math.min(centerX - left, width - 8))}px`
                    );
                    hint.style.setProperty(
                        "--hint-anchor-y",
                        `${Math.max(8, Math.min(centerY - top, height - 8))}px`
                    );
                    trigger.setAttribute(
                        "aria-describedby",
                        [baseDescription, hint.id].filter(Boolean).join(" ")
                    );
                } else if (!open && hint.matches(":popover-open")) {
                    hint.hidePopover();
                    resetDescription();
                }
            },
            open ? showDelay : hideDelay
        );
    }

    function resetDescription() {
        if (baseDescription)
            trigger.setAttribute("aria-describedby", baseDescription);
        else trigger.removeAttribute("aria-describedby");
    }

    const controller = new AbortController();
    const options = { signal: controller.signal };
    trigger.addEventListener(
        "pointerenter",
        () => {
            pointer = true;
            update(true);
        },
        options
    );
    trigger.addEventListener(
        "pointerleave",
        () => {
            pointer = false;
            update(focused);
        },
        options
    );
    trigger.addEventListener(
        "focus",
        () => {
            focused = true;
            update(true);
        },
        options
    );
    trigger.addEventListener(
        "blur",
        () => {
            focused = false;
            update(pointer);
        },
        options
    );
    trigger.addEventListener(
        "keydown",
        event => {
            if (event.key === "Escape" && hint.matches(":popover-open")) {
                event.stopPropagation();
                update(false);
            }
        },
        options
    );
    document.addEventListener(
        "turbo:before-cache",
        () => update(false),
        options
    );

    return () => {
        controller.abort();
        clearTimeout(timer);
        resetDescription();
        hint.remove();
    };
}
