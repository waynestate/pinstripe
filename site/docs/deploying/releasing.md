---
title: "Releasing | Pinstripe docs"
description: "How Pinstripe is released."
url: https://pinstripe.apps.wayne.edu/docs/deploying/releasing.html
llms: https://pinstripe.apps.wayne.edu/llms.txt
generator: Squire agent-ready
---

# Releasing [#](https://pinstripe.apps.wayne.edu/docs/deploying/releasing.html#releasing)

This page sets out the steps to release Pinstripe, from the CHANGELOG to the npm publish.

1. Move the lines under `## Unreleased` in `CHANGELOG.md` to a new `## X.Y.Z (YYYY-MM-DD)` heading.
2. Set the same version in `package.json`, in the same release commit: `tests/PackageVersionTest.php` fails otherwise. In the same commit, rewrite the front page's "Just off the cutting table" note (`site/index.html`, then `composer site:agent-ready`) to lead with the new version and what it brought: `tests/FrontPageTest.php` fails while it names an older one. And rename the `## Unreleased` draft in `docs/upgrading.md` to the same `## X.Y.Z (YYYY-MM-DD)` heading (write the section if there is no draft: what changed for an app, the steps, how to verify): `tests/UpgradingTest.php` fails while a release has no section there.
3. `composer ci` and `npm test` green locally, then the git.wayne.edu pipeline green for that commit.
4. Run a secrets scan of the history and check that nothing internal is in the tree.
5. Tag `X.Y.Z` (no `v`) on git.wayne.edu. The push mirror carries the tag to GitHub, and Packagist picks it up from there.
6. **npm is published by the tag pipeline.** The `npm-publish` job runs on tag pipelines only, after the tests, and publishes `@waynestate/pinstripe` at the tag's version. It checks that `package.json` carries the tag's version, skips cleanly when that version is already on npm, and fails with a plain message while `NPM_TOKEN` is unset. To set it up once: an owner of the `@waynestate` npm scope creates an automation token on npmjs.com (Access Tokens, Generate New Token, Granular or Classic "Automation", read and write on `@waynestate/pinstripe`; an automation token skips two-factor prompts), then adds it under Settings, CI/CD, Variables on git.wayne.edu as `NPM_TOKEN`, with **Protected** and **Masked** on (tags are protected, so the variable reaches tag pipelines). Then retry the `npm-publish` job on the tag pipeline. Publishing cannot be undone, so check what is on npm first with `npm view @waynestate/pinstripe version`. By hand, from a clean checkout of the tagged commit, by an owner with two-factor auth, the same release goes out with:
   ```
   npm ci --ignore-scripts
   npm test
   npm pack --dry-run
   npm publish --access public
   ```
   `npm pack --dry-run` should list only `eslint/`, `prettier/`, `LICENSE`, `README.md` and `package.json`.
7. A release needs a maintainer's approval. Never move or delete a published tag.

Warning

A release needs a maintainer's approval. Never move or delete a published tag.

## Related [#](https://pinstripe.apps.wayne.edu/docs/deploying/releasing.html#related)

- [Changelog](https://pinstripe.apps.wayne.edu/docs/changelog.html)
- [Best practices](https://pinstripe.apps.wayne.edu/docs/reference/best-practices.html)
- [Tested with and tool floors](https://pinstripe.apps.wayne.edu/docs/reference/tested-with.html)
