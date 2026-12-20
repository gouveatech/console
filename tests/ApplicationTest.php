<?php

declare(strict_types=1);

namespace GouveaTech\Console\Tests;

use GouveaTech\Console\Application;
use GouveaTech\Console\ArgumentDefinition;
use GouveaTech\Console\BufferedOutput;
use GouveaTech\Console\CommandDefinition;
use GouveaTech\Console\CommandInterface;
use GouveaTech\Console\CommandRegistry;
use GouveaTech\Console\ExitCode;
use GouveaTech\Console\InputInterface;
use GouveaTech\Console\OptionDefinition;
use GouveaTech\Console\OutputFormatter;
use GouveaTech\Console\OutputInterface;
use GouveaTech\Console\StreamPrompt;
use GouveaTech\Console\PromptInterface;
use GouveaTech\Console\OutputChannel;
use GouveaTech\Console\TextSanitizer;
use GouveaTech\Console\ValueType;
use GouveaTech\Console\Exception\ConsoleException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ApplicationTest extends TestCase
{
    public function testHelpAndVersionAreAvailableWithoutDispatchingACommand(): void
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDefinition('user:list', 'List users.'), static fn (): CommandInterface => new OutputCommand());
        $application = new Application($registry, '0.1.0');
        $help = new BufferedOutput();
        $version = new BufferedOutput();

        self::assertSame(0, $application->runArguments(['--help'], $help));
        self::assertStringContainsString('user:list', implode('', array_column($help->messages(), 'text')));
        self::assertSame(0, $application->runArguments(['--version'], $version));
        self::assertStringContainsString('0.1.0', implode('', array_column($version->messages(), 'text')));
    }

    public function testDispatchesCommandAndReturnsItsExitCode(): void
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDefinition('hello', '', [new ArgumentDefinition('name')]), static fn (): CommandInterface => new OutputCommand());
        $output = new BufferedOutput();

        self::assertSame(7, (new Application($registry))->runArguments(['hello', 'Ada'], $output));
        self::assertSame('command completed', trim($output->messages()[0]['text']));
    }

    public function testJsonOutputIsOneValidDocumentForSuccessAndFailure(): void
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDefinition('hello'), static fn (): CommandInterface => new OutputCommand());
        $application = new Application($registry);
        $success = new BufferedOutput();
        $failure = new BufferedOutput();

        self::assertSame(7, $application->runArguments(['--json', 'hello'], $success));
        $successPayload = json_decode($success->messages()[0]['text'], true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($successPayload)) {
            self::fail('JSON success must decode to an object.');
        }
        self::assertSame(7, $successPayload['exit_code']);
        $successMessages = $successPayload['output'] ?? null;
        if (!is_array($successMessages) || !isset($successMessages[0]) || !is_array($successMessages[0])) {
            self::fail('JSON success must include a structured output message.');
        }
        self::assertSame('stdout', $successMessages[0]['channel'] ?? null);
        self::assertSame(64, $application->runArguments(['--json', 'unknown'], $failure));
        $failurePayload = json_decode($failure->messages()[0]['text'], true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($failurePayload)) {
            self::fail('JSON failure must decode to an object.');
        }
        self::assertFalse($failurePayload['ok']);
        $failureError = $failurePayload['error'] ?? null;
        if (!is_array($failureError)) {
            self::fail('JSON failure must include a structured error.');
        }
        self::assertSame(64, $failureError['code'] ?? null);
    }

    public function testSensitiveValuesAreAvailableOnlyThroughNamedAccessorsAndRedactedFromIntrospection(): void
    {
        $definition = new CommandDefinition('login', '', [], [new OptionDefinition('token', sensitive: true)]);
        $input = (new \GouveaTech\Console\InputParser())->parse($definition, ['--token', 'secret-value']);

        self::assertSame('secret-value', $input->option('token'));
        self::assertSame('[REDACTED]', $input->options()['token']);
    }

    public function testSensitiveValueSurvivesPromptInjectionAndSensitiveArgumentsAreRedacted(): void
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDefinition('login', '', [new ArgumentDefinition('account', sensitive: true)], [
            new OptionDefinition('token', sensitive: true),
        ]), static fn (): CommandInterface => new SensitiveEchoCommand());
        $output = new BufferedOutput();
        $prompts = new AcceptingPrompt();

        self::assertSame(0, (new Application($registry))->runArguments(['login', 'private-account', '--token', 'private-token'], $output, $prompts));
        self::assertSame('[REDACTED]|[REDACTED]|yes', trim($output->messages()[0]['text']));
    }

    public function testStreamOutputRemovesAnsiAndControlBytes(): void
    {
        $stdout = fopen('php://temp', 'r+');
        $stderr = fopen('php://temp', 'r+');
        self::assertIsResource($stdout);
        self::assertIsResource($stderr);
        $output = new \GouveaTech\Console\StreamOutput($stdout, $stderr, false);
        $output->writeLine("plain\x1b[2J\x00text");
        rewind($stdout);

        self::assertSame('plaintext' . PHP_EOL, stream_get_contents($stdout));
    }

    public function testInterleavedFibersKeepParsedValuesIsolated(): void
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDefinition('pause', '', [new ArgumentDefinition('value')]), static fn (): CommandInterface => new SuspendingCommand());
        $application = new Application($registry);
        $firstOutput = new BufferedOutput();
        $secondOutput = new BufferedOutput();
        $first = new \Fiber(static fn (): int => $application->runArguments(['pause', 'first'], $firstOutput));
        $second = new \Fiber(static fn (): int => $application->runArguments(['pause', 'second'], $secondOutput));

        self::assertSame('first', $first->start());
        self::assertSame('second', $second->start());
        $second->resume();
        $first->resume();
        self::assertSame(0, $first->getReturn());
        self::assertSame(0, $second->getReturn());
        self::assertSame('first', trim($firstOutput->messages()[0]['text']));
        self::assertSame('second', trim($secondOutput->messages()[0]['text']));
    }

    public function testUnexpectedCommandExceptionsAreSanitized(): void
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDefinition('explode'), static fn (): CommandInterface => new ExplodingCommand());
        $output = new BufferedOutput();

        self::assertSame(70, (new Application($registry))->runArguments(['explode'], $output));
        self::assertStringContainsString('An internal error occurred.', $output->messages()[0]['text']);
        self::assertStringNotContainsString('private-secret', $output->messages()[0]['text']);
    }

    public function testKnownSafeErrorsAndInvalidExitCodesHavePredictableStatus(): void
    {
        $known = new CommandRegistry();
        $known->register(new CommandDefinition('fail'), static fn (): CommandInterface => new SafeFailureCommand());
        $badCode = new CommandRegistry();
        $badCode->register(new CommandDefinition('bad-code'), static fn (): CommandInterface => new BadExitCodeCommand());

        self::assertSame(1, (new Application($known))->runArguments(['fail'], new BufferedOutput()));
        self::assertSame(70, (new Application($badCode))->runArguments(['bad-code'], new BufferedOutput()));
    }

    public function testAnsiAndInvalidUtf8AreRemovedFromTerminalText(): void
    {
        $safe = TextSanitizer::clean("ok\x1b[31mRED\x1b[0m\x00\xff\rline");

        self::assertSame("okRED?line", $safe);
        self::assertSame('café € 😀', TextSanitizer::clean("café € 😀\u{009B}"));
        self::assertSame('{"value":"x"}', OutputFormatter::json(['value' => "x\x1b[2J"]));
    }

    public function testUnknownCommandDoesNotEchoUntrustedCommandToken(): void
    {
        $output = new BufferedOutput();

        self::assertSame(64, (new Application(new CommandRegistry()))->runArguments(['credential-value-as-command'], $output));
        self::assertStringNotContainsString('credential-value-as-command', $output->messages()[0]['text']);
    }

    public function testGlobalFlagsDoNotConsumeValuesAfterArgumentSeparator(): void
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDefinition('echo', '', [new ArgumentDefinition('value')]), static fn (): CommandInterface => new EchoArgumentCommand());
        $application = new Application($registry);
        $json = new BufferedOutput();
        $version = new BufferedOutput();

        self::assertSame(0, $application->runArguments(['echo', '--', '--json'], $json));
        self::assertSame('--json' . "\n", $json->messages()[0]['text']);
        self::assertSame(0, $application->runArguments(['echo', '--', '--version'], $version));
        self::assertSame('--version' . "\n", $version->messages()[0]['text']);
    }

    public function testNoAnsiFlagDisablesAnsiCapabilityForTheCommand(): void
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDefinition('color'), static fn (): CommandInterface => new AnsiProbeCommand());
        $output = new AlwaysAnsiOutput();

        self::assertSame(0, (new Application($registry))->runArguments(['--no-ansi', 'color'], $output));
        self::assertSame('plain' . PHP_EOL, $output->messages[0]);
    }

    public function testOutputFormattingProducesPlainListsAndTables(): void
    {
        self::assertSame('- a' . PHP_EOL . '- b', OutputFormatter::list(['a', 'b']));
        self::assertStringContainsString('Name', OutputFormatter::table(['Name'], [['Ada']]));
    }

    public function testNonInteractiveConfirmationDefaultsToNoAndSecretPromptFailsClosed(): void
    {
        $stream = fopen('php://temp', 'r+');
        self::assertIsResource($stream);
        $prompt = new StreamPrompt($stream, new BufferedOutput(), false);

        self::assertFalse($prompt->confirm('Proceed?', true));
        $this->expectException(ConsoleException::class);
        $prompt->readSecret('Password:');
    }

    public function testRegistryFreezePreventsMutation(): void
    {
        $registry = (new CommandRegistry())->freeze();

        $this->expectException(\LogicException::class);
        $registry->register(new CommandDefinition('later'), static fn (): CommandInterface => new OutputCommand());
    }
}

