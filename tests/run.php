<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use IndoTerbilang\Parser;
use IndoTerbilang\Rounding;
use IndoTerbilang\Style;
use IndoTerbilang\Terbilang;
use IndoTerbilang\TerbilangError;

use function IndoTerbilang\formatRupiah;
use function IndoTerbilang\parseRupiah;
use function IndoTerbilang\terbilang;
use function IndoTerbilang\terbilangRupiah;

$passed = 0;

function assertSameValue(mixed $expected, mixed $actual, string $label): void
{
    global $passed;
    if ($expected !== $actual) {
        fwrite(
            STDERR,
            "FAIL [{$label}]\n  Expected: " . var_export($expected, true)
            . "\n  Actual:   " . var_export($actual, true) . "\n"
        );
        exit(1);
    }
    $passed++;
}

function assertThrowsTerbilangError(callable $fn, string $expectedCode, string $label): void
{
    global $passed;
    try {
        $fn();
        fwrite(STDERR, "FAIL [{$label}]: expected TerbilangError({$expectedCode}), nothing thrown.\n");
        exit(1);
    } catch (TerbilangError $e) {
        assertSameValue($expectedCode, $e->errorCode, $label . ' errorCode');
    }
}

// 1. Parser & Rounding
assertSameValue('0', Parser::parse(-0.0)->integer, 'negative zero float');
assertSameValue(false, Parser::parse('-0.00')->isNegative, 'negative zero string');
assertSameValue('1' . str_repeat('0', 21), Parser::parse(1e21)->integer, 'float 1e21');
assertSameValue('0000001', Parser::parse(1e-7)->fraction, 'float 1e-7');
assertSameValue('1500000', Parser::parse('1,5e6')->integer, 'string 1,5e6');
assertSameValue('1234', Parser::parse('12.34E-1')->integer . Parser::parse('12.34E-1')->fraction, 'string 12.34E-1');
assertSameValue(['1251', '00'], Rounding::roundDecimal('1250', '996', 2, 'half-up'), 'rounding carry');
assertSameValue(['1000', '00'], Rounding::roundDecimal('999', '995', 2, 'half-up'), 'rounding digit expansion');
assertSameValue(['1250', '99'], Rounding::roundDecimal('1250', '999', 2, 'truncate'), 'rounding truncate');
assertSameValue(['10', ''], Rounding::roundDecimal('9', '5', 0, 'half-up'), 'rounding 0 decimals');

// 2. terbilang core & KBBI rules
assertSameValue('nol', terbilang(0), 'zero');
assertSameValue('nol', terbilang(-0.0), 'negative zero');
assertSameValue('sepuluh', terbilang(10), 'ten');
assertSameValue('sebelas', terbilang(11), 'eleven');
assertSameValue('seratus sebelas', terbilang(111), '111');
assertSameValue('seribu', terbilang(1000), '1000');
assertSameValue('seribu satu', terbilang(1001), '1001');
assertSameValue('dua puluh satu ribu', terbilang(21000), '21000');
assertSameValue('seratus satu ribu', terbilang(101000), '101000');
assertSameValue('satu juta', terbilang(1000000), '1000000');
assertSameValue('satu juta seribu', terbilang(1001000), '1001000');
assertSameValue('satu miliar', terbilang(1000000000), '1000000000');
assertSameValue('satu desiliun', terbilang('1' . str_repeat('0', 33)), 'desiliun');
assertSameValue('seratus desiliun', terbilang('1' . str_repeat('0', 35)), '100 desiliun');
assertSameValue('tiga koma satu empat', terbilang(3.14), 'decimal 3.14');
assertSameValue('dua belas koma nol lima', terbilang('12.05'), 'decimal 12.05');
assertSameValue('dua belas koma lima nol', terbilang('12.50'), 'decimal 12.50');
assertSameValue(
    'dua belas koma lima',
    terbilang('12.50', ['trimTrailingDecimalZeros' => true]),
    'decimal trim zeros'
);
assertSameValue('minus seribu lima ratus', terbilang(-1500), 'negative');
assertSameValue(
    'Terbilang: Satu Juta Lima Ratus Ribu Rupiah',
    terbilang(1500000, ['style' => 'title', 'prefix' => 'Terbilang:', 'suffix' => 'rupiah']),
    'style title + affixes'
);
assertSameValue('SATU RIBU', Style::apply('satu ribu', 'upper'), 'style upper');
assertSameValue('Satu ribu', Style::apply('satu ribu', 'sentence'), 'style sentence');

