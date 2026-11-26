<?php

declare(strict_types=1);

namespace IndoTerbilang;

/**
 * Representasi internal angka desimal berbasis string yang telah dinormalisasi.
 */
final class ParsedDecimal
{
    public function __construct(
        public readonly bool $isNegative,
        public readonly string $integer,
        public readonly string $fraction
    ) {
    }
}
