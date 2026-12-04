import js from "@eslint/js";
import { defineConfig, globalIgnores } from "eslint/config";
import globals from "globals";

export default defineConfig(
    globalIgnores(["public/", "vendor/", "build/", "coverage-html/"]),
    js.configs.recommended,
    {
        rules: {
            "array-callback-return": "error",
            eqeqeq: "error",
            "prefer-const": "error",
        },
    },
    {
        files: ["resources/js/**/*.js"],
        languageOptions: {
            globals: {
                ...globals.browser,
                application: "readonly",
                axios: "readonly",
                Turbo: "readonly",
            },
        },
    },
    {
        files: ["*.config.{js,mjs,cjs}"],
        languageOptions: { globals: globals.node },
    }
);
