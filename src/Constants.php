<?php

declare(strict_types=1);

namespace IndoTerbilang;

/**
 * Konstanta kamus bilangan baku Bahasa Indonesia (EYD V / KBBI) dan batas validasi.
 */
final class Constants
{
    public const MAX_INTEGER_DIGITS = 36;
    public const MAX_EXPONENT_ABS = 100;
    public const ZERO_ONLY_PATTERN = '/\A0*\z/';

    /** @var list<string> */
    public const UNITS = [
        'nol',
        'satu',
        'dua',
        'tiga',
        'empat',
        'lima',
        'enam',
        'tujuh',
        'delapan',
        'sembilan',
    ];

    /** @var list<string> */
    public const SCALES = [
        '',
        'ribu',
        'juta',
        'miliar',
        'triliun',
        'kuadriliun',
        'kuintiliun',
        'sekstiliun',
        'septiliun',
        'oktiliun',
        'noniliun',
        'desiliun',
    ];

    /** @var list<array{power: int, label: string}> */
    public const COMPACT_UNITS = [
        ['power' => 12, 'label' => 'T'],
        ['power' => 9, 'label' => 'M'],
        ['power' => 6, 'label' => 'jt'],
        ['power' => 3, 'label' => 'rb'],
    ];
}
