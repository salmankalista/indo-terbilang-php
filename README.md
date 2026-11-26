# `indo-terbilang` (PHP)

Micro-library PHP 8.1+ modern untuk mengonversi angka menjadi kalimat **terbilang Bahasa Indonesia baku (EYD V / KBBI)** serta memformat dan mem-parsing mata uang **Rupiah (IDR)** secara deterministik — dengan **zero runtime dependencies**.

---

## Fitur Utama

- **Zero Runtime Dependencies:** Hanya membutuhkan PHP `>= 8.1`, tanpa ekstensi `intl` maupun `bcmath`.
- **Dual API (Static Class & Functions):** Dapat dipanggil via `Terbilang::terbilang(...)` maupun fungsi namespace `IndoTerbilang\terbilang(...)`.
- **Presisi Tinggi (`int|float|string`):** Mendukung string nominal skala raksasa hingga **`desiliun`** ($10^{36} - 1$) tanpa terkena batas presisi float/integer.
- **Akurat EYD V / KBBI:** `seribu`, `sebelas`, `seratus`, `satu juta`, ejaan baku `miliar`, dan desimal digit-per-digit (`3.14` $\to$ `"tiga koma satu empat"`).
- **Fail-Loud (`TerbilangError`):** Input invalid (`NaN`, `INF`, string kosong/rusak) melempar `TerbilangError` (turunan `\InvalidArgumentException`) dengan `$err->errorCode`.

---

## Instalasi

### 1. Via Composer

```bash
composer require salmankalista/indo-terbilang
```

Atau tambahkan repository GitHub pada `composer.json` proyek Laravel / Symfony / PHP Anda:

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/salmankalista/indo-terbilang-php"
    }
  ],
  "require": {
    "salmankalista/indo-terbilang": "dev-main"
  }
}
```

### 2. Download / Clone Manual dari GitHub (Tanpa Composer)

- **Download ZIP:** Unduh arsip source code terbaru dari https://github.com/salmankalista/indo-terbilang-php/archive/refs/heads/main.zip (atau **Code $\to$ Download ZIP** di https://github.com/salmankalista/indo-terbilang-php), lalu ekstrak.
- **Atau Clone via Git:**
  ```bash
  git clone https://github.com/salmankalista/indo-terbilang-php.git
  ```
Lalu gunakan `tests/bootstrap.php` (atau daftarkan PSR-4 autoloader `IndoTerbilang\` $\to$ `src/` dan `require 'src/functions.php'`).

---

## Contoh Tampilan Aplikasi Uji (Playground)

Contoh penerapan langsung pada aplikasi uji interaktif berbasis PHP 8.3 (`1250750.50` $\to$ `Rp 1.250.750,50` & `"Satu Juta Dua Ratus Lima Puluh Ribu Tujuh Ratus Lima Puluh Rupiah Lima Puluh Sen"`):

![Demo Playground PHP IndoTerbilang](./docs/playground-php.png)

> **Varian Bahasa Lain:**
> - **TypeScript / JavaScript (npm):** https://github.com/salmankalista/indo-terbilang
> - **Python:** https://github.com/salmankalista/indo-terbilang-python

---

## Quick Start

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use IndoTerbilang\Terbilang;
use function IndoTerbilang\formatRupiah;
use function IndoTerbilang\parseRupiah;
use function IndoTerbilang\terbilang;
use function IndoTerbilang\terbilangRupiah;

echo terbilang(1500000);
// => "satu juta lima ratus ribu"

echo terbilang(1500000, ['style' => 'title', 'suffix' => 'rupiah']);
// => "Satu Juta Lima Ratus Ribu Rupiah"

echo terbilangRupiah('1250.50');
// => "seribu dua ratus lima puluh rupiah lima puluh sen"

echo formatRupiah(1500000);
// => "Rp 1.500.000,00"

echo formatRupiah(1500000, ['compact' => true]);
// => "Rp 1,5 jt"

echo parseRupiah('Rp 1.500.000,50');
// => "1500000.50"

// Atau via Static Class:
echo Terbilang::terbilangRupiah('1500000', ['style' => 'sentence']);
// => "Satu juta lima ratus ribu rupiah"
```

---

## Tutorial Pemakaian Praktis

### Tutorial 1: Generate Invoice / Kwitansi PDF (Laravel / CodeIgniter / Native PHP)

Gunakan tipe `string` untuk kolom `DECIMAL` database agar nilai persis sampai sen tanpa error floating-point:

```php
<?php

use IndoTerbilang\Terbilang;

$totalTagihan = '1250750.50';

$nominal = Terbilang::formatRupiah($totalTagihan);
// => "Rp 1.250.750,50"

$kalimat = Terbilang::terbilangRupiah($totalTagihan, ['style' => 'title']);
// => "Satu Juta Dua Ratus Lima Puluh Ribu Tujuh Ratus Lima Puluh Rupiah Lima Puluh Sen"
```

### Tutorial 2: Memproses Input Form & Menangkap `TerbilangError`

```php
<?php

use IndoTerbilang\Terbilang;
use IndoTerbilang\TerbilangError;

try {
    $clean = Terbilang::parseRupiah('Rp 2.500.000,75'); // => "2500000.75"
    $formatted = Terbilang::formatRupiah($clean);
    $words = Terbilang::terbilangRupiah($clean, ['style' => 'sentence']);
} catch (TerbilangError $e) {
    // Kode error: $e->errorCode ('INVALID_INPUT' | 'NON_FINITE_NUMBER' | 'OUT_OF_RANGE')
    echo "Input tidak valid [{$e->errorCode}]: {$e->getMessage()}";
}
```

### Tutorial 3: Format Akuntansi Kurung & Dashboard Ringkas (`compact`)

```php
<?php

use function IndoTerbilang\formatRupiah;

echo formatRupiah(-750000, ['decimals' => 0, 'negativeFormat' => 'parentheses']);
// => "(Rp 750.000)"

echo formatRupiah(2350000000, ['compact' => true, 'compactDecimals' => 2]);
// => "Rp 2,35 M"
```

---

## Pengujian

```bash
# Jalankan test suite bawaan (zero dependency, langsung via PHP CLI)
php tests/run.php

# Atau jika PHPUnit terpasang via Composer:
./vendor/bin/phpunit
```

---

## Kredit & Referensi

Kaidah penulisan bilangan merujuk pada aturan baku **EYD V / KBBI** (Badan Pengembangan dan Pembinaan Bahasa).

---

## Lisensi

[MIT](./LICENSE) © 2026 salmankalista
