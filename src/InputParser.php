<?php

declare(strict_types=1);

namespace GouveaTech\Console;

final class InputParser
{
    private const MAX_TOKENS = 256;
    private const MAX_TOKEN_BYTES = 16384;
    private const MAX_TOTAL_BYTES = 1048576;

    /** @param array<mixed> $tokens */
    public function parse(CommandDefinition $definition, array $tokens, ?PromptInterface $prompts = null): ParsedInput
    {
        $tokens = $this->validate($tokens);
        $argumentValues = [];
        $optionValues = [];
        $seenOptions = [];
        foreach ($definition->options() as $option) {
            if (!$option->required && $option->default !== null) {
                $optionValues[$option->name] = $option->default;
            } elseif ($option->type === ValueType::BOOLEAN && !$option->required) {
                $optionValues[$option->name] = false;
            } elseif ($option->repeatable && !$option->required) {
                $optionValues[$option->name] = [];
            }
        }

        $positionals = [];
        $optionsEnded = false;
        for ($index = 0, $count = count($tokens); $index < $count; $index++) {
            $token = $tokens[$index];
            if (!$optionsEnded && $token === '--') {
                $optionsEnded = true;
                continue;
            }
            if (!$optionsEnded && str_starts_with($token, '--')) {
                $this->parseLongOption($definition, $token, $tokens, $index, $optionValues, $seenOptions);
                continue;
            }
            if (!$optionsEnded && str_starts_with($token, '-') && $token !== '-') {
                $this->parseShortOption($definition, $token, $tokens, $index, $optionValues, $seenOptions);
                continue;
            }
            $positionals[] = $token;
        }

        $arguments = $definition->arguments();
        if (count($positionals) > count($arguments)) {
            throw new ParsingException('Too many positional arguments were supplied.');
        }
        foreach ($arguments as $index => $argument) {
            if (array_key_exists($index, $positionals)) {
                $argumentValues[$argument->name] = ValueCaster::cast($positionals[$index], $argument->type, "Argument '{$argument->name}'");
            } elseif ($argument->required) {
                throw new ParsingException("Argument '{$argument->name}' is required.");
            } else {
                $argumentValues[$argument->name] = $argument->default;
            }
        }
        foreach ($definition->options() as $option) {
            if ($option->required && !array_key_exists($option->name, $optionValues)) {
                throw new ParsingException("Option '--{$option->name}' is required.");
            }
        }
        return new ParsedInput($definition, $argumentValues, $optionValues, $prompts);
    }

    /**
     * @param list<string> $tokens
     * @param array<string, mixed> $values
     * @param array<string, bool> $seen
     */
    private function parseLongOption(CommandDefinition $definition, string $token, array $tokens, int &$index, array &$values, array &$seen): void
    {
        $pair = explode('=', substr($token, 2), 2);
        $name = $pair[0];
        $option = $definition->option($name);
        $negated = false;
        if ($option === null && str_starts_with($name, 'no-')) {
            $negated = true;
            $option = $definition->option(substr($name, 3));
        }
        if ($option === null) {
            throw new ParsingException("Unknown option '--{$name}'.");
        }
        if ($negated && $option->type !== ValueType::BOOLEAN) {
            throw new ParsingException("Option '--{$name}' cannot use the no- form.");
        }
        $hasInline = count($pair) === 2;
        if ($negated && $hasInline) {
            throw new ParsingException("Option '--{$name}' cannot use a value with the no- form.");
        }
        if ($option->type === ValueType::BOOLEAN) {
            if ($hasInline) {
                $value = ValueCaster::cast($pair[1], ValueType::BOOLEAN, "Option '--{$option->name}'");
            } else {
                $value = !$negated;
            }
            $this->storeOption($option, $value, $values, $seen);
            return;
        }
        $raw = $hasInline ? $pair[1] : ($tokens[++$index] ?? null);
        if ($raw === null || str_starts_with($raw, '--')) {
            throw new ParsingException("Option '--{$option->name}' requires a value.");
        }
        $this->storeOption($option, ValueCaster::cast($raw, $option->type, "Option '--{$option->name}'"), $values, $seen);
    }

    /**
     * @param list<string> $tokens
     * @param array<string, mixed> $values
     * @param array<string, bool> $seen
     */
    private function parseShortOption(CommandDefinition $definition, string $token, array $tokens, int &$index, array &$values, array &$seen): void
    {
        if (strlen($token) > 2 || str_contains($token, '=')) {
            throw new ParsingException('Short option clusters and attached short values are not supported; use one option at a time.');
        }
        $option = $definition->optionByShortcut(substr($token, 1));
        if ($option === null) {
            throw new ParsingException("Unknown option '{$token}'.");
        }
        if ($option->type === ValueType::BOOLEAN) {
            $this->storeOption($option, true, $values, $seen);
            return;
        }
        $raw = $tokens[++$index] ?? null;
        if ($raw === null || (str_starts_with($raw, '-') && $raw !== '-' && !in_array($option->type, [ValueType::INTEGER, ValueType::FLOAT], true))) {
            throw new ParsingException("Option '{$token}' requires a value.");
        }
        $this->storeOption($option, ValueCaster::cast($raw, $option->type, "Option '--{$option->name}'"), $values, $seen);
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, bool> $seen
     */
    private function storeOption(OptionDefinition $option, string|int|float|bool $value, array &$values, array &$seen): void
    {
        if (isset($seen[$option->name]) && !$option->repeatable) {
            throw new ParsingException("Option '--{$option->name}' cannot be repeated.");
        }
        $seen[$option->name] = true;
        if ($option->repeatable) {
            $current = $values[$option->name] ?? [];
            if (!is_array($current)) {
                throw new \LogicException('A repeatable option must contain a list.');
            }
            $current[] = $value;
            $values[$option->name] = $current;
        } else {
            $values[$option->name] = $value;
        }
    }

    /**
     * @param array<array-key, mixed> $tokens
     * @return list<string>
     */
    public function validate(array $tokens): array
    {
        if (count($tokens) > self::MAX_TOKENS) {
            throw new ParsingException('The command has too many input tokens.');
        }
        $bytes = 0;
        $validated = [];
        foreach ($tokens as $token) {
            if (!is_string($token)) {
                throw new ParsingException('Every command input token must be text.');
            }
            $length = strlen($token);
            if ($length > self::MAX_TOKEN_BYTES) {
                throw new ParsingException('An input token is too long.');
            }
            $bytes += $length;
            if ($bytes > self::MAX_TOTAL_BYTES) {
                throw new ParsingException('The command input is too large.');
            }
            $validated[] = $token;
        }
        return $validated;
    }
}
