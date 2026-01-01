# Accountjoo

Svenskt bokföringssystem byggt med Laravel 12 och Livewire 3. Systemet stödjer dubbel bokföring enligt svensk standard med BAS-kontoplan, fakturering, bankimport och rapportgenerering.

## Funktioner

- **Dubbel bokföring** - Verifikationer med balanserade debet/kredit-transaktioner
- **BAS-kontoplan** - Svensk standardkontoplan (1000-8999) med momskoder
- **Fakturering** - Skapa och hantera kundfakturor med PDF-generering och OCR-nummer
- **Bankimport** - Importera banktransaktioner och matcha mot fakturor
- **Momsrapport** - Beräkning av utgående och ingående moms
- **SIE-stöd** - Import och export av SIE-filer (SIE1, SIE2, SIE4)
- **Rapporter** - Huvudbok, journal, resultaträkning, balansräkning, årsredovisning
- **PDF-export** - Alla rapporter kan exporteras som PDF
- **Dokumenthantering** - Bifoga verifikationer med OCR-textutvinning
- **Multi-tenant** - Stöd för flera organisationer

## Krav

- PHP 8.2+
- Composer
- Node.js & npm
- SQLite/MySQL/PostgreSQL
- Tesseract OCR (valfritt, för dokumentigenkänning)

## Installation

```bash
# Klona repot
git clone <repo-url>
cd accountjoo

# Kör setup-scriptet (installerar beroenden, skapar .env, kör migrations)
composer setup

# Eller manuellt:
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

## Utveckling

```bash
# Starta utvecklingsservrar (Laravel, queue, logs, Vite)
composer dev
```

Detta startar:
- Laravel utvecklingsserver på http://localhost:8000
- Queue worker för bakgrundsjobb
- Pail för loggvisning
- Vite för hot-reload av frontend

## Testning

```bash
# Kör alla tester
composer test

# Kör specifik testfil
php artisan test tests/Feature/Models/VoucherTest.php

# Kör specifikt test
php artisan test --filter=test_voucher_is_balanced
```

## Kontoplan

Systemet använder svensk BAS-kontoplan:

| Intervall | Typ |
|-----------|-----|
| 1000-1999 | Tillgångar |
| 2000-2999 | Eget kapital och skulder |
| 3000-3999 | Intäkter |
| 4000-8999 | Kostnader |

Momskonton:
- 2610 - Utgående moms 25%
- 2620 - Utgående moms 12%
- 2630 - Utgående moms 6%
- 2640 - Ingående moms

## SIE-format

Systemet stödjer import och export av SIE-filer:

- **SIE1** - Årssaldon
- **SIE2** - Periodsaldon
- **SIE4** - Komplett med verifikationer

## Teknikstack

- **Backend:** Laravel 12, PHP 8.2+
- **Frontend:** Livewire 3, Volt, Tailwind CSS
- **Databas:** SQLite (dev), MySQL/PostgreSQL (prod)
- **PDF:** DomPDF
- **OCR:** Tesseract (valfritt)
- **Testning:** Pest PHP

## Licens

MIT
