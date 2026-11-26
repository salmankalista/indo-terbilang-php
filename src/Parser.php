<?php

declare(strict_types=1);

namespace IndoTerbilang;

/**
 * Normalisasi input int|float|string menjadi ParsedDecimal.
 */
final class Parser
{
    private const DECIMAL_PATTERN = '/\A(?:\d+(?:\.\d+)?|\.\d+)\z/';
    private const EXPONENT_PATTERN = '/\A[+-]?\d+\z/';

    public static function parse(mixed $value): ParsedDecimal
    {
        if (is_int($value)) {
            $isNegative = $value < 0;
            $raw = (string) $value;
            $integer = $isNegative ? substr($raw, 1) : $raw;
            TerbilangError::assertMaxDigits($integer);
            return new ParsedDecimal($isNegative, $integer, '');
        }

        if (is_float($value)) {
            if (!is_finite($value)) {
                throw new TerbilangError(
                    TerbilangError::CODE_NON_FINITE_NUMBER,
                    'Angka harus finite.'
                );
            }
            if ($value == 0.0) {
                return new ParsedDecimal(false, '0', '');
            }
            $raw = (string) preg_replace('/\A(-?\d+)\.0([eE][+-]?\d+)\z/', '$1$2', (string) $value);
        } elseif (is_string($value)) {
            $raw = trim($value);
            if ($raw === '') {
                throw new TerbilangError(
                    TerbilangError::CODE_INVALID_INPUT,
                    'Input kosong.'
                );
            }
        } else {
            throw new TerbilangError(
                TerbilangError::CODE_INVALID_INPUT,
                'Tipe input harus int, float, atau string.'
            );
        }

        $isNegative = false;
        $body = $raw;
        if (str_starts_with($body, '-')) {
            $isNegative = true;
            $body = substr($body, 1);
        } elseif (str_starts_with($body, '+')) {
            $body = substr($body, 1);
        }

        $ePos = stripos($body, 'e');
        if ($ePos !== false) {
            $mantissa = self::normalizeDecimalSeparator(substr($body, 0, $ePos));
            $expRaw = substr($body, $ePos + 1);
            if (preg_match(self::EXPONENT_PATTERN, $expRaw) !== 1) {
                throw new TerbilangError(
                    TerbilangError::CODE_INVALID_INPUT,
                    'Eksponen tidak valid.'
                );
            }
            $exp = (int) $expRaw;
            if (abs($exp) > Constants::MAX_EXPONENT_ABS) {
                throw new TerbilangError(
                    TerbilangError::CODE_OUT_OF_RANGE,
                    'Eksponen melebihi batas.'
                );
            }
            [$integer, $fraction] = self::expandScientific($mantissa, $exp);
        } else {
            [$integer, $fraction] = self::splitStandardDecimal(
                self::normalizeDecimalSeparator($body)
            );
        }

        $trimmedInteger = ltrim($integer, '0');
        if ($trimmedInteger === '') {
            $trimmedInteger = '0';
        }
        TerbilangError::assertMaxDigits($trimmedInteger);

        $isZero = $trimmedInteger === '0'
            && preg_match(Constants::ZERO_ONLY_PATTERN, $fraction) === 1;

        return new ParsedDecimal(
            $isZero ? false : $isNegative,
            $trimmedInteger,
            $fraction
        );
    }

    private static function normalizeDecimalSeparator(string $raw): string
    {
        if (str_contains($raw, '.') && str_contains($raw, ',')) {
            throw new TerbilangError(
                TerbilangError::CODE_INVALID_INPUT,
                'Pemisah titik dan koma bercampur.'
            );
        }
        $normalized = str_contains($raw, ',') ? str_replace(',', '.', $raw) : $raw;
        if (preg_match(self::DECIMAL_PATTERN, $normalized) !== 1) {
            throw new TerbilangError(
                TerbilangError::CODE_INVALID_INPUT,
                "Format angka tidak valid: \"{$raw}\"."
            );
        }
        return $normalized;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function expandScientific(string $mantissa, int $exp): array
    {
        $dotPos = strpos($mantissa, '.');
        $intPart = $dotPos === false ? $mantissa : substr($mantissa, 0, $dotPos);
        $fracPart = $dotPos === false ? '' : substr($mantissa, $dotPos + 1);
        $digits = $intPart . $fracPart;
        $newDotPos = strlen($intPart) + $exp;

        if ($newDotPos <= 0) {
            return ['0', str_repeat('0', -$newDotPos) . $digits];
        }
        if ($newDotPos >= strlen($digits)) {
            return [$digits . str_repeat('0', $newDotPos - strlen($digits)), ''];
        }
        return [substr($digits, 0, $newDotPos), substr($digits, $newDotPos)];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function splitStandardDecimal(string $normalized): array
    {
        $dotPos = strpos($normalized, '.');
        if ($dotPos === false) {
            return [$normalized, ''];
        }
        $intPart = substr($normalized, 0, $dotPos);
        return [$intPart === '' ? '0' : $intPart, substr($normalized, $dotPos + 1)];
    }
}
