<?php

declare(strict_types=1);

namespace GouveaTech\Console;

final class ValueCaster
{
    public static function cast(mixed $value, ValueType $type, string $label): string|int|float|bool
    {
        if ($type === ValueType::STRING) {
            if (!is_string($value) && !is_int($value) && !is_float($value) && !is_bool($value)) {
                throw new ParsingException("{$label} must be a scalar value.");
            }
            return is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        }
        if ($type === ValueType::INTEGER) {
            $cast = filter_var($value, FILTER_VALIDATE_INT);
            if ($cast === false) {
                throw new ParsingException("{$label} must be an integer.");
            }
            return $cast;
        }
        if ($type === ValueType::FLOAT) {
            if (!is_numeric($value)) {
                throw new ParsingException("{$label} must be a number.");
            }
            $cast = (float) $value;
            if (!is_finite($cast)) {
                throw new ParsingException("{$label} must be a finite number.");
            }
            return $cast;
        }
        if (is_bool($value)) {
            return $value;
        }
        if (!is_string($value)) {
            throw new ParsingException("{$label} must be true or false.");
        }
        return match (strtolower($value)) {
            '1', 'true', 'yes', 'on' => true,
            '0', 'false', 'no', 'off' => false,
            default => throw new ParsingException("{$label} must be true or false."),
        };
    }
}
