import { readdir, readFile } from "node:fs/promises";
import { relative, resolve, sep } from "node:path";
import { fileURLToPath } from "node:url";
import postcss from "postcss";
import selectorParser from "postcss-selector-parser";

const cssRoot = fileURLToPath(new URL("../resources/css/", import.meta.url));
const selectors = selectorParser();

const owners = {
    "core/buttons.css": [
        ".btn",
        ".btn-group",
        ".btn-close",
        ".btn-check",
        ".icon-link",
    ],
    "core/dropdowns.css": [
        ".dropdown-menu",
        ".dropdown-item",
        ".dropdown-header",
    ],
    "core/form.css": [
        ".form-control",
        ".form-select",
        ".input-group",
        ".input-icon",
        ".form-horizontal",
        ".field-range",
        ".map-fields",
        ".field-group",
        ".field-group-item",
        ".utm-fields",
    ],
    "core/form-choices.css": [
        ".form-check",
        ".form-check-input",
        ".form-switch",
    ],
    "core/form-range.css": [".form-range"],
    "core/layout.css": [
        ".layout",
        ".layout-wrapper",
        ".layout-section",
        ".layout-columns",
        ".layout-split",
        ".layout-panel",
        ".layout-block-side",
        ".layout-block",
        ".content-frame",
        ".layout-metrics",
    ],
    "core/shell.css": [
        ".app-shell",
        ".app-shell-layout",
        ".app-shell-skip-link",
        ".app-shell-content",
        ".workspace-frame",
        ".workspace",
        ".workspace-limit",
        ".aside-header",
        ".aside-collapse",
        ".aside-footer",
    ],
    "core/modals.css": [
        ".modal",
        ".modal-dialog",
        ".modal-content",
        ".modal-animated",
    ],
    "core/overlay-position.css": [".orchid-anchored-popover"],
    "core/navigation.css": [
        ".header-toggler",
        ".nav",
        ".nav-link",
        ".menu-badge",
        ".nav-pills",
        ".nav-scroll-bar",
        ".tab-strip",
        ".tab-strip-surface",
        ".breadcrumb",
    ],
    "core/surfaces.css": [
        ".badge",
        ".alert",
        ".card",
        ".layout-card-description",
        ".layout-card-image",
        ".layout-card",
        ".layout-card-heading",
        ".welcome-heading",
        ".placeholder-line",
        ".result-placeholder",
        ".welcome-intro",
        ".welcome-links",
        ".list-group",
        ".progress",
    ],
    "core/tables.css": [
        ".table",
        ".table-responsive",
        ".table-panel",
        ".pagination-summary",
        ".pagination",
    ],
    "core/filters.css": [
        ".filter-selection",
        ".filter-selection-control",
        ".filter-selection-fields",
        ".filter-selection-actions",
        ".filter-panel",
        ".filter-panel-row",
        ".filter-panel-field",
        ".filter-panel-actions",
    ],
    "core/toolbar.css": [
        ".command-bar",
        ".command-bar-wrapper",
        ".command-bar-panel",
        ".command-bar-heading",
        ".command-bar-navigation",
        ".command-bar-actions",
    ],
    "components/attach.css": [".attach", ".attach-grid"],
    "components/block-editor.css": [".block-editor", ".block-editor-wrapper"],
    "components/avatar.css": [
        ".avatar",
        ".thumbnail-xs",
        ".thumbnail-sm",
        ".thumbnail-md",
    ],
    "components/chart.css": [".chart-panel"],
    "components/flatpickr.css": [".orchid-calendar"],
    "components/hint.css": [
        ".orchid-hint",
        ".orchid-hint-bridge",
        ".orchid-hint-tooltip",
    ],
    "components/image-preview.css": [".picture-preview", ".cropper-preview"],
    "components/quill.css": [".quill-field"],
    "components/legend.css": [".legend-row"],
    "components/notification.css": [
        ".notification-list",
        ".notification-item",
        ".notification-time",
    ],
    "components/search.css": [".search-results", ".search-result-item"],
    "components/scroll-to-top.css": [
        ".scroll-to-top-region",
        ".scroll-to-top-position",
        ".scroll-to-top",
    ],
    "components/toast.css": [".toast"],
    "components/tom-select.css": [".ts-wrapper"],
};

const ownerFor = new Map(
    Object.entries(owners).flatMap(([file, selectors]) =>
        selectors.map(selector => [selector, file])
    )
);

