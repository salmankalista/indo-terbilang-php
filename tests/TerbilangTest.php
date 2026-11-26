<?php

declare(strict_types=1);

namespace IndoTerbilang\Tests;

use IndoTerbilang\Terbilang;
use IndoTerbilang\TerbilangError;
use PHPUnit\Framework\TestCase;

use function IndoTerbilang\formatRupiah;
use function IndoTerbilang\parseRupiah;
use function IndoTerbilang\terbilang;
use function IndoTerbilang\terbilangRupiah;

final class TerbilangTest extends TestCase
{
    public function testBasicAndScaleConversions(): void
    {
        self::assertSame('nol', terbilang(0));
        self::assertSame('sebelas', terbilang(11));
        self::assertSame('seribu', terbilang(1000));
        self::assertSame('satu juta seribu', terbilang(1001000));
        self::assertSame('satu miliar', terbilang(1000000000));
        self::assertSame('satu desiliun', Terbilang::terbilang('1' . str_repeat('0', 33)));
    }

    public function testDecimalsAndCurrencyModes(): void
    {
        self::assertSame('tiga koma satu empat', terbilang(3.14));
        self::assertSame('dua belas koma nol lima', terbilang('12.05'));
        self::assertSame('seribu dua ratus lima puluh rupiah lima puluh sen', terbilangRupiah(1250.5));
        self::assertSame('seribu dua ratus lima puluh satu rupiah', terbilangRupiah('1250.996'));
    }

    public function testFormatAndParseRupiah(): void
    {
        self::assertSame('Rp 1.500.000,00', formatRupiah(1500000));
        self::assertSame('Rp 1,5 jt', formatRupiah(1500000, ['compact' => true]));
        self::assertSame('(Rp 750.000)', formatRupiah(-750000, ['decimals' => 0, 'negativeFormat' => 'parentheses']));
        self::assertSame('1500000.50', parseRupiah('Rp 1.500.000,50'));
    }

    public function testErrors(): void
    {
        $this->expectException(TerbilangError::class);
        terbilang(NAN);
    }
}
