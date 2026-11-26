<?php

declare(strict_types=1);

namespace IndoTerbilang;

/**
 * Menggabungkan awalan/akhiran dan menerapkan gaya huruf pada hasil kalimat terbilang.
 */
final class Style
{
    public static function apply(
        string $text,
        string $style = 'lower',
        ?string $prefix = null,
        ?string $suffix = null
    ): string {
        $parts = [];

        if ($prefix !== null) {
            $cleanPrefix = trim($prefix);
            if ($cleanPrefix !== '') {
                $parts[] = $cleanPrefix;
            }
        }

        $parts[] = $text;

        if ($suffix !== null) {
            $cleanSuffix = trim($suffix);
            if ($cleanSuffix !== '') {
                $parts[] = $cleanSuffix;
            }
        }

        $combined = implode(' ', $parts);

        return match ($style) {
            'lower' => strtolower($combined),
            'upper' => strtoupper($combined),
            'title' => implode(
                ' ',
                array_map(
                    static fn (string $word): string => $word === ''
                        ? ''
                        : strtoupper($word[0]) . strtolower(substr($word, 1)),
                    explode(' ', $combined)
                )
            ),
            'sentence' => $combined === ''
                ? ''
                : strtoupper($combined[0]) . strtolower(substr($combined, 1)),
            default => throw new TerbilangError(
                TerbilangError::CODE_INVALID_INPUT,
                "Style tidak valid: \"{$style}\"."
            ),
        };
    }
}
