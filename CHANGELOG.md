# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-11-26

### Added
- `Terbilang::terbilang()` dan fungsi `IndoTerbilang\terbilang()`: Konversi angka (`int|float|string`) ke kalimat terbilang Bahasa Indonesia baku (EYD V / KBBI) dari `0` hingga skala `desiliun` ($10^{36}-1$).
- `Terbilang::terbilangRupiah()` dan `IndoTerbilang\terbilangRupiah()`: Konversi nominal ke kalimat terbilang Rupiah lengkap dengan sen dan pembulatan eksak berbasis string (`half-up` / `truncate`).
- `Terbilang::formatRupiah()` dan `IndoTerbilang\formatRupiah()`: Pemformat mata uang Rupiah deterministik (tanpa ekstensi `intl`) dengan opsi desimal, format negatif minus/kurung, dan notasi ringkas `compact` (`rb`, `jt`, `M`, `T`).
- `Terbilang::parseRupiah()` dan `IndoTerbilang\parseRupiah()`: Parser aman untuk mengekstrak string format Rupiah menjadi string numerik kanonik.
- `TerbilangError`: Exception turunan `\InvalidArgumentException` dengan kode terstruktur (`INVALID_INPUT`, `NON_FINITE_NUMBER`, `OUT_OF_RANGE`).
