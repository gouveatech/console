<?php

declare(strict_types=1);

namespace GouveaTech\Console;

use InvalidArgumentException;

final class OptionDefinition
{
    public readonly mixed $default;

    public function __construct(
        public readonly string $name,
        public readonly ValueType $type = ValueType::STRING,
        public readonly ?string $shortcut = null,
        public readonly bool $required = false,
        public readonly bool $repeatable = false,
        mixed $default = null,
        public readonly string $description = '',
        public readonly bool $sensitive = false,
    ) {
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9-]*$/D', $name)) {
            throw new InvalidArgumentException('Option names must start with a letter and contain only letters, digits, or hyphens.');
        }
        if ($shortcut !== null && !preg_match('/^[a-zA-Z]$/D', $shortcut)) {
            throw new InvalidArgumentException('Option shortcuts must be one letter; digits are ambiguous with negative numbers.');
        }
        if ($required && $default !== null) {
            throw new InvalidArgumentException('Required options cannot have a default value.');
        }
        if ($type === ValueType::BOOLEAN && $repeatable) {
            throw new InvalidArgumentException('Boolean options cannot be repeatable.');
        }
        if (!$required && $default !== null) {
            if ($repeatable) {
                if (!is_array($default) || !array_is_list($default)) {
                    throw new InvalidArgumentException('Repeatable option defaults must be a list.');
                }
                $typedDefault = [];
                foreach ($default as $value) {
                    $typedDefault[] = ValueCaster::cast($value, $type, "default for option '{$name}'");
                }
                $this->default = $typedDefault;
            } else {
                $this->default = ValueCaster::cast($default, $type, "default for option '{$name}'");
            }
        } else {
            $this->default = null;
        }
    }
}
