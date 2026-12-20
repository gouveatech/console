<?php

declare(strict_types=1);

namespace GouveaTech\Console;

final class TextSanitizer
{
    public static function clean(string $text): string
    {
        // Possessive quantifiers keep this linear: a hostile run of unterminated sequences cannot cause
        // quadratic backtracking (a 150 KB run of "ESC ]" took 10 s with the previous pattern).
        $text = preg_replace('/\x1B(?:\[[0-?]*+[ -\/]*+[@-~]?+|\][^\x07\x1B]*+(?:\x07|\x1B\\\\)?+|[@-_])/', '', $text) ?? '';
        if (!preg_match('//u', $text)) {
            $text = preg_replace('/[\x80-\xFF]/', '?', $text) ?? '';
        }
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? '';
        $text = preg_replace('/[\x{80}-\x{9F}]/u', '', $text) ?? '';
        // Bidirectional overrides and line/paragraph separators can reorder or forge terminal lines.
        $text = preg_replace('/[\x{061C}\x{200E}\x{200F}\x{2028}\x{2029}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $text) ?? '';
        return preg_replace("/\r(?!\n)/", '', $text) ?? '';
    }
}
