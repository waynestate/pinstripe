---
title: "Raw PHP apps | Pinstripe docs"
description: "Use the Pinstripe presets in a raw PHP app, including Pint and PHPStan findings in the merge request."
url: https://pinstripe.apps.wayne.edu/docs/guides/raw-php.html
llms: https://pinstripe.apps.wayne.edu/llms.txt
generator: Squire agent-ready
---

# Raw PHP apps [#](https://pinstripe.apps.wayne.edu/docs/guides/raw-php.html#raw-php-apps)

Point a raw PHP app at the Pinstripe presets: Pint for style, PHPStan at level 8 for analysis.

## Add the dependency [#](https://pinstripe.apps.wayne.edu/docs/guides/raw-php.html#add-the-dependency)

Add Pinstripe as a dev dependency:

```bash
composer config allow-plugins.phpstan/extension-installer true
composer require --dev waynestate/pinstripe:^1.0
```

Pinstripe loads its PHPStan rules through `phpstan/extension-installer`, and Composer will not ask when it cannot prompt. If Composer stops because a package your app already locks (often an older PHPStan) does not fit, run the same `composer require` again with `-W`, as Composer suggests, so it may update that package too.

`^1.0` gets you 1.1.0, the current release, with every [banned call](https://pinstripe.apps.wayne.edu/docs/reference/banned-calls.html). Packagist reads the GitHub mirror, which can trail a release by a while. If Composer says it cannot find a 0.4 version, point it at the canonical repository first (it asks for your git.wayne.edu sign-in), then run the `composer require` again:

```bash
composer config repositories.pinstripe vcs https://git.wayne.edu/enterprise-apps/pinstripe.git
```

The npm package, `@waynestate/pinstripe`, is staged by a tag-only workflow on the mirror and approved by an owner after each tag; `npm view @waynestate/pinstripe version` shows where it is. The ESLint and Prettier presets have not changed since 0.1.4, so any version from 0.1.4 up is today's cut.

## Point PHPStan at the raw config [#](https://pinstripe.apps.wayne.edu/docs/guides/raw-php.html#point-phpstan-at-the-raw-config)

`phpstan.neon`:

```neon
includes:
    - vendor/waynestate/pinstripe/phpstan/raw.neon

parameters:
    paths:
        - app
```

## Add Composer scripts [#](https://pinstripe.apps.wayne.edu/docs/guides/raw-php.html#add-composer-scripts)

Add Composer scripts that run on every OS:

```json
{
    "scripts": {
        "lint": "pint --test --config vendor/waynestate/pinstripe/pint/per.json",
        "fix": "pint --config vendor/waynestate/pinstripe/pint/per.json",
        "analyse": "phpstan analyse"
    }
}
```

`composer lint` fails on style. `composer fix` fixes it. Pint's `per` preset is the PER Coding Style, and `tests/fixtures/per` keeps a clean and a messy proof. `composer analyse` runs PHPStan at level 8, with deprecation checks too. Pinstripe ships `phpstan/phpstan-deprecation-rules`, loaded automatically by `phpstan/extension-installer`. Calling a `@deprecated` method fails the build. The tailor flags the old cut before the fabric is retired. It also fails on `eval()`, `extract()`, `var_dump()`, `dd()` and `dump()`, and on TLS checks turned off through curl (`CURLOPT_SSL_VERIFYPEER` false, `CURLOPT_SSL_VERIFYHOST` 0), a stream context (`verify_peer` false) or Guzzle (`'verify' => false`), and on SQL joined from strings through PDO, mysqli or `oci_parse()` (bind the values instead): the [Banned calls](https://pinstripe.apps.wayne.edu/docs/reference/banned-calls.html) page says why and what to use instead.

## Show Pint findings in the merge request [#](https://pinstripe.apps.wayne.edu/docs/guides/raw-php.html#show-pint-findings-in-the-merge-request)

Add a second script that writes the report to a file:

```json
{
    "scripts": {
        "lint:gitlab": "pint --test --config vendor/waynestate/pinstripe/pint/per.json --format=gitlab > pint-codequality.json"
    }
}
```

Point GitLab at the artifact, and keep it when the job fails, which is exactly when it has something to show:

```yaml
artifacts:
    when: always
    reports:
        codequality: pint-codequality.json
```

`--format=gitlab` writes GitLab's Code Quality JSON and `[]` when the code is clean, and Pinstripe tests both. Chalk marks wash out; these findings stay pinned to the merge request.

## Show PHPStan findings in the merge request [#](https://pinstripe.apps.wayne.edu/docs/guides/raw-php.html#show-phpstan-findings-in-the-merge-request)

PHPStan writes the same report with its own `gitlab` error format:

```json
{
    "scripts": {
        "analyse:gitlab": "phpstan analyse --no-progress --error-format=gitlab > phpstan-codequality.json"
    }
}
```

```yaml
artifacts:
    when: always
    reports:
        codequality: phpstan-codequality.json
```

Each finding carries its identifier (`pinstripe.banned.joinedSql`, `argument.type`) as the check name. Pinstripe tests both sides: the raw preset turns the null bug fixture into a non-empty report and the clean fixture into `[]`.

## Keep secrets out of the PHPStan cache [#](https://pinstripe.apps.wayne.edu/docs/guides/raw-php.html#keep-secrets-out-of-the-phpstan-cache)

PHPStan 2.3.x compiles the whole process environment into its DI container cache file under its tmp dir, and no config option, CLI flag or env var turns that off. A developer who exported a git.wayne.edu token and ran `composer analyse` had the token written in plain text under `/tmp/phpstan`. Pinstripe ships `pinstripe-phpstan`, one PHP command that runs on every OS, which runs PHPStan with every secret-looking variable removed: any name containing TOKEN, SECRET, PASSWORD, PASSWD, CREDENTIAL, PRIVATE or AUTH, or ending in KEY or containing `_KEY`. Everything else passes through untouched, so the analysis sees the same environment, minus the secrets.

Point the script at the wrapper, keeping any flags:

```json
{
    "scripts": {
        "analyse": "pinstripe-phpstan analyse"
    }
}
```

Nothing breaks without the change; the wrapper only keeps secrets out of the cache. The [Upgrading](https://pinstripe.apps.wayne.edu/docs/upgrading.html) page shows the same step for an app moving from 1.0.0.

## Related [#](https://pinstripe.apps.wayne.edu/docs/guides/raw-php.html#related)

- [Overview](https://pinstripe.apps.wayne.edu/docs/index.html)
- [Require strict types](https://pinstripe.apps.wayne.edu/docs/guides/strict-types.html)
- [Laravel apps](https://pinstripe.apps.wayne.edu/docs/guides/laravel.html)
- [The strict cut](https://pinstripe.apps.wayne.edu/docs/guides/strict-cut.html)
- [Baselines only shrink](https://pinstripe.apps.wayne.edu/docs/guides/baselines.html)
