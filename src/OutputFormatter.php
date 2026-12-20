<?php

declare(strict_types=1);

namespace GouveaTech\Console;

final class OutputFormatter
{
    /** @param list<string> $items */
    public static function list(array $items): string
    {
        return implode(PHP_EOL, array_map(static fn (string $item): string => '- ' . TextSanitizer::clean($item), $items));
    }

    /**
     * @param list<string> $headers
     * @param list<list<string|int|float|bool|null>> $rows
     */
    public static function table(array $headers, array $rows): string
    {
        $all = [$headers, ...$rows];
        $widths = array_fill(0, count($headers), 0);
        foreach ($all as $row) {
            foreach ($widths as $index => $_width) {
                $value = self::cell($row[$index] ?? '');
                $widths[$index] = max($widths[$index], strlen($value));
            }
        }
        $lines = [];
        foreach ($all as $index => $row) {
            $cells = [];
            foreach ($widths as $column => $width) {
                $cells[] = str_pad(self::cell($row[$column] ?? ''), $width);
            }
            $lines[] = implode('  ', $cells);
            if ($index === 0) {
                $lines[] = implode('  ', array_map(static fn (int $width): string => str_repeat('-', $width), $widths));
            }
        }
        return implode(PHP_EOL, $lines);
    }

    /** @param array<string, mixed> $data */
    public static function json(array $data): string
    {
        return json_encode(self::jsonValue($data), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private static function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_array($value) || is_object($value) || is_resource($value)) {
            return '[unsupported]';
        }
        if (is_string($value) || is_int($value) || is_float($value)) {
            return TextSanitizer::clean((string) $value);
        }
        return '[unsupported]';
    }

    private static function jsonValue(mixed $value): mixed
    {
        if (is_string($value)) {
            return TextSanitizer::clean($value);
        }
        if (is_array($value)) {
            $safe = [];
            foreach ($value as $key => $child) {
                $safe[is_string($key) ? TextSanitizer::clean($key) : $key] = self::jsonValue($child);
            }
            return $safe;
        }
        if (is_object($value) || is_resource($value)) {
            return '[unsupported]';
        }
        if (is_float($value) && !is_finite($value)) {
            return null;
        }
        return $value;
    }
}