final class OutputCommand implements CommandInterface
{
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeLine('command completed');
        return 7;
    }
}

final class ExplodingCommand implements CommandInterface
{
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        throw new RuntimeException('private-secret and path details');
    }
}

final class SafeFailureCommand implements CommandInterface
{
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        throw new ConsoleException('A safe user-facing failure.');
    }
}

final class BadExitCodeCommand implements CommandInterface
{
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        return 300;
    }
}

final class SensitiveEchoCommand implements CommandInterface
{
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($input->option('token') !== 'private-token' || $input->argument('account') !== 'private-account') {
            return 1;
        }
        $account = $input->arguments()['account'] ?? null;
        $token = $input->options()['token'] ?? null;
        if (!is_string($account) || !is_string($token)) {
            return 1;
        }
        $output->writeLine(implode('|', [
            $account,
            $token,
            $input->confirm('Continue?', true) ? 'yes' : 'no',
        ]));
        return 0;
    }
}

final class AcceptingPrompt implements PromptInterface
{
    public function isInteractive(): bool
    {
        return true;
    }

    public function confirm(string $question, bool $default = false): bool
    {
        return true;
    }

    public function readSecret(string $prompt): string
    {
        return 'fixture-secret';
    }
}

final class SuspendingCommand implements CommandInterface
{
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $value = $input->argument('value');
        \Fiber::suspend($value);
        $output->writeLine(is_string($value) ? $value : 'invalid');
        return 0;
    }
}

final class AnsiProbeCommand implements CommandInterface
{
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeLine($output->supportsAnsi() ? 'ansi' : 'plain');
        return 0;
    }
}

final class EchoArgumentCommand implements CommandInterface
{
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $value = $input->argument('value');
        $output->writeLine(is_string($value) ? $value : 'invalid');
        return 0;
    }
}

final class AlwaysAnsiOutput implements OutputInterface
{
    /** @var list<string> */
    public array $messages = [];

    public function write(string $text, OutputChannel $channel = OutputChannel::STDOUT): void
    {
        $this->messages[] = $text;
    }

    public function writeLine(string $text = '', OutputChannel $channel = OutputChannel::STDOUT): void
    {
        $this->messages[] = $text . PHP_EOL;
    }

    public function supportsAnsi(): bool
    {
        return true;
    }
}
