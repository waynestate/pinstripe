---
title: "Upgrading | Pinstripe docs"
description: "How to upgrade Pinstripe, version by version."
url: https://pinstripe.apps.wayne.edu/docs/upgrading.html
llms: https://pinstripe.apps.wayne.edu/llms.txt
generator: Squire agent-ready
---

# Upgrading [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#upgrading)

This page walks through each released version of Pinstripe, what changed for consumers, and how to verify the upgrade.

## What a stricter preset means to you [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#what-a-stricter-preset-means-to-you)

A stricter preset breaks consumers' builds. Pinstripe ships such a change in a minor version, not a major one, so you opt in by updating the package. When a version below marks a change as breaking, it is a stricter preset taking effect in your app the moment you update to it; hold the current version until you are ready.

## 1.1.0 (2026-12-13) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#1-1-0-2026-12-13)

No breaking change: 1.1.0 adds a command and changes no rule or config, so every cut passes and fails exactly what it did in 1.0.0. Nothing breaks without the step below; the wrapper only keeps secrets out of the cache.

**What changed for you:** Pinstripe ships `pinstripe-phpstan`, one PHP command that runs on every OS, which runs PHPStan with every secret-looking environment variable removed. PHPStan 2.3.x compiles the whole process environment into its DI container cache file under its tmp dir, and no config option, CLI flag or env var turns that off, so a developer who exported a git.wayne.edu token and ran `composer analyse` had the token written in plain text under `/tmp/phpstan`. The wrapper drops every variable whose name contains TOKEN, SECRET, PASSWORD, PASSWD, CREDENTIAL, PRIVATE or AUTH, or ends in KEY or contains `_KEY`; everything else is kept with its value unchanged, so the analysis sees the same environment minus the secrets.

**Steps:** Your constraint is `^1.0`, which already allows 1.1.0: run `composer require --dev waynestate/pinstripe:^1.1` (or `composer update waynestate/pinstripe`). Then point your `analyse` script at the wrapper, keeping any flags you pass today:

```json
{
    "scripts": {
        "analyse": "pinstripe-phpstan analyse"
    }
}
```

**How to verify:** `composer show waynestate/pinstripe` reports 1.1.0, and `composer analyse` reports exactly what it did on 1.0.0. To prove a token stays out of the cache, export a fake one, run the analysis, and grep PHPStan's tmp dir (the `phpstan` folder under the system temp dir: `/tmp/phpstan` on Linux and macOS, `%TEMP%\phpstan` on Windows) for it:

```bash
export X_TOKEN=pinstripe-test-123
composer analyse
grep -R pinstripe-test-123 /tmp/phpstan
```

No match: the token never reached the cache.

## 1.0.0 (2026-12-10) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#1-0-0-2026-12-10)

