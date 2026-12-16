# Publishing Orchid Filters

Develop Filters in `src/Filters` and send pull requests to Platform. The [mirror](https://github.com/orchidsoftware/filters) contains the history of that directory, with its files at the repository root.

## Initial setup

1. Create an empty `orchidsoftware/filters` repository without an initial commit.
2. Add `SPLIT_TOKEN` to Platform's Actions secrets. Give the token read and write access to contents only in the mirror.
3. Run **Split Filters** on `master` and check that the mirror has a root `composer.json`.
4. Register the mirror as `orchid/filters` on Packagist and enable automatic updates.

## Releases

**Split Filters** tests the package on Laravel 12 and 13 without Platform. Pull requests also verify the exported Git tree and never publish.

Each push updates the matching ref in the mirror.

- `master` and release branches such as `15.x` and `16.x` include only commits that affect Filters. Their hashes change when the directory becomes the repository root.
- Version tags from 15.x onwards keep their names, including prereleases such as `15.0.0-beta.1` and tags prefixed with `v`. Releases with identical Filters history point to the same commit.

Platform provides `orchid/filters` at its own version through Composer's `replace`. Tag releases in Platform even when Filters has not changed.

## Recovery

Rerun the failed workflow or run **Split Filters** on the missing branch or tag. Each run publishes one ref. The workflow never deletes refs or force-pushes. If a push is rejected, check for a newer run or a direct change to the mirror.
