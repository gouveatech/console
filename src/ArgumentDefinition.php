<?php

declare(strict_types=1);

namespace GouveaTech\Console;

use InvalidArgumentException;

final class ArgumentDefinition
{
    public readonly mixed $default;

    public function __construct(
        public readonly string $name,
        public readonly ValueType $type = ValueType::STRING,
        public readonly bool $required = true,
        mixed $default = null,
        public readonly string $description = '',
        public readonly bool $sensitive = false,
    ) {
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/D', $name)) {
            throw new InvalidArgumentException('Argument names must start with a letter and contain only letters, digits, underscores, or hyphens.');
        }
        if ($required && $default !== null) {
            throw new InvalidArgumentException('Required arguments cannot have a default value.');
        }
        $this->default = $default === null ? null : ValueCaster::cast($default, $type, "default for argument '{$name}'");
    }
}
