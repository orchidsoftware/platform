export function anchorPopover(popover, source, left, top) {
    popover.style.setProperty("--popover-left", `${left}px`);
    popover.style.setProperty("--popover-top", `${top}px`);
    popover.style.setProperty("--popover-source-x", `${source.left}px`);
    popover.style.setProperty("--popover-source-y", `${source.top}px`);
    popover.classList.add("orchid-anchored-popover");
}
