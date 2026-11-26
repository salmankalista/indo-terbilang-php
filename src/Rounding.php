<?php

declare(strict_types=1);

namespace IndoTerbilang;

/**
 * Pembulatan desimal berbasis string secara eksak tanpa floating-point arithmetic.
 */
final class Rounding
{
    /**
     * @return array{0: string, 1: string}
     */
    public static function roundDecimal(
        string $integer,
        string $fraction,
        int $decimals,
        string $mode = 'half-up'
    ): array {
        if ($decimals < 0) {
            throw new TerbilangError(
                TerbilangError::CODE_INVALID_INPUT,
                'Desimal pembulatan tidak valid.'
            );
        }

        if ($mode !== 'half-up' && $mode !== 'truncate') {
            throw new TerbilangError(
                TerbilangError::CODE_INVALID_INPUT,
                "Mode pembulatan tidak valid: \"{$mode}\"."
            );
        }

        $fracLen = strlen($fraction);
        if ($fracLen === $decimals) {
            return [$integer, $fraction];
        }

        if ($fracLen < $decimals) {
            return [$integer, str_pad($fraction, $decimals, '0', STR_PAD_RIGHT)];
        }

        $keptFraction = substr($fraction, 0, $decimals);
        $nextDigit = ord($fraction[$decimals]) - 48;

        if ($mode === 'truncate' || $nextDigit < 5) {
            return [$integer, $keptFraction];
        }

        $digits = str_split($integer . $keptFraction);
        $carry = 1;

        for ($i = count($digits) - 1; $i >= 0 && $carry > 0; $i--) {
            $sum = ((int) $digits[$i]) + $carry;
            if ($sum >= 10) {
                $digits[$i] = (string) ($sum - 10);
            } else {
                $digits[$i] = (string) $sum;
                $carry = 0;
            }
        }

        if ($carry > 0) {
            array_unshift($digits, '1');
        }

        $merged = implode('', $digits);
        if ($decimals === 0) {
            return [$merged, ''];
        }

        $splitIdx = strlen($merged) - $decimals;
        return [substr($merged, 0, $splitIdx), substr($merged, $splitIdx)];
    }
}
