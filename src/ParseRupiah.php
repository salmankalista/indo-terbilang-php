<?php

declare(strict_types=1);

namespace IndoTerbilang;

/**
 * Mengekstrak string terformat Rupiah menjadi string numerik kanonik.
 */
final class ParseRupiah
{
    private const CURRENCY_PREFIX_PATTERN = '/\A(?:rp|idr)\s*/i';
    private const GROUPED_THOUSANDS_PATTERN = '/\A\d{1,3}(?:\.\d{3})+\z/';
    private const PLAIN_DIGITS_PATTERN = '/\A\d+\z/';

    public static function parse(string $value): string
    {
        $raw = trim($value);
        if ($raw === '') {
            throw new TerbilangError(
                TerbilangError::CODE_INVALID_INPUT,
                'Input kosong.'
            );
        }

        $isNegative = false;
        if (str_starts_with($raw, '(') && str_ends_with($raw, ')')) {
            $isNegative = true;
            $raw = trim(substr($raw, 1, -1));
            if (str_starts_with($raw, '-') || str_starts_with($raw, '+')) {
                throw new TerbilangError(
                    TerbilangError::CODE_INVALID_INPUT,
                    'Tanda negatif ganda tidak valid.'
                );
            }
        } elseif (str_starts_with($raw, '-')) {
            $isNegative = true;
            $raw = trim(substr($raw, 1));
        } elseif (str_starts_with($raw, '+')) {
            $raw = trim(substr($raw, 1));
        }

        $raw = trim((string) preg_replace(self::CURRENCY_PREFIX_PATTERN, '', $raw));

        $commaPos = strpos($raw, ',');
        $fracRaw = '';
        if ($commaPos !== false) {
            $intRaw = substr($raw, 0, $commaPos);
            $fracRaw = substr($raw, $commaPos + 1);
            if (preg_match(self::PLAIN_DIGITS_PATTERN, $fracRaw) !== 1) {
                throw new TerbilangError(
                    TerbilangError::CODE_INVALID_INPUT,
                    'Bagian desimal Rupiah tidak valid.'
                );
            }
        } else {
            $intRaw = $raw;
        }

        if (str_contains($intRaw, '.')) {
            if (preg_match(self::GROUPED_THOUSANDS_PATTERN, $intRaw) !== 1) {
                throw new TerbilangError(
                    TerbilangError::CODE_INVALID_INPUT,
                    'Pemisah ribuan tidak valid.'
                );
            }
            $cleanInt = str_replace('.', '', $intRaw);
        } else {
            if (preg_match(self::PLAIN_DIGITS_PATTERN, $intRaw) !== 1) {
                throw new TerbilangError(
                    TerbilangError::CODE_INVALID_INPUT,
                    'Format Rupiah tidak valid.'
                );
            }
            $cleanInt = $intRaw;
        }

        $normalizedInt = ltrim($cleanInt, '0');
        if ($normalizedInt === '') {
            $normalizedInt = '0';
        }
        TerbilangError::assertMaxDigits($normalizedInt);

        $isZero = $normalizedInt === '0'
            && preg_match(Constants::ZERO_ONLY_PATTERN, $fracRaw) === 1;
        $sign = $isNegative && !$isZero ? '-' : '';

        return $fracRaw !== ''
            ? "{$sign}{$normalizedInt}.{$fracRaw}"
            : "{$sign}{$normalizedInt}";
    }
}
