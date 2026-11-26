<?php

declare(strict_types=1);

namespace IndoTerbilang;

/**
 * Pemformat mata uang Rupiah deterministik tanpa ketergantungan ekstensi intl.
 */
final class FormatRupiah
{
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
    public static function format(int|float|string $value, array $options = []): string
    {
        $symbol = $options['symbol'] ?? 'Rp';
        $spaceAfterSymbol = $options['spaceAfterSymbol'] ?? true;
        $thousandsSeparator = $options['thousandsSeparator'] ?? '.';
        $decimalSeparator = $options['decimalSeparator'] ?? ',';
        $decimals = $options['decimals'] ?? 2;
        $rounding = $options['rounding'] ?? 'half-up';
        $negativeFormat = $options['negativeFormat'] ?? 'minus';
        $compact = $options['compact'] ?? false;
        $compactDecimals = $options['compactDecimals'] ?? 1;

        if ($negativeFormat !== 'minus' && $negativeFormat !== 'parentheses') {
            throw new TerbilangError(
                TerbilangError::CODE_INVALID_INPUT,
                "Opsi negativeFormat tidak valid: \"{$negativeFormat}\"."
            );
        }

        $parsed = Parser::parse($value);

        if ($compact) {
            return self::formatCompact(
                $parsed->isNegative,
                $parsed->integer,
                $parsed->fraction,
                $symbol,
                $spaceAfterSymbol,
                $thousandsSeparator,
                $decimalSeparator,
                $rounding,
                $negativeFormat,
                $compactDecimals
            );
        }

        if ($decimals !== 'auto' && (!is_int($decimals) || $decimals < 0 || $decimals > 20)) {
            throw new TerbilangError(
                TerbilangError::CODE_INVALID_INPUT,
                "Opsi decimals harus 'auto' atau 0-20."
            );
        }

        if ($decimals === 'auto') {
            $finalInt = $parsed->integer;
            $finalFrac = rtrim($parsed->fraction, '0');
            $isNegative = $parsed->isNegative;
        } else {
            [$finalInt, $finalFrac] = Rounding::roundDecimal(
                $parsed->integer,
                $parsed->fraction,
                $decimals,
                $rounding
            );
            $isZero = $finalInt === '0'
                && preg_match(Constants::ZERO_ONLY_PATTERN, $finalFrac) === 1;
            $isNegative = $isZero ? false : $parsed->isNegative;
        }

        $formattedInt = self::insertThousandsSeparator($finalInt, $thousandsSeparator);
        $numberText = $finalFrac !== ''
            ? $formattedInt . $decimalSeparator . $finalFrac
            : $formattedInt;

        return self::applyAffixes(
            $numberText,
            $isNegative,
            $symbol,
            $spaceAfterSymbol,
            $negativeFormat
        );
    }

    private static function insertThousandsSeparator(string $intStr, string $separator): string
    {
        $len = strlen($intStr);
        if ($separator === '' || $len <= 3) {
            return $intStr;
        }
        $groups = [];
        for ($end = $len; $end > 0; $end -= 3) {
            $start = max(0, $end - 3);
            $groups[] = substr($intStr, $start, $end - $start);
        }
        return implode($separator, array_reverse($groups));
    }

    private static function applyAffixes(
        string $numberText,
        bool $isNegative,
        string $symbol,
        bool $spaceAfterSymbol,
        string $negativeFormat
    ): string {
        $core = $symbol !== ''
            ? $symbol . ($spaceAfterSymbol ? ' ' : '') . $numberText
            : $numberText;

        if (!$isNegative) {
            return $core;
        }
        return $negativeFormat === 'parentheses' ? "({$core})" : "-{$core}";
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function divideByPowerAndRound(
        string $integer,
        string $fraction,
        int $power,
        int $decimals,
        string $rounding
    ): array {
        $splitAt = strlen($integer) - $power;
        $shiftedInt = $splitAt > 0 ? substr($integer, 0, $splitAt) : '0';
        $shiftedFrac = ($splitAt > 0
            ? substr($integer, $splitAt)
            : str_pad($integer, $power, '0', STR_PAD_LEFT)) . $fraction;
        return Rounding::roundDecimal($shiftedInt, $shiftedFrac, $decimals, $rounding);
    }

    private static function formatCompact(
        bool $isNegativeInput,
        string $integer,
        string $fraction,
        string $symbol,
        bool $spaceAfterSymbol,
        string $thousandsSeparator,
        string $decimalSeparator,
        string $rounding,
        string $negativeFormat,
        mixed $compactDecimals
    ): string {
        if (!is_int($compactDecimals) || $compactDecimals < 0 || $compactDecimals > 6) {
            throw new TerbilangError(
                TerbilangError::CODE_INVALID_INPUT,
                'Opsi compactDecimals harus 0-6.'
            );
        }

        $scaleIdx = -1;
        $intLen = strlen($integer);
        foreach (Constants::COMPACT_UNITS as $i => $unit) {
            if ($intLen > $unit['power']) {
                $scaleIdx = $i;
                break;
            }
        }

        $roundedInt = $integer;
        $roundedFrac = $fraction;
        $label = '';

        if ($scaleIdx === -1) {
            [$roundedInt, $roundedFrac] = Rounding::roundDecimal(
                $integer,
                $fraction,
                $compactDecimals,
                $rounding
            );
            if (strlen($roundedInt) > 3) {
                $scaleIdx = count(Constants::COMPACT_UNITS) - 1;
            }
        }

        if ($scaleIdx !== -1) {
            $unit = Constants::COMPACT_UNITS[$scaleIdx];
            [$roundedInt, $roundedFrac] = self::divideByPowerAndRound(
                $integer,
                $fraction,
                $unit['power'],
                $compactDecimals,
                $rounding
            );

            if (strlen($roundedInt) > 3 && $scaleIdx > 0) {
                $unit = Constants::COMPACT_UNITS[$scaleIdx - 1];
                [$roundedInt, $roundedFrac] = self::divideByPowerAndRound(
                    $integer,
                    $fraction,
                    $unit['power'],
                    $compactDecimals,
                    $rounding
                );
            }

            $label = ' ' . $unit['label'];
        }

        $finalFrac = rtrim($roundedFrac, '0');
        $isZero = $roundedInt === '0' && $finalFrac === '';
        $isNegative = $isZero ? false : $isNegativeInput;
        $formattedInt = self::insertThousandsSeparator($roundedInt, $thousandsSeparator);
        $numberPart = $finalFrac !== ''
            ? $formattedInt . $decimalSeparator . $finalFrac
            : $formattedInt;

        return self::applyAffixes(
            $numberPart . $label,
            $isNegative,
            $symbol,
            $spaceAfterSymbol,
            $negativeFormat
        );
    }
}
