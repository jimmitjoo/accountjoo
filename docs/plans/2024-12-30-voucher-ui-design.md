# Verifikat UI Design

## Översikt

Livewire-komponenter för att hantera verifikat och transaktioner i bokföringssystemet.

## Komponentstruktur

```
app/Livewire/
├── Vouchers/
│   ├── VoucherIndex.php      # Lista med filter och sökning
│   ├── VoucherCreate.php     # Skapa nytt verifikat
│   ├── VoucherEdit.php       # Redigera verifikat
│   └── VoucherRow.php        # Transaktionsrad (återanvändbar)
└── Components/
    └── AccountSelect.php     # Autokompletterande kontoväljare
```

## VoucherIndex

Huvudvy med verifikatlista.

### Funktionalitet
- Tabell: datum, nummer, beskrivning, debet/kredit totalt, balansstatus
- Filter: datumintervall, konto, sökfält för beskrivning
- Paginering: 25 verifikat per sida
- Klick på rad öppnar redigering

### Wireframe
```
┌─────────────────────────────────────────────────────────────┐
│ Verifikat                                    [+ Nytt]       │
├─────────────────────────────────────────────────────────────┤
│ Från: [2024-01-01] Till: [2024-12-31]  Konto: [____] 🔍[__] │
├─────────────────────────────────────────────────────────────┤
│ Nr  │ Datum      │ Beskrivning        │ Debet    │ Kredit  │
│ 001 │ 2024-01-15 │ Kontorsmaterial    │ 1 250,00 │ 1 250,00│
│ 002 │ 2024-01-18 │ Kundfaktura #1     │ 12 500,00│ 12 500,00│
└─────────────────────────────────────────────────────────────┘
```

## VoucherCreate / VoucherEdit

Formulär för att skapa och redigera verifikat.

### Funktionalitet
- Huvud: verifikatnummer (auto), datum, beskrivning
- Transaktionstabell: konto, beskrivning, debet, kredit
- Lägg till/ta bort rader dynamiskt
- Balansindikator som visar om debet = kredit
- Spara-knapp disabled om inte balanserad
- Redigering tillåten inom olåst räkenskapsår

### Wireframe
```
┌─────────────────────────────────────────────────────────────┐
│ Verifikat #003                               [Spara][Avbryt]│
├─────────────────────────────────────────────────────────────┤
│ Datum: [2024-01-20]  Beskrivning: [Inköp kontorsmaterial]   │
├─────────────────────────────────────────────────────────────┤
│ Konto          │ Beskrivning    │ Debet    │ Kredit   │     │
│ [5410 Förbruk] │ [Papper]       │ [1000,00]│ [      ] │ [×] │
│ [2640 Ing moms]│ [Moms]         │ [ 250,00]│ [      ] │ [×] │
│ [1930 Bank]    │ [Betalning]    │ [      ] │ [1250,00]│ [×] │
│                        [+ Lägg till rad]                    │
├─────────────────────────────────────────────────────────────┤
│ Balans: ✓ Debet: 1 250,00  Kredit: 1 250,00                │
└─────────────────────────────────────────────────────────────┘
```

## AccountSelect

Återanvändbar kontoväljare.

### Funktionalitet
- Sökbar dropdown med kontonummer + namn
- Filtrera på kontotyp (tillgång/skuld/intäkt/kostnad)
- Visar bara aktiva konton inom vald organisation

## Validering

### Verifikat
- Datum inom valt räkenskapsår
- Räkenskapsåret ej låst
- Verifikatnummer autogenererat (högsta + 1)

### Transaktioner
- Minst 2 rader
- Varje rad: konto + minst ett belopp
- Summa debet = summa kredit exakt
- Belopp avrundas till 2 decimaler

## Felhantering

- Inline-felmeddelanden under fält
- Balansindikator röd vid obalans
- Spara disabled med tooltip
- Bekräftelse vid radering
- Varning vid osparade ändringar

## Routes

```
GET  /vouchers              → VoucherIndex
GET  /vouchers/create       → VoucherCreate
GET  /vouchers/{id}/edit    → VoucherEdit
POST /vouchers              → VoucherCreate (store)
PUT  /vouchers/{id}         → VoucherEdit (update)
DELETE /vouchers/{id}       → VoucherEdit (destroy)
```

## Behörigheter

- Kräver inloggning
- Användare måste tillhöra organisationen
- Organisation vald via session

## Livewire-interaktioner

- `wire:model.live` på filter → direktuppdatering
- `wire:model.blur` på belopp → balansräkning
- Debounce på kontoväljare sökning
