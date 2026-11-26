<?php

declare(strict_types=1);

namespace IndoTerbilang;

if (!function_exists('IndoTerbilang\terbilang')) {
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
    function terbilang(int|float|string $value, array $options = []): string
    {
        return Terbilang::terbilang($value, $options);
    }
}

if (!function_exists('IndoTerbilang\terbilangRupiah')) {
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
    function terbilangRupiah(int|float|string $value, array $options = []): string
    {
        return Terbilang::terbilangRupiah($value, $options);
    }
}

if (!function_exists('IndoTerbilang\formatRupiah')) {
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
    function formatRupiah(int|float|string $value, array $options = []): string
    {
        return Terbilang::formatRupiah($value, $options);
    }
}

if (!function_exists('IndoTerbilang\parseRupiah')) {
    function parseRupiah(string $value): string
    {
        return Terbilang::parseRupiah($value);
    }
}