No action needed for apps already on 0.4.0: 1.0.0 changes no rule or config, and nothing in the [changelog](https://pinstripe.apps.wayne.edu/docs/changelog.html) section for it asks an app to do anything. The update notice `pinstripe-baseline` now prints is one line on stderr, silent in CI, and never changes an exit code, so even that needs no action. Your constraint is `^0.4`, which does not allow 1.0.0, so nothing moves until you run `composer require --dev waynestate/pinstripe:^1.0`; when you do, `composer analyse` reports exactly what it did on 0.4.0. The open questions the release carries are listed in [Open questions](https://git.wayne.edu/enterprise-apps/pinstripe/-/blob/main/OPEN_QUESTIONS.md), and none gates 1.0.

## 0.4.0 (2026-11-11) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#0-4-0-2026-11-11)

No breaking change: two Rector presets arrived, both opt-in, and no preset you already use passes or fails anything new.

**What changed for you:** an app that has never met Rector can take it [one level at a time](https://pinstripe.apps.wayne.edu/docs/guides/rector.html#one-level-at-a-time-on-a-big-old-app) with `rector/levels.php`: name a rule family and how far up it goes (`$levels(deadCode: 0)`), and raise the number one merge request at a time. And `rector/strict-types.php` takes the careful route to strict types: it adds `declare(strict_types=1)` only to files whose calls already pass the types they ask for, and leaves the rest for a later run ([Require strict types](https://pinstripe.apps.wayne.edu/docs/guides/strict-types.html#the-careful-route-on-a-big-app)).

**Steps:** Your constraint is `^0.3`, which does not allow 0.4.0, so nothing changes until you move. When you are ready, run `composer require --dev waynestate/pinstripe:^0.4` (add `larastan/larastan` on Laravel, as before). If Composer cannot find a 0.4 version yet (Packagist reads the GitHub mirror, which can trail a release), add the canonical repository first, as [Raw PHP apps](https://pinstripe.apps.wayne.edu/docs/guides/raw-php.html#add-the-dependency) shows. Then point a `rector.php` at either preset when you want it. Nothing changes on the npm side: no ESLint or Prettier preset changed, so move `@waynestate/pinstripe` to 0.4.0 whenever `npm view @waynestate/pinstripe version` shows it.

**How to verify:** `vendor/waynestate/pinstripe/rector/` holds `levels.php` and `strict-types.php`, and `composer analyse` reports exactly what it did before.

## 0.3.2 (2026-11-10) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#0-3-2-2026-11-10)

No breaking change: one preset is looser, none is stricter, so every cut that passed on 0.3.1 still passes.

**What changed for you:** the Vue presets let Inertia page components under `Pages/` or `pages/` have one-word names such as `Index` and `Show` (`vue/multi-word-component-names` is off there only, and still on everywhere else). An app that renamed or disabled the rule for its pages can undo that. Pinstripe now has a fixture for every stack app shape (Laravel plus Inertia plus Vue, raw PHP plus Vue), and the ban tables name the OWASP ASVS 5.0 requirement each ban enforces.

**Steps:** Your constraint is `^0.3`, which already allows 0.3.2: run `composer update waynestate/pinstripe`. Move `@waynestate/pinstripe` to 0.3.2 when `npm view @waynestate/pinstripe version` shows it (npm is published by hand after the tag).

**How to verify:** `composer show waynestate/pinstripe` reports 0.3.2; `npm run lint` on an Inertia app no longer flags a one-word component under `Pages/`, and still flags one elsewhere.

## 0.3.1 (2026-11-09) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#0-3-1-2026-11-09)

No breaking change and no preset change: every cut passes and fails exactly what it did in 0.3.0.

**Also new for you:** [Banned calls](https://pinstripe.apps.wayne.edu/docs/reference/banned-calls.html#sql-kept-in-sql-files) shows the one-helper fix for SQL kept in `.sql` files and says to type a wrapper's SQL parameter `literal-string` instead of baselining it; the README and [Raw PHP apps](https://pinstripe.apps.wayne.edu/docs/guides/raw-php.html#show-phpstan-findings-in-the-merge-request) show PHPStan findings in the merge request (`analyse:gitlab`). If you copied a Code Quality snippet from an earlier version, add `when: always` under `artifacts:`: without it GitLab drops the report whenever the lint job fails.

**Steps:** Your constraint is `^0.3`, which already allows 0.3.1: run `composer update waynestate/pinstripe`. The ESLint and Prettier presets have not changed since 0.1.4, so move `@waynestate/pinstripe` to 0.3.1 whenever `npm view @waynestate/pinstripe version` shows it.

**How to verify:** `composer show waynestate/pinstripe` reports 0.3.1, and `composer analyse` reports exactly what it did on 0.3.0.

## 0.3.0 (2026-11-09) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#0-3-0-2026-11-09)

**Breaking (a stricter fit):** every cut bans three more families of calls, all listed on [Banned calls](https://pinstripe.apps.wayne.edu/docs/reference/banned-calls.html). SQL joined from strings (`pinstripe.banned.joinedSql`): a variable concatenated, interpolated or `sprintf()`'d into the SQL passed to `PDO::query()`, `prepare()` or `exec()`, mysqli's `query()`, `prepare()`, `mysqli_query()` and the rest, `oci_parse()` (and the old alias `ociparse()`), or Laravel's `DB::select()`, `insert()`, `update()`, `delete()`, `statement()`, `scalar()`, `cursor()` and `fromQuery()`. TLS checks turned off (`pinstripe.banned.curlVerifyOff`, `pinstripe.banned.streamVerifyOff` and `pinstripe.banned.verifyFalse`): `curl_setopt()` or `curl_setopt_array()` with `CURLOPT_SSL_VERIFYPEER` false or `CURLOPT_SSL_VERIFYHOST` 0, `stream_context_create()` with `ssl` `verify_peer` or `verify_peer_name` false or `allow_self_signed` true, and Guzzle's `verify` option set to false, through Laravel's `withOptions()`, `new GuzzleHttp\Client()` or a request's options. And in Laravel apps, Laravel's own `dd()` and `dump()` methods (`pinstripe.banned.dd` and `pinstripe.banned.dump`): `$users->dd()`, `DB::table('users')->dumpRawSql()`, `$request->dump()`, `Http::get($url)->dd()`, `Http::dump()` and the rest of the family, not only the functions. Your own methods named `dump()` and the schema dump behind `php artisan schema:dump` are not affected.

**Steps:** Your constraint is `^0.2`, which does not allow 0.3.0, so nothing changes until you move. When you are ready, run `composer require --dev waynestate/pinstripe:^0.3`. If Composer cannot find a 0.3 version yet (Packagist reads the GitHub mirror, which can trail a release), add the canonical repository first with `composer config repositories.pinstripe vcs https://git.wayne.edu/enterprise-apps/pinstripe.git`, as [Raw PHP apps](https://pinstripe.apps.wayne.edu/docs/guides/raw-php.html#add-the-dependency) shows. Nothing changes on the npm side: the ESLint and Prettier presets are the same cut as 0.1.4, so move `@waynestate/pinstripe` to 0.3.0 whenever `npm view @waynestate/pinstripe version` shows it. Then delete each reported `dd()` or `dump()` leftover. For a TLS finding, turn verification back on, and if the server uses a private CA, point the client at its bundle (`CURLOPT_CAINFO`, the `ssl` `cafile` option, or `verify` set to the bundle's path). For joined SQL, put a `?` or `:name` placeholder where the variable was and pass the value as a binding (`oci_bind_by_name()` for oci8). SQL that is safe to join can be typed `literal-string`, and an older app with many findings can baseline the rest while they come out, see [Banned calls](https://pinstripe.apps.wayne.edu/docs/reference/banned-calls.html). Keep one on purpose with `@phpstan-ignore pinstripe.banned.<name> (why)`.

**How to verify:** `composer analyse` passes, or lists only the calls you now own.

## 0.2.0 (2026-11-08) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#0-2-0-2026-11-08)

**Breaking (a stricter fit):** every cut bans `eval()`, `extract()`, `var_dump()`, `dd()`, `dump()` and Laravel's `PendingRequest::withoutVerifying()` (including `Http::withoutVerifying()`), through `spaze/phpstan-disallowed-calls`, which Pinstripe now requires. An app with one of these left in fails `composer analyse` once it updates. Each finding's tip links to [Banned calls](https://pinstripe.apps.wayne.edu/docs/reference/banned-calls.html) and to the [CREED rule](https://creed.apps.wayne.edu/handbook/code.html#banned-patterns) it enforces.

**Also new for you:** the Rector preset turns on the composer-based Laravel sets, so an app that installs `driftingly/rector-laravel` sees the Laravel upgrade rules for its installed Laravel version in a dry-run; apps without it see no change.

**Steps:** Your constraint is `^0.1`, which does not allow 0.2.0, so nothing changes until you move. When you are ready, run `composer require --dev waynestate/pinstripe:^0.2` (and `npm install --save-dev @waynestate/pinstripe@^0.2` once 0.2.0 is on npm; check with `npm view @waynestate/pinstripe version`). Composer pulls in `spaze/phpstan-disallowed-calls` and the extension installer registers it, so `phpstan.neon` needs no new line. Fix each reported call as the message says, or keep one on purpose with `@phpstan-ignore pinstripe.banned.<name> (why)`.

**How to verify:** `composer analyse` passes, or lists only the banned calls you now own, and `vendor/bin/rector process --dry-run` shows only changes you expect.

## 0.1.5 (2026-11-09) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#0-1-5-2026-11-09)

For apps still on `^0.1`. No breaking change and no change to the presets: the package metadata and docs point at the canonical repository on git.wayne.edu and its GitHub mirror, so the entry Composer writes into your `composer.lock` names only public addresses.

**Steps:** Your constraint is `^0.1`, which already allows 0.1.5: run `composer update waynestate/pinstripe`.

**How to verify:** `composer show waynestate/pinstripe` reports 0.1.5, and the Pinstripe entry in your `composer.lock` names git.wayne.edu and github.com only.

## 0.1.4 (2026-11-06) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#0-1-4-2026-11-06)

**Breaking (three tailoring changes, each a stricter fit):**

- `pinstripe-baseline` counts or checks a baseline only when the app's `composer.json` carries `"extra": { "pinstripe": { "legacy": true } }`. A baseline is for apps adopting Pinstripe late; new apps never set the flag.
- The ESLint presets (`@waynestate/pinstripe/eslint/javascript` and `/typescript`) fail lint on every Vue and accessibility finding: rules the plugins' recommended configs report as warnings are now errors, so the editor, a local `npm run lint` and CI agree. Apps that need the old behavior for a while spread `@waynestate/pinstripe/eslint/javascript-warn` or `/typescript-warn` instead.
- The Prettier preset formats Blade views with `prettier-plugin-blade` (pinned to 3.3.3). The first run rewrites every `*.blade.php` file (4-space indent, a space after directive names such as `@vite (`, void tags self-closed), so reformat in a commit of its own.

**Steps:** Your constraint is `^0.1`, which already allows 0.1.4, so update the locked version of `waynestate/pinstripe` to 0.1.4 (and `@waynestate/pinstripe` to 0.1.4 once it is on npm; check with `npm view @waynestate/pinstripe version`). If you use `pinstripe-baseline`, add the `legacy` flag first. Copy the two `.npmrc` lines from the README's "Supply chain" section into your app. To see ESLint findings in merge requests, run `eslint --format gitlab`.

**How to verify:** `composer analyse` and `npm run lint` pass (or list the findings you now own), `pinstripe-baseline check` still counts your baseline, and `npx prettier --check "resources/views/**/*.blade.php"` passes after the one-time reformat.

## 0.1.3 (2026-11-03) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#0-1-3-2026-11-03)

No breaking change. The one change that touches your app is that the install instructions now include `composer config allow-plugins.phpstan/extension-installer true`, so a non-interactive install works. The remaining items (the ADR, the Node 22, 24 and 26 test matrix, the `laravel-vue` fixture, and the CI and deploy pins) are internal to Pinstripe.

## 0.1.2 (2026-11-03) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#0-1-2-2026-11-03)

**Breaking (Laravel apps):** `phpstan/laravel.neon` now pins Larastan's `noEnvCallsOutsideOfConfig` rule on, so an `env()` call outside `config/` fails analysis. This is a stricter preset shipped in a minor version, so you opt in by updating rather than being forced into a breaking major.

**Steps:** Your constraint is `^0.1`, which already allows 0.1.2, so update the locked version of `waynestate/pinstripe` to 0.1.2.

**How to verify:** Run `composer analyse` in your app. Any `env()` call outside `config/` is now reported; read config with `config()` instead, because once the config is cached `env()` returns null.

## 0.1.1 (2026-10-29) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#0-1-1-2026-10-29)

No breaking change: this release only removes reports the raw and Laravel cuts should never have made. It fixes the raw and Laravel PHPStan cuts inheriting `reportMaybesInMethodSignatures` and `reportStaticMethodSignatures` from `phpstan/phpstan-strict-rules`, which made them report phpdoc method signature issues they should not; `base.neon` now pins both to false and `strict.neon` keeps them on. It also pins the other eight parameters `phpstan/phpstan-strict-rules` forces on: four low-noise ones stay on in every cut, and `checkDynamicProperties`, `reportMaybesInPropertyPhpDocTypes`, `reportWrongPhpDocTypeInVarTag` and `reportNonIntStringArrayKey` are off in `base.neon` and on in `strict.neon`.

**Steps:** Your constraint is `^0.1`, which already allows 0.1.1, so update the locked version of `waynestate/pinstripe` to 0.1.1.

**How to verify:** Run `composer analyse` in your app. The raw and Laravel cuts no longer report the inherited phpdoc method signature issues.

## 0.1.0 (2026-10-29) [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#0-1-0-2026-10-29)

First release, so there is nothing to break. It adds `bin/pinstripe-baseline`, which counts a PHPStan baseline's ignored errors (`count`) and fails when the baseline grows (`check --max=<n>` or `check --against=<git-ref>`), so baselines only shrink. It adds `phpstan/strict.neon`, an opt-in PHPStan preset for new apps that turns on `phpstan/phpstan-strict-rules`, and adds `tests/fixtures/per`, a Pint fixture proving the `per` preset is the PER Coding Style.

**Steps:** Add Pinstripe as a dev dependency with `composer require --dev waynestate/pinstripe:^0.1`, then wire the presets into your app.

**How to verify:** In your app, run `composer lint` and `composer analyse` once the presets are wired in.

## Related [#](https://pinstripe.apps.wayne.edu/docs/upgrading.html#related)

- [Changelog](https://pinstripe.apps.wayne.edu/docs/changelog.html)
- [Adopting on an existing app](https://pinstripe.apps.wayne.edu/docs/guides/adopting.html)
- [Baselines only shrink](https://pinstripe.apps.wayne.edu/docs/guides/baselines.html)
- [The strict cut](https://pinstripe.apps.wayne.edu/docs/guides/strict-cut.html)
- [Contributing](https://pinstripe.apps.wayne.edu/docs/contributing.html)
