<?php

declare(strict_types=1);

namespace IndoTerbilang;

/**
 * Facade utama library `indo-terbilang` untuk PHP.
 */
final class Terbilang
{
    /**
     * @param array{
     *   style?: 'lower'|'upper'|'title'|'sentence',
     *   prefix?: ?string,
     *   suffix?: ?string,
     *   negativePrefix?: string,
     *   decimalWord?: string,
     *   trimTrailingDecimalZeros?: bool
     * } $options
     */
    public static function terbilang(int|float|string $value, array $options = []): string
    {
        $style = $options['style'] ?? 'lower';
        $prefix = $options['prefix'] ?? null;
        $suffix = $options['suffix'] ?? null;
        $negativePrefix = $options['negativePrefix'] ?? 'minus';
        $decimalWord = $options['decimalWord'] ?? 'koma';
        $trimTrailing = $options['trimTrailingDecimalZeros'] ?? false;

        $parsed = Parser::parse($value);
        $fraction = $trimTrailing ? rtrim($parsed->fraction, '0') : $parsed->fraction;

        $intWords = self::convertIntegerToWords($parsed->integer);
        $text = $intWords;

        if ($fraction !== '') {
            $fracWords = [];
            $len = strlen($fraction);
            for ($i = 0; $i < $len; $i++) {
                $fracWords[] = Constants::UNITS[ord($fraction[$i]) - 48];
            }
            $text = $intWords . ' ' . trim($decimalWord) . ' ' . implode(' ', $fracWords);
        }

        if ($parsed->isNegative) {
            $text = trim($negativePrefix) . ' ' . $text;
        }

        return Style::apply($text, $style, $prefix, $suffix);
    }

    /**
     * @param array{
     *   style?: 'lower'|'upper'|'title'|'sentence',
     *   prefix?: ?string,
     *   suffix?: ?string,
     *   negativePrefix?: string,
     *   currencyUnit?: string,
     *   includeSen?: bool,
     *   senUnit?: string,
     *   rounding?: 'half-up'|'truncate'
     * } $options
     */
    public static function terbilangRupiah(int|float|string $value, array $options = []): string
    {
        $style = $options['style'] ?? 'lower';
        $prefix = $options['prefix'] ?? null;
        $suffix = $options['suffix'] ?? null;
        $negativePrefix = $options['negativePrefix'] ?? 'minus';
        $currencyUnit = $options['currencyUnit'] ?? 'rupiah';
        $includeSen = $options['includeSen'] ?? true;
        $senUnit = $options['senUnit'] ?? 'sen';
        $rounding = $options['rounding'] ?? 'half-up';

        $parsed = Parser::parse($value);
        $decimals = $includeSen ? 2 : 0;
        [$roundedInt, $roundedFrac] = Rounding::roundDecimal(
            $parsed->integer,
            $parsed->fraction,
            $decimals,
            $rounding
        );

        TerbilangError::assertMaxDigits($roundedInt);

        $senVal = $includeSen ? (int) $roundedFrac : 0;
        $isZero = $roundedInt === '0' && $senVal === 0;
        $isNegative = $isZero ? false : $parsed->isNegative;

        $intWords = self::convertIntegerToWords($roundedInt);
        $text = $intWords . ' ' . trim($currencyUnit);

        if ($senVal > 0) {
            $text .= ' ' . self::convertTriplet($senVal) . ' ' . trim($senUnit);
        }

        if ($isNegative) {
            $text = trim($negativePrefix) . ' ' . $text;
        }

        return Style::apply($text, $style, $prefix, $suffix);
    }

    /**
     * @param array{
     *   symbol?: string,
     *   spaceAfterSymbol?: bool,
     *   thousandsSeparator?: string,
     *   decimalSeparator?: string,
     *   decimals?: int|'auto',
     *   rounding?: 'half-up'|'truncate',
     *   negativeFormat?: 'minus'|'parentheses',
     *   compact?: bool,
     *   compactDecimals?: int
     * } $options
     */
    public static function formatRupiah(int|float|string $value, array $options = []): string
    {
        return FormatRupiah::format($value, $options);
    }

    public static function parseRupiah(string $value): string
    {
        return ParseRupiah::parse($value);
    }

    private static function convertTriplet(int $n): string
    {
        $words = [];
        $hundreds = intdiv($n, 100);
        $remainder = $n % 100;

        if ($hundreds === 1) {
            $words[] = 'seratus';
        } elseif ($hundreds > 1) {
            $words[] = Constants::UNITS[$hundreds];
            $words[] = 'ratus';
        }

        if ($remainder > 0) {
            if ($remainder < 10) {
                $words[] = Constants::UNITS[$remainder];
            } elseif ($remainder === 10) {
                $words[] = 'sepuluh';
            } elseif ($remainder === 11) {
                $words[] = 'sebelas';
            } elseif ($remainder < 20) {
                $words[] = Constants::UNITS[$remainder - 10];
                $words[] = 'belas';
            } else {
                $tens = intdiv($remainder, 10);
                $ones = $remainder % 10;
                $words[] = Constants::UNITS[$tens];
                $words[] = 'puluh';
                if ($ones > 0) {
                    $words[] = Constants::UNITS[$ones];
                }
            }
        }

        return implode(' ', $words);
    }

    private static function convertIntegerToWords(string $integerStr): string
    {
        if ($integerStr === '0') {
            return 'nol';
        }

        $segments = [];
        $scaleIdx = 0;

        for ($end = strlen($integerStr); $end > 0; $end -= 3) {
            $start = max(0, $end - 3);
            $chunkVal = (int) substr($integerStr, $start, $end - $start);

            if ($chunkVal > 0) {
                if ($scaleIdx === 1 && $chunkVal === 1) {
                    $segments[] = 'seribu';
                } else {
                    $words = self::convertTriplet($chunkVal);
                    $scaleWord = Constants::SCALES[$scaleIdx];
                    $segments[] = $scaleWord !== '' ? "{$words} {$scaleWord}" : $words;
                }
            }

            $scaleIdx++;
        }

        return implode(' ', array_reverse($segments));
    }
}