// 3. terbilangRupiah
assertSameValue('nol rupiah', terbilangRupiah(0), 'rupiah zero');
assertSameValue('seribu rupiah', terbilangRupiah(1000), 'rupiah 1000');
assertSameValue(
    'seribu dua ratus lima puluh rupiah lima puluh sen',
    terbilangRupiah(1250.5),
    'rupiah sen'
);
assertSameValue(
    'seribu dua ratus lima puluh rupiah lima sen',
    terbilangRupiah('1250.05'),
    'rupiah 05 sen'
);
assertSameValue('nol rupiah', terbilangRupiah('-0.001'), 'rupiah -0.001 rounds to zero');
assertSameValue('seribu dua ratus lima puluh satu rupiah', terbilangRupiah('1250.996'), 'rupiah carry');
assertSameValue(
    'Seribu dua ratus lima puluh satu rupiah',
    Terbilang::terbilangRupiah(1250.6, ['includeSen' => false, 'style' => 'sentence']),
    'rupiah no sen'
);

// 4. formatRupiah
assertSameValue('Rp 0,00', formatRupiah(0), 'format zero');
assertSameValue('Rp 1.500.000,00', formatRupiah(1500000), 'format 1.5M');
assertSameValue('Rp 1.500.000', formatRupiah(1500000, ['decimals' => 0]), 'format 0 dec');
assertSameValue('Rp 1.500,5', formatRupiah('1500.50', ['decimals' => 'auto']), 'format auto');
assertSameValue('-Rp 1.500.000,00', formatRupiah(-1500000), 'format minus');
assertSameValue(
    '(Rp 1.500.000,00)',
    formatRupiah(-1500000, ['negativeFormat' => 'parentheses']),
    'format parentheses'
);
assertSameValue('Rp 0,00', formatRupiah('-0.001'), 'format -0.001');
assertSameValue('Rp 500', formatRupiah(500, ['compact' => true]), 'compact 500');
assertSameValue('Rp 1,5 jt', formatRupiah(1500000, ['compact' => true]), 'compact 1.5 jt');
assertSameValue(
    'Rp 2,35 M',
    formatRupiah(2350000000, ['compact' => true, 'compactDecimals' => 2]),
    'compact 2.35 M'
);
assertSameValue('Rp 1 rb', formatRupiah('999.96', ['compact' => true]), 'compact 999.96 -> 1 rb');
assertSameValue('Rp 1 jt', formatRupiah(999990, ['compact' => true]), 'compact 999990 -> 1 jt');

// 5. parseRupiah
assertSameValue('1500000.50', parseRupiah('Rp 1.500.000,50'), 'parseRp standard');
assertSameValue('1500000', parseRupiah('Rp1.500.000'), 'parseRp no space');
assertSameValue('-500000.25', parseRupiah('(Rp 500.000,25)'), 'parseRp parentheses');
assertSameValue('0.00', parseRupiah('(Rp 0,00)'), 'parseRp zero parentheses');
assertSameValue(
    'satu juta lima ratus ribu rupiah lima puluh sen',
    terbilangRupiah(parseRupiah('Rp 1.500.000,50')),
    'parseRp -> terbilangRupiah pipeline'
);

// 6. Error handling & trailing newline rejection
assertThrowsTerbilangError(static fn () => terbilang(NAN), TerbilangError::CODE_NON_FINITE_NUMBER, 'NAN');
assertThrowsTerbilangError(static fn () => terbilang(INF), TerbilangError::CODE_NON_FINITE_NUMBER, 'INF');
assertThrowsTerbilangError(static fn () => terbilang('   '), TerbilangError::CODE_INVALID_INPUT, 'empty');
assertSameValue('seratus dua puluh tiga', terbilang("  123\n"), 'trimmed outer whitespace');
assertThrowsTerbilangError(static fn () => terbilang("123\n4"), TerbilangError::CODE_INVALID_INPUT, 'internal newline');
assertThrowsTerbilangError(static fn () => terbilang("1e\n2"), TerbilangError::CODE_INVALID_INPUT, 'exponent internal newline');
assertThrowsTerbilangError(static fn () => terbilang('1.500.000'), TerbilangError::CODE_INVALID_INPUT, 'grouped dots');
assertThrowsTerbilangError(static fn () => Parser::parse(true), TerbilangError::CODE_INVALID_INPUT, 'bool input');
assertThrowsTerbilangError(static fn () => terbilang('1' . str_repeat('0', 36)), TerbilangError::CODE_OUT_OF_RANGE, '37 digits');
assertThrowsTerbilangError(static fn () => terbilang('1e101'), TerbilangError::CODE_OUT_OF_RANGE, 'exp > 100');
assertThrowsTerbilangError(static fn () => parseRupiah('Rp 1.50.000'), TerbilangError::CODE_INVALID_INPUT, 'bad rp grouping');
assertThrowsTerbilangError(static fn () => parseRupiah('(-Rp 500)'), TerbilangError::CODE_INVALID_INPUT, 'double negative rp');
assertThrowsTerbilangError(static fn () => formatRupiah(1000, ['decimals' => -1]), TerbilangError::CODE_INVALID_INPUT, 'bad decimals');

echo "PHP test suite passed! ({$passed} assertions)\n";
