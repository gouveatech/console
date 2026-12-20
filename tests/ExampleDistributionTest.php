<?php

declare(strict_types=1);

namespace GouveaTech\Console\Tests;

use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ExampleDistributionTest extends TestCase
{
    public function testExamplesLoadTheConsumerAutoloaderFromComposerVendorLayout(): void
    {
        $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gouveatech-console-dist-' . bin2hex(random_bytes(12));
        self::assertTrue(mkdir($root, 0700), 'Could not create the isolated distribution fixture.');

        $vendor = $root . DIRECTORY_SEPARATOR . 'vendor';
        $package = $vendor . DIRECTORY_SEPARATOR . 'gouveatech';
        $console = $package . DIRECTORY_SEPARATOR . 'console';
        $examples = $console . DIRECTORY_SEPARATOR . 'examples';

        try {
            self::assertTrue(mkdir($vendor, 0700));
            self::assertTrue(mkdir($package, 0700));
            self::assertTrue(mkdir($console, 0700));
            self::assertTrue(mkdir($examples, 0700));

            $consumerAutoload = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
            self::assertNotFalse(file_put_contents(
                $vendor . DIRECTORY_SEPARATOR . 'autoload.php',
                '<?php require ' . var_export($consumerAutoload, true) . ';',
            ));
            foreach (['autoload.php', 'basic.php', 'json.php'] as $file) {
                self::assertTrue(copy(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'examples' . DIRECTORY_SEPARATOR . $file, $examples . DIRECTORY_SEPARATOR . $file));
            }

            [$basicExit, $basicOutput, $basicError] = $this->runPhp([$examples . DIRECTORY_SEPARATOR . 'basic.php', 'greet', 'Ada'], $root);
            self::assertSame(0, $basicExit, $basicError);
            self::assertStringContainsString('Hello, Ada!', $basicOutput);
            self::assertSame('', $basicError);

            [$jsonExit, $jsonOutput, $jsonError] = $this->runPhp([$examples . DIRECTORY_SEPARATOR . 'json.php'], $root);
            self::assertSame(0, $jsonExit, $jsonError);
            self::assertSame('', $jsonError);
            $payload = json_decode(trim($jsonOutput), true, 16, JSON_THROW_ON_ERROR);
            if (!is_array($payload)) {
                throw new RuntimeException('The JSON example did not return an object.');
            }
            self::assertTrue(($payload['ok'] ?? null) === true);
            self::assertSame(0, $payload['exit_code'] ?? null);
        } finally {
            foreach (['autoload.php', 'basic.php', 'json.php'] as $file) {
                $path = $examples . DIRECTORY_SEPARATOR . $file;
                if (is_file($path)) {
                    unlink($path);
                }
            }
            $rootAutoload = $vendor . DIRECTORY_SEPARATOR . 'autoload.php';
            if (is_file($rootAutoload)) {
                unlink($rootAutoload);
            }
            foreach ([$examples, $console, $package, $vendor, $root] as $directory) {
                if (is_dir($directory)) {
                    rmdir($directory);
                }
            }
        }
    }

    /**
     * @param list<string> $arguments
     * @return array{int, string, string}
     */
    private function runPhp(array $arguments, string $workingDirectory): array
    {
        $process = proc_open(
            [PHP_BINARY, ...$arguments],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $workingDirectory,
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start a Composer-installed example process.');
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $stdout === false ? '' : $stdout, $stderr === false ? '' : $stderr];
    }
}
