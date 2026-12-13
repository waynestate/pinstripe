<?php

declare(strict_types=1);

namespace WayneState\Pinstripe;

/**
 * Strips secret-looking variables out of a process environment.
 *
 * PHPStan 2.3.7 compiles the whole process environment into its DI
 * container cache (a Container_*.php file under tmpDir), so any exported
 * token, password or key ends up written to disk in plain text. No config
 * option, CLI flag or env var turns that off. This class is the lint brush:
 * it combs anything whose name looks like a secret out before the
 * environment gets pressed into the cache.
 */
final class CleanEnv
{
    /**
     * Substrings that disqualify an environment variable name, matched
     * case-insensitively. AUTH covers COMPOSER_AUTH and OAUTH.
     *
     * @var list<string>
     */
    private const NAME_SUBSTRINGS = [
        'TOKEN',
        'SECRET',
        'PASSWORD',
        'PASSWD',
        'CREDENTIAL',
        'PRIVATE',
        'AUTH',
    ];

    /**
     * Return $env minus every variable whose NAME matches, case-insensitively,
     * any of this: contains TOKEN, SECRET, PASSWORD, PASSWD, CREDENTIAL,
     * PRIVATE or AUTH, or ends with KEY or contains _KEY (API_KEY,
     * AWS_SECRET_ACCESS_KEY). Everything else is kept with its value
     * unchanged, and order is kept.
     *
     * The KEY rule is about suffixes, not rhymes: MONKEY_BUSINESS is kept
     * because it neither ends with KEY nor contains _KEY, while a variable
     * named exactly MONKEY does end with KEY and is dropped.
     *
     * @param array<string, string> $env
     * @return array<string, string>
     */
    public static function filter(array $env): array
    {
        $clean = [];

        foreach ($env as $name => $value) {
            if (is_string($name) && self::isSecretName(strtoupper($name))) {
                continue;
            }

            $clean[$name] = $value;
        }

        return $clean;
    }

    /**
     * Does an uppercased variable name look like a secret?
     */
    private static function isSecretName(string $upper): bool
    {
        foreach (self::NAME_SUBSTRINGS as $needle) {
            if (str_contains($upper, $needle)) {
                return true;
            }
        }

        return str_ends_with($upper, 'KEY') || str_contains($upper, '_KEY');
    }
}
