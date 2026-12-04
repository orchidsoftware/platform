import crypto from "node:crypto";
import fs from "node:fs";
import path from "node:path";

import { defineConfig } from "vite";
import manifestSRI from "vite-plugin-manifest-sri";
import viteRtlCssPlugin from "vite-plugin-rtl-css";

/**
 * Custom Vite plugin that appends a version query hash (`?v=HASH`) to the `file`
 * and `css` entries in the manifest.json. This ensures proper cache busting when file
 * contents change by generating an MD5 hash of each asset.
 */
function addQueryHashToManifest() {
  return {
    name: "add-query-hash-to-manifest",
    apply: "build",
    enforce: "post",
    closeBundle() {
      const publicDirectory = path.resolve(import.meta.dirname, "public");
      const manifestFile = path.resolve(publicDirectory, "manifest.json");

      // If the manifest does not exist, exit early.
      if (!fs.existsSync(manifestFile)) {
        return;
      }

      const manifestData = fs.readFileSync(manifestFile, "utf8");
      const manifest = JSON.parse(manifestData);

      /**
       * Appends a version query parameter to the given file path based on its content hash.
       *
       * @param {string} filePath - Relative file path from the public directory.
       * @returns {string} - File path with appended version query parameter.
       */
      const appendHash = (filePath) => {
        const baseFilePath = filePath.split("?", 1)[0];
        const absolutePath = path.resolve(publicDirectory, baseFilePath);

        // Return the original filePath if the file does not exist.
        if (!fs.existsSync(absolutePath)) {
          return filePath;
        }

        const fileBuffer = fs.readFileSync(absolutePath);
        const hash = crypto.createHash("md5").update(fileBuffer).digest("hex").slice(0, 8);

        return `${baseFilePath}?v=${hash}`;
      };

      // Process each manifest entry to append a version query hash.
      for (const entry of Object.values(manifest)) {
        if (entry.file) {
          entry.file = appendHash(entry.file);
        }

        if (Array.isArray(entry.css)) {
          entry.css = entry.css.map((filePath) => appendHash(filePath));
        }
      }

      // Write the updated manifest back to disk.
      fs.writeFileSync(manifestFile, JSON.stringify(manifest, null, 2));
    },
  };
}

export default defineConfig({
  plugins: [
    viteRtlCssPlugin(),
    manifestSRI(),
    addQueryHashToManifest(),
  ],
  css: {
    preprocessorOptions: {
      scss: {
        additionalData: `@use "sass:color";`,
      },
    },
  },
  build: {
    outDir: "public",
    emptyOutDir: false,
    manifest: "manifest.json",
    rollupOptions: {
      input: [
        "resources/js/app.js",
        "resources/sass/app.scss",
      ],
      output: {
        assetFileNames: "assets/[name].[ext]",
        chunkFileNames: "assets/[name].js",
        entryFileNames: "assets/[name].js",
      },
    },
  },
  resolve: {
    root: path.resolve(import.meta.dirname, "./"),
  },
});
