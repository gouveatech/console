<?php

declare(strict_types=1);

namespace GouveaTech\Console\Tests;

use GouveaTech\Console\Application;
use GouveaTech\Console\ArgumentDefinition;
use GouveaTech\Console\BufferedOutput;
use GouveaTech\Console\CommandDefinition;
use GouveaTech\Console\CommandInterface;
use GouveaTech\Console\CommandRegistry;
use GouveaTech\Console\Core\ConsoleServiceProvider;
use GouveaTech\Console\ExitCode;
use GouveaTech\Console\InputInterface;
use GouveaTech\Console\OptionDefinition;
use GouveaTech\Console\OutputChannel;
use GouveaTech\Console\OutputInterface;
use GouveaTech\Console\StreamPrompt;
use GouveaTech\Console\TextSanitizer;
use GouveaTech\Console\ValueType;
use GouveaTech\Core\Application\Application as CoreApplication;
use GouveaTech\Core\Container\Lifetime;
use GouveaTech\Core\Lifecycle\WorkUnitType;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class FailingOutput implements OutputInterface
{
    public function write(string $text, OutputChannel $channel = OutputChannel::STDOUT): void
    {
        throw new RuntimeException('simulated closed output');
    }

    public function writeLine(string $text = '', OutputChannel $channel = OutputChannel::STDOUT): void
    {
        throw new RuntimeException('simulated closed output');
    }

    public function supportsAnsi(): bool
    {
        return true;
    }
}

final class EchoCommand implements CommandInterface
{
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeLine(json_encode([$input->arguments(), $input->options()], JSON_INVALID_UTF8_SUBSTITUTE) ?: '');

        return 0;
    }
}

final class IdentityScopedCommand implements CommandInterface
{
    public function __construct(private readonly IdentityMarker $marker)
    {
    }

    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeLine((string) $this->marker->number);

        return 0;
    }
}

final class IdentityMarker
{
    public static int $created = 0;
    public readonly int $number;

    public function __construct()
    {
        $this->number = ++self::$created;
    }
}

