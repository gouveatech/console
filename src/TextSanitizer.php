<?php

declare(strict_types=1);

namespace GouveaTech\Console;

final class TextSanitizer
{
    public static function clean(string $text): string
    {
        $text = preg_replace('/\x1B(?:\[[0-?]*[ -\/]*[@-~]|\][^\x07]*(?:\x07|\x1B\\\\)|[@-_])/', '', $text) ?? '';
        if (!preg_match('//u', $text)) {
            $text = preg_replace('/[\x80-\xFF]/', '?', $text) ?? '';
        }
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? '';
        $text = preg_replace('/[\x{80}-\x{9F}]/u', '', $text) ?? '';
        return preg_replace("/\r(?!\n)/", '', $text) ?? '';
    }
}