function componentRoots(selector, scopeRoots) {
    if (selector.some(node => node.type === "combinator")) return [];

    const classes = new Set(
        selector.nodes
            .filter(node => node.type === "class")
            .map(node => `.${node.value}`)
    );

    // A second class is a local component variant.
    if (classes.size > 1) return [];

    if (
        scopeRoots &&
        selector.some(
            node =>
                node.type === "nesting" ||
                (node.type === "pseudo" &&
                    node.value.toLowerCase() === ":scope")
        )
    ) {
        return classes.size
            ? scopeRoots.filter(root => classes.has(root))
            : scopeRoots;
    }

    if (classes.size) return scopeRoots ? [] : [...classes];

    const groups = selector.nodes
        .filter(
            node =>
                node.type === "pseudo" &&
                [":is", ":where"].includes(node.value.toLowerCase())
        )
        .map(node =>
            node.nodes.flatMap(branch => componentRoots(branch, scopeRoots))
        )
        .filter(roots => roots.length);

    return groups.length === 1 ? groups[0] : [];
}

function scopeComponentRoots(params) {
    const [start] = postcss.list.space(params ?? "");
    if (start?.startsWith("(") && start.endsWith(")")) {
        return selectors
            .astSync(start.slice(1, -1))
            .nodes.flatMap(selector => componentRoots(selector));
    }
}

// CodeMirror appends its own unlayered styles at runtime.
const unlayeredImports = new Set([
    '"./components/markdown.css"',
    '"./components/code-mirror.css"',
]);

const problems = [];
const entries = await readdir(cssRoot, {
    recursive: true,
    withFileTypes: true,
});

for (const entry of entries) {
    if (!entry.isFile() || !entry.name.endsWith(".css")) continue;

    const path = resolve(entry.parentPath, entry.name);
    const file = relative(cssRoot, path).split(sep).join("/");
    const stylesheet = postcss.parse(await readFile(path, "utf8"), {
        from: path,
    });
    const report = (node, message) => {
        problems.push(
            `resources/css/${file}:${node.source.start.line} ${message}`
        );
    };

    stylesheet.walkRules(rule => {
        if (file === "app.css") {
            report(rule, "Put style rules in an imported stylesheet.");
        }

        let parent = rule.parent;
        let scopeParams;
        while (parent.type === "atrule") {
            if (parent.name.toLowerCase() === "scope") {
                scopeParams ??= parent.params;
            }
            parent = parent.parent;
        }

        const scopeRoots = scopeComponentRoots(scopeParams);

        for (const selector of rule.selectors) {
            if (parent.type === "root") {
                const roots = componentRoots(
                    selectors.astSync(selector).first,
                    scopeRoots
                );
                for (const owner of new Set(
                    roots.map(root => ownerFor.get(root))
                )) {
                    if (owner && owner !== file) {
                        report(rule, `Define ${selector} in ${owner}.`);
                    }
                }
            }

            if (
                /\[\s*data-(?:controller|action|[\w-]+-target)(?=[\s~|^$*=\]])/i.test(
                    selector
                )
            ) {
                report(
                    rule,
                    `Use a component class instead of a Stimulus hook in ${selector}.`
                );
            }

            // Attribute values can contain hashes without being ID selectors.
            const withoutAttributes = selector.replace(/\[[^\]]*\]/g, "");
            if (
                /(?:#[\w-]+|\.(?:page-orchid-[\w-]+|users-screen)\b)/.test(
                    withoutAttributes
                )
            ) {
                report(
                    rule,
                    `Use a component class instead of a DOM ID or route in ${selector}.`
                );
            }
        }
    });

    if (file === "app.css") {
        const declaredLayers = new Set();
        stylesheet.walkAtRules(/^(import|layer)$/i, rule => {
            if (rule.name.toLowerCase() === "layer") {
                if (rule.parent === stylesheet && !rule.nodes) {
                    for (const layer of postcss.list.comma(rule.params)) {
                        declaredLayers.add(layer);
                    }
                }
                return;
            }

            if (rule.parent !== stylesheet) {
                report(
                    rule,
                    "Move @import to the top level of the stylesheet."
                );
                return;
            }
            if (unlayeredImports.has(rule.params)) return;

            const [, modifier] = postcss.list.space(rule.params);
            const layer = /^layer\(\s*([\w.-]+)\s*\)$/i.exec(modifier)?.[1];
            if (!layer) {
                report(
                    rule,
                    `Assign a cascade layer to @import ${rule.params}.`
                );
            } else if (!declaredLayers.has(layer)) {
                report(
                    rule,
                    `Declare cascade layer ${layer} before importing into it.`
                );
            }
        });
    }
}

if (problems.length) {
    console.error(problems.join("\n"));
    process.exitCode = 1;
}
