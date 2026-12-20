<?php

declare(strict_types=1);

namespace GouveaTech\Console;

use GouveaTech\Console\Exception\ConsoleException;
use LogicException;
use Throwable;

final class Application
{
    private readonly CommandResolverInterface $resolver;

    public function __construct(
        private readonly CommandRegistry $registry,
        private readonly string $version = 'dev',
        ?CommandResolverInterface $resolver = null,
        private readonly bool $debug = false,
    ) {
        $this->resolver = $resolver ?? new RegistryCommandResolver($registry);
    }

    /** @param array<mixed> $argv Full process argv, including the executable name. */
    public function run(array $argv, ?OutputInterface $output = null, ?PromptInterface $prompts = null): int
    {
        return $this->runArguments(array_slice($argv, 1), $output, $prompts);
    }

    /** @param array<mixed> $tokens Arguments after the executable name. */
    public function runArguments(array $tokens, ?OutputInterface $output = null, ?PromptInterface $prompts = null): int
    {
        $output ??= StreamOutput::fromProcess();
        $json = $this->hasFlagBeforeSeparator($tokens, '--json');
        $renderOutput = $json ? new BufferedOutput() : $output;

        try {
            $tokens = (new InputParser())->validate($tokens);
            $noAnsi = false;
            $versionRequested = false;
            $filtered = [];
            $optionsEnded = false;
            foreach ($tokens as $token) {
                if (!$optionsEnded && $token === '--') {
                    $optionsEnded = true;
                    $filtered[] = $token;
                    continue;
                }
                if (!$optionsEnded && $token === '--json') {
                    continue;
                }
                if (!$optionsEnded && $token === '--no-ansi') {
                    $noAnsi = true;
                    continue;
                }
                if (!$optionsEnded && $token === '--version') {
                    $versionRequested = true;
                    continue;
                }
                $filtered[] = $token;
            }
            if (!$json && $noAnsi) {
                $renderOutput = new AnsiDisabledOutput($output);
            }
            if ($versionRequested) {
                $payload = ['ok' => true, 'version' => $this->version];
                return $this->finish($renderOutput, $output, $json, $payload, ExitCode::SUCCESS->value, $this->version);
            }
            if ($filtered === [] || $filtered[0] === '--help' || $filtered[0] === '-h') {
                $help = $this->applicationHelp();
                return $this->finish($renderOutput, $output, $json, ['ok' => true, 'help' => $help], ExitCode::SUCCESS->value, $help);
            }
            $name = $filtered[0];
            $filtered = array_slice($filtered, 1);
            if (str_starts_with($name, '-')) {
                throw new CommandNotFoundException();
            }
            $definition = $this->registry->definition($name);
            if ($definition === null) {
                throw new CommandNotFoundException();
            }
            if ($this->hasFlagBeforeSeparator($filtered, '--help') || $this->hasFlagBeforeSeparator($filtered, '-h')) {
                $help = $this->commandHelp($definition);
                return $this->finish($renderOutput, $output, $json, ['ok' => true, 'help' => $help], ExitCode::SUCCESS->value, $help);
            }
            $effectivePrompts = $prompts;
            if ($effectivePrompts === null && !$json && defined('STDIN')) {
                $isInteractive = function_exists('stream_isatty') && stream_isatty(STDIN);
                $effectivePrompts = new StreamPrompt(STDIN, $renderOutput, $isInteractive);
            }
            $input = (new InputParser())->parse($definition, $filtered, $effectivePrompts);
            $command = $this->resolver->resolve($definition);
            $code = $command->execute($input, $renderOutput);
            if ($code < 0 || $code > 255) {
                throw new LogicException('The command returned an invalid exit code.');
            }
            $payload = ['ok' => $code === ExitCode::SUCCESS->value, 'exit_code' => $code, 'output' => $renderOutput instanceof BufferedOutput ? $renderOutput->messages() : []];
            return $this->finish($renderOutput, $output, $json, $payload, $code);
        } catch (ParsingException|CommandNotFoundException $exception) {
            $message = TextSanitizer::clean($exception->getMessage());
            return $this->finish($renderOutput, $output, $json, ['ok' => false, 'error' => ['code' => ExitCode::USAGE->value, 'message' => $message]], ExitCode::USAGE->value, $message, true);
        } catch (ConsoleException $exception) {
            $message = TextSanitizer::clean($exception->getMessage());
            return $this->finish($renderOutput, $output, $json, ['ok' => false, 'error' => ['code' => ExitCode::FAILURE->value, 'message' => $message]], ExitCode::FAILURE->value, $message, true);
        } catch (Throwable $exception) {
            $message = $this->debug ? TextSanitizer::clean($exception->getMessage()) : 'An internal error occurred.';
            return $this->finish($renderOutput, $output, $json, ['ok' => false, 'error' => ['code' => ExitCode::SOFTWARE->value, 'message' => $message]], ExitCode::SOFTWARE->value, $message, true);
        }
    }

