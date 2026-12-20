<?php

declare(strict_types=1);

namespace GouveaTech\Console\Tests;

use GouveaTech\Console\ArgumentDefinition;
use GouveaTech\Console\CommandDefinition;
use GouveaTech\Console\InputParser;
use GouveaTech\Console\OptionDefinition;
use GouveaTech\Console\ParsingException;
use GouveaTech\Console\ValueType;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class InputParserTest extends TestCase
{
    public function testParsesTypedArgumentsOptionsAndExplicitNegation(): void
    {
        $definition = new CommandDefinition('report:show', 'Show a report.', [
            new ArgumentDefinition('report'),
            new ArgumentDefinition('revision', ValueType::INTEGER, false, 1),
        ], [
            new OptionDefinition('limit', ValueType::INTEGER, 'l'),
            new OptionDefinition('tag', repeatable: true),
            new OptionDefinition('verbose', ValueType::BOOLEAN, 'v'),
            new OptionDefinition('cache', ValueType::BOOLEAN, default: true),
        ]);

        $input = (new InputParser())->parse($definition, [
            'monthly', '3', '--limit', '-4', '--tag=one', '--tag', 'two', '-v', '--no-cache',
        ]);

        self::assertSame('monthly', $input->argument('report'));
        self::assertSame(3, $input->argument('revision'));
        self::assertSame(-4, $input->option('limit'));
        self::assertSame(['one', 'two'], $input->option('tag'));
        self::assertTrue($input->option('verbose'));
        self::assertFalse($input->option('cache'));
    }

    public function testStopsOptionParsingAfterDoubleDash(): void
    {
        $definition = new CommandDefinition('echo', '', [new ArgumentDefinition('value')]);
        $input = (new InputParser())->parse($definition, ['--', '--not-an-option']);

        self::assertSame('--not-an-option', $input->argument('value'));
    }

    public function testRejectsUnknownDuplicateAndAmbiguousShortOptions(): void
    {
        $definition = new CommandDefinition('sample', '', [], [
            new OptionDefinition('alpha', shortcut: 'a', type: ValueType::BOOLEAN),
            new OptionDefinition('all', type: ValueType::BOOLEAN),
        ]);
        $parser = new InputParser();

        try {
            $parser->parse($definition, ['--missing']);
            self::fail('Unknown options must fail.');
        } catch (ParsingException $exception) {
            self::assertStringContainsString('Unknown option', $exception->getMessage());
        }
        try {
            $parser->parse($definition, ['-aa']);
            self::fail('Short clusters must fail.');
        } catch (ParsingException $exception) {
            self::assertStringContainsString('clusters', $exception->getMessage());
        }
        try {
            $parser->parse($definition, ['--alpha', '--alpha']);
            self::fail('Duplicate scalar options must fail.');
        } catch (ParsingException $exception) {
            self::assertStringContainsString('cannot be repeated', $exception->getMessage());
        }
    }

    public function testRejectsInvalidTypesMissingValuesAndExtraArguments(): void
    {
        $definition = new CommandDefinition('sample', '', [new ArgumentDefinition('count', ValueType::INTEGER)], [
            new OptionDefinition('name'),
        ]);
        $parser = new InputParser();
        $failures = 0;
        foreach ([['abc'], ['4', '--name'], ['4', 'extra']] as $tokens) {
            try {
                $parser->parse($definition, $tokens);
                self::fail('Invalid command input must be rejected.');
            } catch (ParsingException) {
                $failures++;
            }
        }
        self::assertSame(3, $failures);
    }

    public function testDefinitionRejectsAmbiguousDeclarations(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CommandDefinition('sample', '', [], [
            new OptionDefinition('one', shortcut: 'x'),
            new OptionDefinition('two', shortcut: 'x'),
        ]);
    }

    public function testInputLimitsAreEnforced(): void
    {
        $definition = new CommandDefinition('sample');
        $tokens = array_fill(0, 257, 'x');

        $this->expectException(ParsingException::class);
        (new InputParser())->parse($definition, $tokens);
    }

    public function testDefaultsAreTypedAndRequiredRepeatableOptionsStayRequired(): void
    {
        $definition = new CommandDefinition('typed', '', [new ArgumentDefinition('attempts', ValueType::INTEGER, false, '4')], [
            new OptionDefinition('tag', repeatable: true, default: ['one', 'two']),
        ]);
        $input = (new InputParser())->parse($definition, []);

        self::assertSame(4, $input->argument('attempts'));
        self::assertSame(['one', 'two'], $input->option('tag'));

        $required = new CommandDefinition('required', '', [], [new OptionDefinition('tag', required: true, repeatable: true)]);
        $this->expectException(ParsingException::class);
        (new InputParser())->parse($required, []);
    }

    public function testRejectsNonTextAndOversizedTokens(): void
    {
        $parser = new InputParser();
        $definition = new CommandDefinition('bounded');
        foreach ([[42], [str_repeat('x', 16385)]] as $tokens) {
            try {
                $parser->parse($definition, $tokens);
                self::fail('Non-text and oversized input must be rejected.');
            } catch (ParsingException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
