import { readdir, readFile } from "node:fs/promises";
import { relative, resolve, sep } from "node:path";
import { fileURLToPath } from "node:url";
import postcss from "postcss";

const cssRoot = fileURLToPath(new URL("../resources/css/", import.meta.url));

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

        const scopeRoots = scopeParams?.match(/^\(([^()]*)\)/)?.[1];

        for (const selector of rule.selectors) {
            if (parent.type === "root") {
                const roots =
                    scopeRoots && (selector === ":scope" || selector === "&")
                        ? postcss.list.comma(scopeRoots)
                        : [selector];
                for (const root of roots) {
                    const owner = ownerFor.get(root);
                    if (owner && owner !== file) {
                        report(rule, `Define ${root} in ${owner}.`);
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
