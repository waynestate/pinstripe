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
6. **npm is staged by a tag-only GitHub Actions workflow, and an owner approves it.** The `publish.yml` workflow (`.github/workflows/publish.yml`) runs on the GitHub mirror when a tag like `1.0.0` arrives. It runs `npm ci` and `npm test`, checks that `package.json` carries the tag's version, skips cleanly if that version is already on npm, and runs `npm stage publish` through npm trusted publishing (OIDC). No token or secret exists anywhere. CI itself stays on git.wayne.edu: this workflow only publishes, and D-069 keeps every check there.
   To set it up once, an owner of the `@waynestate` npm scope opens the package on npmjs.com, Settings, Trusted publishing, GitHub Actions, and enters organization `waynestate`, repository `pinstripe`, workflow filename `publish.yml`, with allowed actions set to stage publish only. **The first publish must happen within 2 days of creating that config** or it expires, so create it just before tagging. Npm's trusted publishing supports GitHub Actions on GitHub-hosted runners, not a self-managed GitLab such as git.wayne.edu, which is why this one workflow lives on the mirror.
   To approve a release: after the tag reaches the mirror and the workflow's run is green, sign in to npmjs.com (two-factor auth), open the package's staged publishes, review the staged version and approve it; until then nothing is public. Publishing cannot be undone, so check what is on npm first with `npm view @waynestate/pinstripe version`. If a run failed, fix the cause and re-run the failed workflow on GitHub (a re-run of the same tag is safe: a version already on npm is skipped).
7. A release needs a maintainer's approval. Never move or delete a published tag.

Warning

A release needs a maintainer's approval. Never move or delete a published tag.

## Related [#](https://pinstripe.apps.wayne.edu/docs/deploying/releasing.html#related)

- [Changelog](https://pinstripe.apps.wayne.edu/docs/changelog.html)
- [Best practices](https://pinstripe.apps.wayne.edu/docs/reference/best-practices.html)
- [Tested with and tool floors](https://pinstripe.apps.wayne.edu/docs/reference/tested-with.html)
