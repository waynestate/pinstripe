<?php

declare(strict_types=1);

namespace WayneState\Pinstripe;

use Nette\Neon\Exception as NeonException;
use Nette\Neon\Neon;

/**
 * Counts the ignored errors in a PHPStan baseline.
 *
 * Both formats PHPStan writes are supported: a NEON file with a
 * `parameters.ignoreErrors` list, and a PHP file returning
 * `['parameters' => ['ignoreErrors' => [...]]]`. Each entry counts as its
 * `count`, or as 1 when `count` is absent, so the total is how many errors
 * the baseline currently lets through. A baseline may only shrink, and this
 * class is the tape measure that keeps the chalk line honest.
 */
final class Baseline
{
    /**
     * Count the ignored errors in the baseline file at $path.
     */
    public static function countFile(string $path): int
    {
        if (!is_file($path)) {
            throw BaselineNotFoundException::forPath($path);
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new BaselineException('could not read baseline file: ' . $path);
        }

        return self::countContents($contents, $path);
    }

    /**
     * Count the ignored errors in raw baseline contents, as read from disk
     * or from `git show <ref>:<path>`. $label names the source in errors.
     */
    public static function countContents(string $contents, string $label): int
    {
        $decoded = self::decode($contents, $label);

        $errors = $decoded['parameters']['ignoreErrors'] ?? [];
        if (!is_array($errors)) {
            throw new BaselineException($label . ': parameters.ignoreErrors must be a list of errors.');
        }

        $total = 0;
        foreach ($errors as $entry) {
            if (is_array($entry) && isset($entry['count']) && is_int($entry['count'])) {
                $total += $entry['count'];
            } else {
                // A plain message, or an entry without a count: one error.
                $total += 1;
            }
        }

        return $total;
    }

    /**
     * Count the ignored errors in $path as it was committed at git ref $ref.
     *
     * $path is relative to the repository root, exactly as `git show` reads
     * it. When $cwd is null, the repository is expected in the current
     * working directory; pass it explicitly when the process has chdir()ed,
     * because on a thread-safe (ZTS) PHP the child never sees a chdir() done
     * in this process.
     */
    public static function countAtRef(string $path, string $ref, ?string $cwd = null): int
    {
        return self::countContents(self::gitShow($ref, $path, $cwd), $ref . ':' . $path);
    }

    /**
     * Require the app to have opted in to a PHPStan baseline.
     *
     * A baseline is only for apps adopting Pinstripe late, and they say so
     * in their composer.json: "extra": { "pinstripe": { "legacy": true } }.
     * The flag must be boolean true; the string "true" does not count.
     */
    public static function requireLegacyFlag(string $composerJsonPath): void
    {
        if (!is_file($composerJsonPath)) {
            throw new BaselineException(
                'no composer.json at ' . $composerJsonPath
                . '; run pinstripe-baseline from the app root so it can find the legacy flag.'
            );
        }

        $contents = file_get_contents($composerJsonPath);
        if ($contents === false) {
            throw new BaselineException(
                'no composer.json at ' . $composerJsonPath
                . '; run pinstripe-baseline from the app root so it can find the legacy flag.'
            );
        }

        $decoded = json_decode($contents, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new BaselineException($composerJsonPath . ' is not valid JSON.');
        }

        $extra = is_array($decoded) ? ($decoded['extra'] ?? null) : null;
        $pinstripe = is_array($extra) ? ($extra['pinstripe'] ?? null) : null;
        if (!is_array($pinstripe) || ($pinstripe['legacy'] ?? null) !== true) {
            throw new BaselineException(
                $composerJsonPath
                . ': a baseline is only for apps adopting Pinstripe late.'
                . ' Add "extra": { "pinstripe": { "legacy": true } } to composer.json to opt in;'
                . ' new apps never set it.'
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function decode(string $contents, string $label): array
    {
        if (str_starts_with(ltrim($contents), '<?php')) {
            return self::requireContents($contents, $label);
        }

        try {
            $decoded = Neon::decode($contents);
        } catch (NeonException $exception) {
            throw new BaselineException($label . ': invalid NEON: ' . $exception->getMessage());
        }

        if (!is_array($decoded)) {
            throw new BaselineException(
                $label . ': expected an array of parameters, got ' . get_debug_type($decoded) . '.'
            );
        }

        return $decoded;
    }

    /**
     * Require the PHP-format baseline from a temporary file.
     *
     * @return array<string, mixed>
     */
    private static function requireContents(string $contents, string $label): array
    {
        $temporary = tempnam(sys_get_temp_dir(), 'pinstripe-baseline-');
        if ($temporary === false) {
            throw new BaselineException($label . ': could not create a temporary file.');
        }

        if (file_put_contents($temporary, $contents) === false) {
            unlink($temporary);

            throw new BaselineException($label . ': could not write the temporary file.');
        }

        try {
            try {
                $decoded = require $temporary;
            } catch (\ParseError $exception) {
                throw new BaselineException($label . ': invalid PHP: ' . $exception->getMessage());
            }
        } finally {
            unlink($temporary);
        }

        if (!is_array($decoded)) {
            throw new BaselineException($label . ': the PHP baseline must return an array of parameters.');
        }

        return $decoded;
    }

    /**
     * Run `git show <ref>:<path>` without a shell, on every OS, in $cwd.
     *
     * The directory always goes to proc_open as its own argument: on a
     * thread-safe (ZTS) PHP a chdir() in this process never reaches the
     * child, so inheriting the working directory is not an option.
     */
    private static function gitShow(string $ref, string $path, ?string $cwd = null): string
    {
        $cwd ??= getcwd();
        if ($cwd === false) {
            throw new BaselineException("could not determine the working directory for git show {$ref}:{$path}.");
        }

        $process = proc_open(
            ['git', 'show', $ref . ':' . $path],
            [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            $cwd
        );

        if (!is_resource($process)) {
            throw new BaselineException("could not run git show for {$ref}:{$path}.");
        }

        $stdout = stream_get_contents($pipes[1]) ?: '';
        $stderr = stream_get_contents($pipes[2]) ?: '';
        fclose($pipes[1]);
        fclose($pipes[2]);

        $exit = proc_close($process);

        if ($exit !== 0) {
            $reason = trim($stderr);

            throw new BaselineException(
                "could not read {$path} at {$ref}" . ($reason !== '' ? ': ' . $reason : '.')
            );
        }

        return $stdout;
    }
}
