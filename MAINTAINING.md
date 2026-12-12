# MAINTAINING: keeping the suit pressed

How to build, test, release and keep Pinstripe current. Pinstripe is the stack's coding standard: shared presets for
Pint, PHPStan (level 8), Rector, ESLint and Prettier. A pinstripe only looks sharp if the lines stay straight, so
changes here are small, tested, and announced.

## What Pinstripe is and what it depends on

- `waynestate/pinstripe` on Packagist: Pint presets in `pint/`, PHPStan presets in `phpstan/`, Rector presets in
  `rector/` (`base.php`, and the opt-in `strict-types.php` and `levels.php`), and `bin/pinstripe-baseline` (counts and checks PHPStan baselines so they only shrink, and refuses to
  run unless the app's composer.json carries `extra.pinstripe.legacy: true`).
- `@waynestate/pinstripe` on npm: the ESLint presets in `eslint/` and the Prettier config in `prettier/`.
- Runtime dependencies (Composer): `laravel/pint`, `phpstan/phpstan`, `phpstan/extension-installer`,
  `phpstan/phpstan-strict-rules`, `phpstan/phpstan-deprecation-rules`, `spaze/phpstan-disallowed-calls` (the
  banned calls), `nette/neon`. Larastan and Rector are suggested. npm peers: `eslint` and `prettier`; Node 22.13 or newer.
- Presets follow the stack's rules: Pint `laravel` for Laravel apps, `per` for raw PHP and framework-free packages;
  PHPStan level 8 for new code, with baselines for existing apps that may only shrink.
- **Who uses it:** the other stack packages as a dev dependency, and apps.

## Where it lives

Development happens on git.wayne.edu (the canonical repo, [enterprise-apps/pinstripe](https://git.wayne.edu/enterprise-apps/pinstripe); clone over SSH: `git@git.wayne.edu:enterprise-apps/pinstripe.git`).
This GitHub repository is a read-only push mirror of it: `main` and tags are copied automatically, nobody pushes to it,
and Packagist and npm read from it. Changes, issues and merge requests go to git.wayne.edu, where tags are made by the maintainer with an approver.

## Build and test

| Task | Command |
|---|---|
| Install | `composer install` |
| All PHP checks (what CI runs) | `composer ci` |
| JS preset tests, Windows | `npm ci; npm test` |
| JS preset tests, Linux and macOS | `npm ci && npm test` |

With only Docker:

```
docker run --rm -v "${PWD}:/app" -w /app composer:2.11.1@sha256:8de2184c6de224f4689e8f80ed5f5edaf0030b6b8b7839a22a2bcb6722ac87d0 sh -c "composer install --no-interaction && composer ci"
```

`composer ci` runs `composer validate --strict`, PHPUnit, the agent-ready check (`php bin/agent-ready.php --check`),
`composer audit` and the docs check (`php bin/docs-site.php --check`). The PHPUnit suite is the real check:
it installs fixture apps and runs Pint, PHPStan and Rector with each preset against planted code, so a preset that
stops catching something fails a test. `npm test` (`node --test`) covers the JS presets, and the pipeline runs
it on Node 22, 24 and 26, so a broken ESLint or Prettier preset fails the build too.

## CI

- **GitLab:** Preflight's `php-test` (PHP 8.3, 8.4, 8.5, 8.6), `composer-audit`, `proctor` (on `deploy/`) and `a11y`
  (on `site/`) components, pinned to 0.15.0, plus `composer-ci`, `npm-test` (Node 22, 24 and 26),
  and `wayneui-copies` jobs.
- Green means `composer ci` passed on all four PHP versions and `npm test` passed on Node 22, 24 and 26.

## Changing a preset

- A stricter preset breaks consumers' builds. Add the rule with a fixture that proves it, note it in the CHANGELOG,
  and ship it in a minor version so consumers opt in.
- Keep the "Tested with" versions in the README in step with what the fixtures actually install.
- When PHPStan, Pint, Larastan or Rector release a major version, bump the constraint here first and run the full
  suite.
- To update the pinned `prettier-plugin-blade` version, bump the exact version in `package.json` (no caret), run
  `npm install` so `package-lock.json` follows, and re-run `npm test`; the Blade fixture in `tests/js/blade.test.mjs`
  proves the new version still formats the clean twin and rejects the messy one. The plugin has a single maintainer,
  so treat it as a soft dependency: if it breaks or is abandoned, delete the `*.blade.php` entry from `overrides` and
  the `plugins` line in `prettier/index.json` (Blade files then go back to unformatted) and release a patch.

## Releasing

1. Move the lines under `## Unreleased` in `CHANGELOG.md` to a new `## X.Y.Z (YYYY-MM-DD)` heading.
2. Set the same version in `package.json`, in the same release commit: `tests/PackageVersionTest.php` fails
   otherwise. In the same commit, rewrite the front page's "Just off the cutting table" note (`site/index.html`, then
   `composer site:agent-ready`) to lead with the new version and what it brought: `tests/FrontPageTest.php` fails
   while it names an older one. And rename the `## Unreleased` draft in `docs/upgrading.md` to the same
   `## X.Y.Z (YYYY-MM-DD)` heading (write the section if there is no draft: what changed for an app, the steps, how
   to verify): `tests/UpgradingTest.php` fails while a release has no section there.
3. `composer ci` and `npm test` green locally, then the git.wayne.edu pipeline green for that commit.
4. Run a secrets scan of the history and check that nothing internal is in the tree.
5. Tag `X.Y.Z` (no `v`) on git.wayne.edu. The push mirror carries the tag to GitHub, and Packagist picks it up from there.
6. **npm is staged by a tag-only GitHub Actions workflow, and an owner approves it.** The `publish.yml` workflow (`.github/workflows/publish.yml`) runs on the GitHub mirror when a tag like `1.0.0` arrives. It runs `npm ci` and `npm test`, checks that `package.json` carries the tag's version, skips cleanly if that version is already on npm, and runs `npm stage publish` through npm trusted publishing (OIDC). No token or secret exists anywhere. CI itself stays on git.wayne.edu: this workflow only publishes, and D-069 keeps every check there.

   To set it up once, an owner of the `@waynestate` npm scope opens the package on npmjs.com, Settings, Trusted publishing, GitHub Actions, and enters organization `waynestate`, repository `pinstripe`, workflow filename `publish.yml`, with allowed actions set to stage publish only. **The first publish must happen within 2 days of creating that config** or it expires, so create it just before tagging. Npm's trusted publishing supports GitHub Actions on GitHub-hosted runners, not a self-managed GitLab such as git.wayne.edu, which is why this one workflow lives on the mirror.

   To approve a release: after the tag reaches the mirror and the workflow's run is green, sign in to npmjs.com (two-factor auth), open the package's staged publishes, review the staged version and approve it; until then nothing is public. Publishing cannot be undone, so check what is on npm first with `npm view @waynestate/pinstripe version`. If a run failed, fix the cause and re-run the failed workflow on GitHub (a re-run of the same tag is safe: a version already on npm is skipped).
7. A release needs a maintainer's approval. Never move or delete a published tag.

## The front page

`site/` is the static front page, for `https://pinstripe.apps.wayne.edu/` on Citadel, served through a small raw-PHP
`deploy/` layer generated with Squire.

## Who maintains it

The stack maintainer (a role, not a named person), Wayne State University Enterprise Applications. To reach them,
open an issue on git.wayne.edu. Internal runbook (accounts, tokens, mirrors, npm and Packagist access): ask
Enterprise Applications.

## The parts table in the README

The parts table in `README.md` (between the `stack-parts` markers) is generated from ADVISOR's parts list
(`generator/projects.seed.json` in ADVISOR). Never edit it by hand: change the seed in ADVISOR, then, with ADVISOR
cloned beside this repo as `../advisor`, run `composer stack-parts` and commit the README. `composer stack-parts:check` is the
same check the `stack-parts` CI job runs against the ADVISOR release it pins (1.0.3 in `.gitlab-ci.yml`); move that pin
when ADVISOR releases, and regenerate the table in the same commit.