    /** @param array<string, mixed> $payload */
    private function finish(OutputInterface $renderOutput, OutputInterface $destination, bool $json, array $payload, int $code, ?string $human = null, bool $error = false): int
    {
        try {
            if ($json) {
                if ($renderOutput instanceof BufferedOutput && isset($payload['output'])) {
                    $payload['output'] = $renderOutput->messages();
                }
                $destination->writeLine(OutputFormatter::json($payload));
            } elseif ($human !== null) {
                $destination->writeLine($human, $error ? OutputChannel::STDERR : OutputChannel::STDOUT);
            }
        } catch (Throwable) {
            // The destination cannot be written. Never let that escape as an uncaught exception: report the
            // command's own failure code, or a software error if the command had succeeded.
            return $code === ExitCode::SUCCESS->value ? ExitCode::SOFTWARE->value : $code;
        }
        return $code;
    }

    private function applicationHelp(): string
    {
        $title = 'Available commands';
        $definitions = $this->registry->definitions();
        usort($definitions, static fn (CommandDefinition $left, CommandDefinition $right): int => strcmp($left->name, $right->name));
        $rows = [];
        foreach ($definitions as $definition) {
            $rows[] = [$definition->name, $definition->description];
        }
        return $title . PHP_EOL . ($rows === [] ? '(none)' : OutputFormatter::table(['Command', 'Description'], $rows)) . PHP_EOL . PHP_EOL . 'Use <command> --help for command details.';
    }

    private function commandHelp(CommandDefinition $definition): string
    {
        $title = $definition->name;
        $parts = [$title, TextSanitizer::clean($definition->description)];
        $usage = 'Usage: ' . $definition->name;
        foreach ($definition->arguments() as $argument) {
            $usage .= $argument->required ? ' <' . $argument->name . '>' : ' [' . $argument->name . ']';
        }
        if ($definition->options() !== []) {
            $usage .= ' [options]';
        }
        $parts[] = $usage;
        if ($definition->arguments() !== []) {
            $rows = [];
            foreach ($definition->arguments() as $argument) {
                $rows[] = [$argument->name, $argument->required ? 'required' : 'optional', $argument->description];
            }
            $parts[] = 'Arguments:' . PHP_EOL . OutputFormatter::table(['Name', 'Required', 'Description'], $rows);
        }
        if ($definition->options() !== []) {
            $rows = [];
            foreach ($definition->options() as $option) {
                $label = ($option->shortcut === null ? '' : '-' . $option->shortcut . ', ') . '--' . $option->name;
                $rows[] = [$label, $option->type->value, $option->description];
            }
            $parts[] = 'Options:' . PHP_EOL . OutputFormatter::table(['Name', 'Type', 'Description'], $rows);
        }
        $parts[] = 'Global options: --help, --version, --json, --no-ansi';
        return implode(PHP_EOL . PHP_EOL, array_filter($parts, static fn (string $part): bool => $part !== ''));
    }

    /** @param array<mixed> $tokens */
    private function hasFlagBeforeSeparator(array $tokens, string $flag): bool
    {
        foreach ($tokens as $token) {
            if ($token === '--') {
                return false;
            }
            if ($token === $flag) {
                return true;
            }
        }
        return false;
    }
}
