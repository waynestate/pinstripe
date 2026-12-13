<?php

declare(strict_types=1);

namespace WayneState\Pinstripe\Tests;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use WayneState\Pinstripe\CleanEnv;

/**
 * CleanEnv keeps PHPStan's DI container cache free of secrets.
 *
 * PHPStan 2.3.7 compiles the whole process environment into the
 * Container_*.php files it writes under its tmpDir, and no config option,
 * CLI flag or env var turns that off. The unit test pins down the name
 * rules; the end to end test proves a token exported by the developer
 * never reaches the cache when PHPStan runs through pinstripe-phpstan.
 */
final class CleanEnvTest extends TestCase
{
    private string $temp = '';

    protected function tearDown(): void
    {
        if ($this->temp !== '' && is_dir($this->temp)) {
            $this->removeDirectory($this->temp);
        }

        $this->temp = '';
    }

    public function testFilterDropsSecretNamesAndKeepsEverythingElse(): void
    {
        $dropped = [
            'PARITY_GITLAB_TOKEN' => 'parity-fake-token',
            'GITLAB_TOKEN' => 'gitlab-fake-token',
            'COMPOSER_AUTH' => '{"http-basic": {"git.wayne.edu": ["user", "fake"]}}',
            'DB_PASSWORD' => 'fake-db-password',
            'APP_KEY' => 'fake-app-key',
            'AWS_SECRET_ACCESS_KEY' => 'fake-aws-secret-access-key',
            'OAUTH_CLIENT_SECRET' => 'fake-oauth-client-secret',
            'my_private_thing' => 'fake-private-thing',
            'Some_Api_Key' => 'fake-some-api-key',
            // MONKEY ends with KEY, so the rule drops it: a bare KEY
            // suffix is where API keys like APP_KEY hide.
            'MONKEY' => 'fake-monkey',
        ];

        $kept = [
            'PATH' => 'C:\\fake\\bin;C:\\fake\\more',
            'HOME' => 'C:\\Users\\fake',
            'TMPDIR' => 'C:\\fake\\tmp',
            'APPDATA' => 'C:\\fake\\appdata',
            'SYSTEMROOT' => 'C:\\Windows',
            'COMPOSER_HOME' => 'C:\\fake\\composer',
            'XDEBUG_MODE' => 'coverage',
            'PHP_INI_SCAN_DIR' => 'C:\\fake\\ini',
            // MONKEY_BUSINESS neither ends with KEY nor contains _KEY,
            // so the monkey business is allowed to stay.
            'MONKEY_BUSINESS' => 'fake-monkey-business',
        ];

        $env = [];
        foreach ($dropped as $name => $value) {
            $env[$name] = $value;
        }

        foreach ($kept as $name => $value) {
            $env[$name] = $value;
        }

        $filtered = CleanEnv::filter($env);

        $expected = [];
        foreach ($env as $name => $value) {
            if (array_key_exists($name, $kept)) {
                $expected[$name] = $value;
            }
        }

        // Order is kept, values are unchanged, nothing else survives.
        $this->assertSame($expected, $filtered);
    }

    public function testPhpstanCacheWrittenThroughPinstripePhpstanHoldsNoToken(): void
    {
        $this->temp = sys_get_temp_dir() . '/pinstripe-phpstan-test-' . bin2hex(random_bytes(8));
        $cache = $this->temp . '/cache';
        $this->assertDirectoryDoesNotExist($this->temp);
        $this->assertDirectoryDoesNotExist($cache);
        $this->assertTrue(mkdir($this->temp, 0777, true), 'could not create the temp dir');

        $file = $this->temp . '/tiny.php';
        $neon = $this->temp . '/phpstan.neon';

        file_put_contents($file, <<<'PHP'
<?php

declare(strict_types=1);

function pinstripeCleanEnvTiny(): int
{
    return 42;
}
PHP
            . "\n");

        // Forward slashes keep the NEON file valid on every OS.
        $slash = static fn (string $path): string => str_replace('\\', '/', $path);

        file_put_contents($neon, <<<NEON
parameters:
    tmpDir: "{$slash($cache)}"
    level: 0
    paths:
        - "{$slash($file)}"
NEON
        );

        $command = [
            PHP_BINARY,
            dirname(__DIR__) . '/bin/pinstripe-phpstan',
            'analyse',
            '--no-progress',
            '-c',
            $neon,
        ];

        // The developer's exported token goes in; the wrapper must keep
        // it out of the child process.
        $env = getenv();
        $env['PARITY_GITLAB_TOKEN'] = 'pinstripe-fake-token-4242';

        // The package's own vendor carries Larastan (require-dev), which the
        // extension installer loads for every PHPStan run. Larastan boots
        // from a Laravel app in the working directory, so run from the
        // laravel fixture, which carries a minimal bootstrap/app.php.
        $process = proc_open(
            $command,
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            $this->root() . '/tests/fixtures/laravel',
            $env
        );
        $this->assertIsResource($process);

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);

        $this->assertSame(
            0,
            $exit,
            'pinstripe-phpstan should run PHPStan clean. stdout: ' . (string) $stdout . ' stderr: ' . (string) $stderr
        );

        $tokenSeenIn = [];
        $containers = 0;

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($cache, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $item) {
            $this->assertTrue($item->isFile(), $item->getPathname() . ' should be a file');

            $contents = (string) file_get_contents($item->getPathname());

            if (str_contains($contents, 'pinstripe-fake-token-4242')) {
                $tokenSeenIn[] = $item->getPathname();
            }

            if (str_starts_with($item->getFilename(), 'Container_') && str_ends_with($item->getFilename(), '.php')) {
                $containers++;
            }
        }

        $this->assertSame([], $tokenSeenIn, 'the fake token must not reach the PHPStan cache');
        $this->assertGreaterThan(0, $containers, 'at least one Container_*.php should have been written, so the check is not empty');
    }

    private function root(): string
    {
        return dirname(__DIR__);
    }

    /**
     * Remove a directory tree built inside the test's own temp dir.
     */
    private function removeDirectory(string $dir): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($dir);
    }
}