/** Regressions for the independent audit GT-FRAMEWORK-011-REAUDIT-001. */
final class AuditRegressionTest extends TestCase
{
    /**
     * @param list<OptionDefinition> $options
     * @param list<ArgumentDefinition> $arguments
     */
    private function app(array $options = [], array $arguments = []): Application
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDefinition('t', 'd', $arguments, $options), static fn (): CommandInterface => new EchoCommand());

        return new Application($registry, '1.0');
    }

    /**
     * @param list<string> $tokens
     * @return array{int, string}
     */
    private function dispatch(Application $application, array $tokens): array
    {
        $output = new BufferedOutput();
        $code = $application->runArguments($tokens, $output);
        $text = '';
        foreach ($output->messages() as $message) {
            $text .= $message['text'];
        }

        return [$code, $text];
    }

    public function testAnOptionCalledNoSomethingIsUsableAndDoesNotNeedAPositiveTwin(): void
    {
        [$code, $text] = $this->dispatch($this->app([new OptionDefinition('no-cache', ValueType::BOOLEAN)]), ['t', '--no-cache']);

        self::assertSame(0, $code);
        self::assertStringContainsString('"no-cache":true', $text);
    }

    public function testANoOptionThatCollidesWithTheNegatedFormOfABooleanIsRejectedAtDefinition(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CommandDefinition('t', '', [], [new OptionDefinition('cache', ValueType::BOOLEAN), new OptionDefinition('no-cache', ValueType::BOOLEAN)]);
    }

    public function testNamesAndShortcutsOwnedByGlobalOptionsCannotBeDeclaredBecauseTheyWouldBeSilentlyShadowed(): void
    {
        foreach (['help', 'version', 'json', 'no-ansi'] as $name) {
            try {
                new CommandDefinition('t', '', [], [new OptionDefinition($name, ValueType::BOOLEAN)]);
                self::fail("Reserved option --{$name} was accepted.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->expectException(InvalidArgumentException::class);
        new CommandDefinition('t', '', [], [new OptionDefinition('host', ValueType::STRING, 'h')]);
    }

    public function testDigitShortcutsAreRejectedBecauseTheyAreAmbiguousWithNegativeNumbers(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new OptionDefinition('one', ValueType::BOOLEAN, '1');
    }

    public function testNegativeNumbersAndALoneDashAreValidValuesForShortAndLongOptions(): void
    {
        $application = $this->app([new OptionDefinition('count', ValueType::INTEGER, 'c'), new OptionDefinition('file', ValueType::STRING, 'f')]);

        [$code, $text] = $this->dispatch($application, ['t', '-c', '-5', '-f', '-']);
        self::assertSame(0, $code);
        self::assertStringContainsString('"count":-5', $text);
        self::assertStringContainsString('"file":"-"', $text);
        [$code] = $this->dispatch($application, ['t', '--file', '-']);
        self::assertSame(0, $code);
    }

    public function testAnOutputThatThrowsNeverEscapesAndYieldsAPredictableExitCode(): void
    {
        $application = $this->app();
        $failing = new FailingOutput();

        self::assertSame(ExitCode::SOFTWARE->value, $application->runArguments(['t'], $failing), 'success whose output was lost');
        self::assertSame(ExitCode::SOFTWARE->value, $application->runArguments(['t', '--json'], $failing));
        self::assertSame(ExitCode::USAGE->value, $application->runArguments(['unknown'], $failing), 'a usage error keeps its code');
        self::assertSame(ExitCode::SOFTWARE->value, $application->runArguments(['--version'], $failing));
    }

    public function testCommandWritingToABrokenOutputIsReportedAsAnInternalErrorNotAnException(): void
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDefinition('w'), static fn (): CommandInterface => new class implements CommandInterface {
            public function execute(InputInterface $input, OutputInterface $output): int
            {
                $output->writeLine('hello');

                return 0;
            }
        });

        self::assertSame(ExitCode::SOFTWARE->value, (new Application($registry))->runArguments(['w'], new FailingOutput()));
    }

    public function testHostileEscapeFloodsAreSanitizedInLinearTime(): void
    {
        $floods = [str_repeat("\x1B]a", 300_000), str_repeat("\x1B[", 300_000), str_repeat("\x1B]0;t\x07", 100_000), str_repeat("\x1B", 500_000)];
        foreach ($floods as $flood) {
            $start = microtime(true);
            $clean = TextSanitizer::clean($flood);
            self::assertLessThan(2.0, microtime(true) - $start, 'Sanitizing took quadratic time.');
            self::assertStringNotContainsString("\x1B", $clean);
        }
        self::assertSame('keep', TextSanitizer::clean("\x1B[31mke\x1B]0;title\x07ep\x1B[0m"));
    }

    public function testBidirectionalOverridesAndLineSeparatorsAreRemovedFromTerminalText(): void
    {
        self::assertSame('abcde', TextSanitizer::clean("a\u{202E}b\u{2066}c\u{2028}d\u{200F}e"));
        self::assertSame('Zażółć 日本語 🔐', TextSanitizer::clean('Zażółć 日本語 🔐'));
    }

    public function testInvalidUtf8AndEscapeBytesInArgumentsNeverReachTheTerminal(): void
    {
        [$code, $text] = $this->dispatch($this->app([], [new ArgumentDefinition('a')]), ['t', "\xFF\xFE\x1B[31mX\x9B"]);

        self::assertSame(0, $code);
        self::assertStringNotContainsString("\x1B", $text);
        self::assertTrue((bool) preg_match('//u', $text));
    }

    public function testHelpNeverContainsEscapeSequencesEvenWhenTheOutputAdvertisesAnsi(): void
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDefinition('t', "desc \x1B[31mred"), static fn (): CommandInterface => new EchoCommand());
        $application = new Application($registry);

        foreach ([['--help'], ['t', '--help']] as $tokens) {
            $output = new class implements OutputInterface {
                public string $buffer = '';

                public function write(string $text, OutputChannel $channel = OutputChannel::STDOUT): void
                {
                    $this->buffer .= $text;
                }

                public function writeLine(string $text = '', OutputChannel $channel = OutputChannel::STDOUT): void
                {
                    $this->buffer .= $text . "\n";
                }

                public function supportsAnsi(): bool
                {
                    return true;
                }
            };
            self::assertSame(0, $application->runArguments($tokens, $output));
            self::assertStringNotContainsString("\x1B", $output->buffer);
        }
    }

    public function testSecretsNeverAppearInUsageErrorsOrInternalErrors(): void
    {
        $secret = 'hunter2-SECRET';
        $application = $this->app([new OptionDefinition('token', ValueType::INTEGER, null, false, false, null, '', true)]);
        foreach ([["--token={$secret}"], ["--password={$secret}"], ["-{$secret}"], [$secret]] as $extra) {
            [, $text] = $this->dispatch($application, ['t', ...$extra]);
            self::assertStringNotContainsString($secret, $text);
        }
        $registry = new CommandRegistry();
        $registry->register(new CommandDefinition('boom'), static fn (): CommandInterface => new class implements CommandInterface {
            public function execute(InputInterface $input, OutputInterface $output): int
            {
                throw new RuntimeException('connect failed password=hunter2-SECRET');
            }
        });
        $output = new BufferedOutput();
        (new Application($registry))->runArguments(['boom', '--json'], $output);
        self::assertStringNotContainsString($secret, json_encode($output->messages(), JSON_THROW_ON_ERROR));
    }

    public function testAnOversizedPromptLineIsReadInBoundedChunks(): void
    {
        $stream = fopen('php://memory', 'r+');
        self::assertIsResource($stream);
        fwrite($stream, str_repeat('y', 100_000));
        rewind($stream);
        $prompt = new StreamPrompt($stream, new BufferedOutput(), true);

        self::assertFalse($prompt->confirm('Proceed?'));
        self::assertLessThan(100_000, ftell($stream), 'The prompt read the whole oversized line at once.');
    }

    public function testRepeatedRunsInOneProcessShareNoState(): void
    {
        $application = $this->app([new OptionDefinition('v', ValueType::BOOLEAN, 'v')]);
        $first = $this->dispatch($application, ['t', '-v']);
        $second = $this->dispatch($application, ['t']);

        self::assertStringContainsString('"v":true', $first[1]);
        self::assertStringContainsString('"v":false', $second[1]);
    }

    public function testCoreResolvesAFreshScopedCommandPerWorkUnitAndFailsSafelyOutsideAScope(): void
    {
        $registry = new CommandRegistry();
        $registry->registerService(new CommandDefinition('scoped:id'), IdentityScopedCommand::class);
        $core = new CoreApplication();
        $core->container()->bind(IdentityMarker::class, lifetime: Lifetime::SCOPED);
        $core->container()->bind(IdentityScopedCommand::class, lifetime: Lifetime::SCOPED);
        $core->registerProvider(new ConsoleServiceProvider($registry, 'test'));
        $core->boot();

        $ids = [];
        foreach ([1, 2] as $_) {
            $output = new BufferedOutput();
            $core->run(WorkUnitType::CLI_COMMAND, static function () use ($core, $output): int {
                $console = $core->container()->get(Application::class);
                self::assertInstanceOf(Application::class, $console);
                $code = $console->runArguments(['scoped:id'], $output);
                self::assertSame(0, $code);

                return $code;
            });
            $ids[] = trim($output->messages()[0]['text']);
        }
        self::assertNotSame($ids[0], $ids[1], 'Each work unit builds its own instance.');

        $console = $core->container()->get(Application::class);
        self::assertInstanceOf(Application::class, $console);
        $outside = new BufferedOutput();
        self::assertSame(ExitCode::FAILURE->value, $console->runArguments(['scoped:id'], $outside));
        self::assertStringContainsString('unavailable', $outside->messages()[0]['text']);
        $core->shutdown();
    }
}
