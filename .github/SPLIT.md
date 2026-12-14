# Publishing Orchid Filters

Develop Filters in `src/Filters` and submit pull requests to Platform. The mirror contains only the history of that directory.

## Initial setup

1. Create an empty `orchidsoftware/filters` repository without an initial commit.
2. Add the Actions secret `SPLIT_TOKEN` to Platform. Use a fine-grained token with Contents read and write access limited to the mirror.
3. Run **Split packages** on `master` and verify that the mirror has `composer.json` at its root.
4. Register the mirror as `orchid/filters` on Packagist and enable automatic updates.

## Releases

A pull request runs the standalone query example on Laravel 12 and 13. After those checks pass on a push to `master` affecting Filters, the workflow pushes the subtree to the mirror's `master` branch. Platform version tags publish the same tag name in the mirror, even when Filters has not changed.

To retry a failed publication, rerun the original workflow run. The workflow never force-pushes. If a push is rejected, check for changes made directly in the mirror before retrying.
