import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import {
    copyFileSync,
    mkdirSync,
    mkdtempSync,
    rmSync,
    symlinkSync,
    writeFileSync,
} from "node:fs";
import { tmpdir } from "node:os";
import { dirname, join } from "node:path";
import test from "node:test";

function checkStyles(t, stylesheets) {
    const workspace = mkdtempSync(join(tmpdir(), "orchid-css-"));
    t.after(() => rmSync(workspace, { recursive: true, force: true }));

    const checker = join(workspace, "scripts", "check-css.mjs");
    mkdirSync(dirname(checker));
    copyFileSync(new URL("./check-css.mjs", import.meta.url), checker);
    symlinkSync(
        new URL("../node_modules", import.meta.url),
        join(workspace, "node_modules"),
        "junction"
    );

    for (const [file, css] of Object.entries(stylesheets)) {
        const path = join(workspace, "resources", "css", file);
        mkdirSync(dirname(path), { recursive: true });
        writeFileSync(path, css);
    }

    return spawnSync(process.execPath, [checker], {
        encoding: "utf8",
    });
}

test("global component states belong in the component stylesheet", t => {
    const selectors = [
        ".btn",
        ".btn:hover",
        ":focus-visible.btn",
        ".btn::before",
        ".btn:is(:hover, :focus):not([aria-disabled])",
        '.btn[aria-expanded="true"]',
        ":where(.btn, .btn-close):focus",
    ];
    const scopedSelectors = [":scope:hover", "&:active"];
    const rules = list =>
        list.map(selector => selector + " { color: red; }").join("\n");
    const result = checkStyles(t, {
        "components/example.css": `
            ${rules(selectors)}
            @media (hover: hover) {
                @scope (:is(.btn, .btn-close)) {
                    ${rules(scopedSelectors)}
                }
            }
        `,
    });

    assert.equal(result.status, 1, result.stderr);
    const diagnostics = result.stderr.trim().split("\n");
    const expected = [...selectors, ...scopedSelectors];
    assert.equal(diagnostics.length, expected.length, result.stderr);
    for (const selector of expected) {
        assert.ok(
            diagnostics.some(
                line =>
                    line.includes("components/example.css:") &&
                    line.includes(`Define ${selector} in core/buttons.css.`)
            ),
            `Missing diagnostic for ${selector}\n${result.stderr}`
        );
    }
});

test("component styles can customize controls in their own context", t => {
    const result = checkStyles(t, {
        "core/buttons.css": ".btn:hover, .btn::before { color: red; }",
        "components/example.css": `
            .notification .btn:hover { color: red; }
            .btn.notification-trigger:hover { color: red; }
            :is(.notification, .alert) .btn:focus { color: red; }
            @scope (.notification) {
                .btn { color: red; }
                .btn:hover { color: red; }
                :scope .btn:focus { color: red; }
            }
        `,
    });

    assert.equal(result.status, 0, result.stderr);
});

test("an explicit class on a scope root keeps its component owner", t => {
    const rule = ":scope.btn:hover { color: red; }";
    const result = checkStyles(t, {
        "core/buttons.css": `@scope (.btn, .toast) { ${rule} }`,
        "components/example.css": `
            @scope (.btn) {
                ${rule}
                :scope.btn.notification-trigger:hover { color: red; }
            }
        `,
    });

    assert.equal(result.status, 1, result.stderr);
    assert.match(
        result.stderr.trim(),
        /^resources\/css\/components\/example\.css:\d+ Define :scope\.btn:hover in core\/buttons\.css\.$/
    );
});
