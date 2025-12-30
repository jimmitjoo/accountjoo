<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Organization;
use Illuminate\Database\Seeder;

class BasAccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = $this->getBasAccounts();

        // Seed for all organizations, or create a method to seed for a specific org
        Organization::all()->each(function ($organization) use ($accounts) {
            $this->seedAccountsForOrganization($organization, $accounts);
        });
    }

    /**
     * Public method to seed accounts for a specific organization.
     */
    public function seedForOrganization(Organization $organization): void
    {
        $this->seedAccountsForOrganization($organization);
    }

    public function seedAccountsForOrganization(Organization $organization, ?array $accounts = null): void
    {
        $accounts = $accounts ?? $this->getBasAccounts();

        foreach ($accounts as $account) {
            Account::firstOrCreate(
                [
                    'organization_id' => $organization->id,
                    'number' => $account['number'],
                ],
                [
                    'name' => $account['name'],
                    'type' => $account['type'],
                    'vat_code' => $account['vat_code'] ?? null,
                    'is_active' => true,
                ]
            );
        }
    }

    private function getBasAccounts(): array
    {
        return [
            // TILLGÅNGAR (1000-1999)
            // Immateriella anläggningstillgångar
            ['number' => '1010', 'name' => 'Balanserade utgifter för utvecklingsarbeten', 'type' => 'asset'],
            ['number' => '1019', 'name' => 'Ack avskr balanserade utgifter', 'type' => 'asset'],
            ['number' => '1030', 'name' => 'Patent', 'type' => 'asset'],
            ['number' => '1039', 'name' => 'Ack avskr patent', 'type' => 'asset'],

            // Materiella anläggningstillgångar
            ['number' => '1110', 'name' => 'Byggnader', 'type' => 'asset'],
            ['number' => '1119', 'name' => 'Ack avskr byggnader', 'type' => 'asset'],
            ['number' => '1130', 'name' => 'Mark', 'type' => 'asset'],
            ['number' => '1210', 'name' => 'Maskiner och inventarier', 'type' => 'asset'],
            ['number' => '1219', 'name' => 'Ack avskr maskiner och inventarier', 'type' => 'asset'],
            ['number' => '1220', 'name' => 'Inventarier och verktyg', 'type' => 'asset'],
            ['number' => '1229', 'name' => 'Ack avskr inventarier och verktyg', 'type' => 'asset'],
            ['number' => '1230', 'name' => 'Installationer', 'type' => 'asset'],
            ['number' => '1239', 'name' => 'Ack avskr installationer', 'type' => 'asset'],
            ['number' => '1250', 'name' => 'Datorer', 'type' => 'asset'],
            ['number' => '1259', 'name' => 'Ack avskr datorer', 'type' => 'asset'],

            // Finansiella anläggningstillgångar
            ['number' => '1310', 'name' => 'Andelar i koncernföretag', 'type' => 'asset'],
            ['number' => '1320', 'name' => 'Långfristiga fordringar hos koncernföretag', 'type' => 'asset'],
            ['number' => '1380', 'name' => 'Andra långfristiga fordringar', 'type' => 'asset'],

            // Varulager
            ['number' => '1410', 'name' => 'Lager av råvaror', 'type' => 'asset'],
            ['number' => '1420', 'name' => 'Lager av tillsatsmaterial', 'type' => 'asset'],
            ['number' => '1440', 'name' => 'Lager av handelsvaror', 'type' => 'asset'],
            ['number' => '1460', 'name' => 'Produkter i arbete', 'type' => 'asset'],
            ['number' => '1470', 'name' => 'Färdiga varor', 'type' => 'asset'],

            // Kundfordringar
            ['number' => '1510', 'name' => 'Kundfordringar', 'type' => 'asset'],
            ['number' => '1519', 'name' => 'Värdereglering kundfordringar', 'type' => 'asset'],

            // Övriga fordringar
            ['number' => '1610', 'name' => 'Fordringar hos anställda', 'type' => 'asset'],
            ['number' => '1630', 'name' => 'Avräkning för skatter och avgifter', 'type' => 'asset'],
            ['number' => '1650', 'name' => 'Momsfordran', 'type' => 'asset'],

            // Förutbetalda kostnader
            ['number' => '1710', 'name' => 'Förutbetalda hyreskostnader', 'type' => 'asset'],
            ['number' => '1730', 'name' => 'Förutbetalda försäkringspremier', 'type' => 'asset'],
            ['number' => '1790', 'name' => 'Övriga förutbetalda kostnader', 'type' => 'asset'],

            // Kassa och bank
            ['number' => '1910', 'name' => 'Kassa', 'type' => 'asset'],
            ['number' => '1920', 'name' => 'Plusgiro', 'type' => 'asset'],
            ['number' => '1930', 'name' => 'Företagskonto/checkkonto', 'type' => 'asset'],
            ['number' => '1940', 'name' => 'Övriga bankkonton', 'type' => 'asset'],

            // EGET KAPITAL OCH SKULDER (2000-2999)
            // Eget kapital
            ['number' => '2010', 'name' => 'Eget kapital', 'type' => 'equity'],
            ['number' => '2013', 'name' => 'Övriga egna uttag', 'type' => 'equity'],
            ['number' => '2018', 'name' => 'Övriga egna insättningar', 'type' => 'equity'],
            ['number' => '2019', 'name' => 'Årets resultat', 'type' => 'equity'],
            ['number' => '2081', 'name' => 'Aktiekapital', 'type' => 'equity'],
            ['number' => '2085', 'name' => 'Uppskrivningsfond', 'type' => 'equity'],
            ['number' => '2086', 'name' => 'Reservfond', 'type' => 'equity'],
            ['number' => '2090', 'name' => 'Fritt eget kapital', 'type' => 'equity'],
            ['number' => '2091', 'name' => 'Balanserad vinst eller förlust', 'type' => 'equity'],
            ['number' => '2098', 'name' => 'Vinst eller förlust från föregående år', 'type' => 'equity'],
            ['number' => '2099', 'name' => 'Årets resultat', 'type' => 'equity'],

            // Obeskattade reserver
            ['number' => '2110', 'name' => 'Periodiseringsfonder', 'type' => 'liability'],
            ['number' => '2150', 'name' => 'Ackumulerade överavskrivningar', 'type' => 'liability'],

            // Avsättningar
            ['number' => '2210', 'name' => 'Avsättningar för pensioner', 'type' => 'liability'],
            ['number' => '2250', 'name' => 'Övriga avsättningar', 'type' => 'liability'],

            // Långfristiga skulder
            ['number' => '2310', 'name' => 'Obligations- och förlagslån', 'type' => 'liability'],
            ['number' => '2330', 'name' => 'Checkräkningskredit', 'type' => 'liability'],
            ['number' => '2350', 'name' => 'Övriga skulder till kreditinstitut', 'type' => 'liability'],
            ['number' => '2390', 'name' => 'Övriga långfristiga skulder', 'type' => 'liability'],

            // Kortfristiga skulder
            ['number' => '2410', 'name' => 'Kortfristiga skulder till kreditinstitut', 'type' => 'liability'],
            ['number' => '2420', 'name' => 'Förskott från kunder', 'type' => 'liability'],
            ['number' => '2440', 'name' => 'Leverantörsskulder', 'type' => 'liability'],

            // Skatteskulder
            ['number' => '2510', 'name' => 'Skatteskulder', 'type' => 'liability'],

            // Moms
            ['number' => '2610', 'name' => 'Utgående moms 25%', 'type' => 'liability', 'vat_code' => '25'],
            ['number' => '2620', 'name' => 'Utgående moms 12%', 'type' => 'liability', 'vat_code' => '12'],
            ['number' => '2630', 'name' => 'Utgående moms 6%', 'type' => 'liability', 'vat_code' => '6'],
            ['number' => '2640', 'name' => 'Ingående moms', 'type' => 'asset'],
            ['number' => '2650', 'name' => 'Redovisningskonto för moms', 'type' => 'liability'],

            // Personalens skatter och avgifter
            ['number' => '2710', 'name' => 'Personalskatt', 'type' => 'liability'],
            ['number' => '2730', 'name' => 'Lagstadgade sociala avgifter', 'type' => 'liability'],
            ['number' => '2731', 'name' => 'Avräkning sociala avgifter', 'type' => 'liability'],
            ['number' => '2910', 'name' => 'Upplupna löner', 'type' => 'liability'],
            ['number' => '2920', 'name' => 'Upplupna semesterlöner', 'type' => 'liability'],
            ['number' => '2940', 'name' => 'Upplupna lagstadgade sociala avgifter', 'type' => 'liability'],
            ['number' => '2990', 'name' => 'Övriga upplupna kostnader', 'type' => 'liability'],

            // INTÄKTER (3000-3999)
            // Försäljning varor
            ['number' => '3001', 'name' => 'Försäljning varor 25% moms', 'type' => 'revenue', 'vat_code' => '25'],
            ['number' => '3002', 'name' => 'Försäljning varor 12% moms', 'type' => 'revenue', 'vat_code' => '12'],
            ['number' => '3003', 'name' => 'Försäljning varor 6% moms', 'type' => 'revenue', 'vat_code' => '6'],
            ['number' => '3004', 'name' => 'Försäljning varor momsfri', 'type' => 'revenue', 'vat_code' => '0'],

            // Försäljning tjänster
            ['number' => '3010', 'name' => 'Försäljning tjänster', 'type' => 'revenue'],
            ['number' => '3011', 'name' => 'Försäljning tjänster 25% moms', 'type' => 'revenue', 'vat_code' => '25'],
            ['number' => '3012', 'name' => 'Försäljning tjänster 12% moms', 'type' => 'revenue', 'vat_code' => '12'],
            ['number' => '3013', 'name' => 'Försäljning tjänster 6% moms', 'type' => 'revenue', 'vat_code' => '6'],
            ['number' => '3014', 'name' => 'Försäljning tjänster momsfri', 'type' => 'revenue', 'vat_code' => '0'],

            // Export
            ['number' => '3105', 'name' => 'Försäljning varor utanför EU', 'type' => 'revenue'],
            ['number' => '3106', 'name' => 'Försäljning tjänster utanför EU', 'type' => 'revenue'],
            ['number' => '3108', 'name' => 'Försäljning varor inom EU', 'type' => 'revenue'],

            // Övriga intäkter
            ['number' => '3510', 'name' => 'Fakturerade frakter', 'type' => 'revenue'],
            ['number' => '3540', 'name' => 'Fakturerade tull och speditionskostnader', 'type' => 'revenue'],
            ['number' => '3590', 'name' => 'Övriga fakturerade kostnader', 'type' => 'revenue'],
            ['number' => '3740', 'name' => 'Öres- och kronutjämning', 'type' => 'revenue'],
            ['number' => '3960', 'name' => 'Valutakursvinster', 'type' => 'revenue'],
            ['number' => '3990', 'name' => 'Övriga rörelseintäkter', 'type' => 'revenue'],

            // KOSTNADER (4000-8999)
            // Varuinköp
            ['number' => '4010', 'name' => 'Inköp varor 25% moms', 'type' => 'expense', 'vat_code' => '25'],
            ['number' => '4012', 'name' => 'Inköp varor 12% moms', 'type' => 'expense', 'vat_code' => '12'],
            ['number' => '4013', 'name' => 'Inköp varor 6% moms', 'type' => 'expense', 'vat_code' => '6'],
            ['number' => '4014', 'name' => 'Inköp varor momsfri', 'type' => 'expense', 'vat_code' => '0'],
            ['number' => '4056', 'name' => 'Inköp varor från EU', 'type' => 'expense'],
            ['number' => '4060', 'name' => 'Inköp varor utanför EU', 'type' => 'expense'],
            ['number' => '4531', 'name' => 'Inköp tjänster från EU', 'type' => 'expense'],
            ['number' => '4535', 'name' => 'Inköp tjänster utanför EU', 'type' => 'expense'],

            // Lokalkostnader
            ['number' => '5010', 'name' => 'Lokalhyra', 'type' => 'expense'],
            ['number' => '5020', 'name' => 'El för belysning', 'type' => 'expense'],
            ['number' => '5030', 'name' => 'Värme', 'type' => 'expense'],
            ['number' => '5040', 'name' => 'Vatten och avlopp', 'type' => 'expense'],
            ['number' => '5050', 'name' => 'Lokaltillbehör', 'type' => 'expense'],
            ['number' => '5060', 'name' => 'Städning och renhållning', 'type' => 'expense'],
            ['number' => '5070', 'name' => 'Reparation och underhåll av lokaler', 'type' => 'expense'],
            ['number' => '5090', 'name' => 'Övriga lokalkostnader', 'type' => 'expense'],

            // Förbrukningsinventarier
            ['number' => '5410', 'name' => 'Förbrukningsinventarier', 'type' => 'expense'],
            ['number' => '5420', 'name' => 'Programvaror', 'type' => 'expense'],
            ['number' => '5460', 'name' => 'Förbrukningsmaterial', 'type' => 'expense'],
            ['number' => '5480', 'name' => 'Arbetskläder och skyddsmaterial', 'type' => 'expense'],

            // Reparationer
            ['number' => '5510', 'name' => 'Reparation och underhåll maskiner', 'type' => 'expense'],
            ['number' => '5520', 'name' => 'Reparation och underhåll inventarier', 'type' => 'expense'],
            ['number' => '5550', 'name' => 'Reparation och underhåll datorer', 'type' => 'expense'],

            // Kostnader för transportmedel
            ['number' => '5610', 'name' => 'Personbilskostnader', 'type' => 'expense'],
            ['number' => '5611', 'name' => 'Drivmedel för personbilar', 'type' => 'expense'],
            ['number' => '5612', 'name' => 'Försäkring och skatt för personbilar', 'type' => 'expense'],
            ['number' => '5613', 'name' => 'Reparation och underhåll personbilar', 'type' => 'expense'],
            ['number' => '5615', 'name' => 'Leasing av personbilar', 'type' => 'expense'],

            // Frakter och transporter
            ['number' => '5710', 'name' => 'Frakt och transport', 'type' => 'expense'],
            ['number' => '5720', 'name' => 'Tull och speditionskostnader', 'type' => 'expense'],

            // Resekostnader
            ['number' => '5800', 'name' => 'Resekostnader', 'type' => 'expense'],
            ['number' => '5810', 'name' => 'Biljetter', 'type' => 'expense'],
            ['number' => '5820', 'name' => 'Hyrbilskostnader', 'type' => 'expense'],
            ['number' => '5830', 'name' => 'Kost och logi', 'type' => 'expense'],
            ['number' => '5890', 'name' => 'Övriga resekostnader', 'type' => 'expense'],

            // Reklam och PR
            ['number' => '5910', 'name' => 'Annonsering', 'type' => 'expense'],
            ['number' => '5920', 'name' => 'Reklamtrycksaker', 'type' => 'expense'],
            ['number' => '5930', 'name' => 'Reklamgåvor', 'type' => 'expense'],
            ['number' => '5940', 'name' => 'Utställningar och mässor', 'type' => 'expense'],
            ['number' => '5990', 'name' => 'Övriga försäljningskostnader', 'type' => 'expense'],

            // Kontorsmaterial
            ['number' => '6100', 'name' => 'Kontorsmaterial', 'type' => 'expense'],
            ['number' => '6110', 'name' => 'Kontorsmaterial och trycksaker', 'type' => 'expense'],
            ['number' => '6150', 'name' => 'Datorkostnader', 'type' => 'expense'],

            // Tele och post
            ['number' => '6200', 'name' => 'Telefon och internet', 'type' => 'expense'],
            ['number' => '6210', 'name' => 'Telekommunikation', 'type' => 'expense'],
            ['number' => '6230', 'name' => 'Datakommunikation', 'type' => 'expense'],
            ['number' => '6250', 'name' => 'Postbefordran', 'type' => 'expense'],

            // Försäkringar
            ['number' => '6310', 'name' => 'Företagsförsäkringar', 'type' => 'expense'],
            ['number' => '6320', 'name' => 'Självrisker försäkringsskador', 'type' => 'expense'],
            ['number' => '6330', 'name' => 'Ansvarsförsäkring', 'type' => 'expense'],
            ['number' => '6340', 'name' => 'Rättsskyddsförsäkring', 'type' => 'expense'],
            ['number' => '6350', 'name' => 'Pensionsförsäkring enskild firma', 'type' => 'expense'],

            // Övriga kostnader
            ['number' => '6410', 'name' => 'Styrelsearvoden', 'type' => 'expense'],
            ['number' => '6420', 'name' => 'Ersättningar till revisor', 'type' => 'expense'],
            ['number' => '6530', 'name' => 'Redovisningstjänster', 'type' => 'expense'],
            ['number' => '6540', 'name' => 'Konsultarvoden', 'type' => 'expense'],
            ['number' => '6550', 'name' => 'Konsultarvoden skattefria', 'type' => 'expense'],
            ['number' => '6570', 'name' => 'Bankkostnader', 'type' => 'expense'],
            ['number' => '6590', 'name' => 'Övriga externa tjänster', 'type' => 'expense'],

            ['number' => '6970', 'name' => 'Tidningar, tidskrifter och böcker', 'type' => 'expense'],
            ['number' => '6980', 'name' => 'Föreningsavgifter', 'type' => 'expense'],
            ['number' => '6991', 'name' => 'Övriga externa kostnader, avdragsgilla', 'type' => 'expense'],
            ['number' => '6992', 'name' => 'Övriga externa kostnader, ej avdragsgilla', 'type' => 'expense'],

            // Personalkostnader
            ['number' => '7010', 'name' => 'Löner till kollektivanställda', 'type' => 'expense'],
            ['number' => '7210', 'name' => 'Löner till tjänstemän', 'type' => 'expense'],
            ['number' => '7220', 'name' => 'Löner till företagsledare', 'type' => 'expense'],
            ['number' => '7230', 'name' => 'Provision', 'type' => 'expense'],
            ['number' => '7285', 'name' => 'Personalrepresentation', 'type' => 'expense'],
            ['number' => '7290', 'name' => 'Övriga kontanta ersättningar', 'type' => 'expense'],
            ['number' => '7310', 'name' => 'Kontanta extraersättningar', 'type' => 'expense'],
            ['number' => '7320', 'name' => 'Traktamenten skattefria', 'type' => 'expense'],
            ['number' => '7321', 'name' => 'Traktamenten skattepliktiga', 'type' => 'expense'],
            ['number' => '7322', 'name' => 'Skattefria bilersättningar', 'type' => 'expense'],
            ['number' => '7323', 'name' => 'Skattepliktiga bilersättningar', 'type' => 'expense'],
            ['number' => '7331', 'name' => 'Skattefria ersättningar', 'type' => 'expense'],
            ['number' => '7332', 'name' => 'Skattepliktiga ersättningar', 'type' => 'expense'],
            ['number' => '7381', 'name' => 'Kostnader för personalrepresentation', 'type' => 'expense'],
            ['number' => '7382', 'name' => 'Personalrepresentation, ej avdragsgill', 'type' => 'expense'],
            ['number' => '7385', 'name' => 'Kostnader för fri kost', 'type' => 'expense'],
            ['number' => '7399', 'name' => 'Övriga kostnadsersättningar', 'type' => 'expense'],
            ['number' => '7410', 'name' => 'Pensionsförsäkringspremier', 'type' => 'expense'],
            ['number' => '7510', 'name' => 'Arbetsgivaravgifter', 'type' => 'expense'],
            ['number' => '7511', 'name' => 'Arbetsgivaravgifter kollektivanställda', 'type' => 'expense'],
            ['number' => '7512', 'name' => 'Arbetsgivaravgifter tjänstemän', 'type' => 'expense'],
            ['number' => '7519', 'name' => 'Arbetsgivaravgifter övrigt', 'type' => 'expense'],
            ['number' => '7530', 'name' => 'Särskild löneskatt', 'type' => 'expense'],
            ['number' => '7570', 'name' => 'Premie för arbetsmarknadsförsäkring', 'type' => 'expense'],
            ['number' => '7610', 'name' => 'Utbildning', 'type' => 'expense'],
            ['number' => '7620', 'name' => 'Sjuk- och hälsovård', 'type' => 'expense'],
            ['number' => '7631', 'name' => 'Personalrepresentation avdragsgill', 'type' => 'expense'],
            ['number' => '7632', 'name' => 'Personalrepresentation ej avdragsgill', 'type' => 'expense'],
            ['number' => '7690', 'name' => 'Övriga personalkostnader', 'type' => 'expense'],

            // Avskrivningar
            ['number' => '7810', 'name' => 'Avskrivningar på immateriella tillgångar', 'type' => 'expense'],
            ['number' => '7820', 'name' => 'Avskrivningar på byggnader', 'type' => 'expense'],
            ['number' => '7830', 'name' => 'Avskrivningar på maskiner och inventarier', 'type' => 'expense'],
            ['number' => '7832', 'name' => 'Avskrivningar på datorer', 'type' => 'expense'],
            ['number' => '7834', 'name' => 'Avskrivningar på bilar', 'type' => 'expense'],

            // Övriga rörelsekostnader
            ['number' => '7960', 'name' => 'Valutakursförluster', 'type' => 'expense'],
            ['number' => '7970', 'name' => 'Förlust vid avyttring av maskiner', 'type' => 'expense'],
            ['number' => '7990', 'name' => 'Övriga rörelsekostnader', 'type' => 'expense'],

            // Finansiella intäkter och kostnader
            ['number' => '8310', 'name' => 'Ränteintäkter från omsättningstillgångar', 'type' => 'revenue'],
            ['number' => '8314', 'name' => 'Skattefria ränteintäkter', 'type' => 'revenue'],
            ['number' => '8390', 'name' => 'Övriga finansiella intäkter', 'type' => 'revenue'],
            ['number' => '8410', 'name' => 'Räntekostnader för långfristiga skulder', 'type' => 'expense'],
            ['number' => '8420', 'name' => 'Räntekostnader för kortfristiga skulder', 'type' => 'expense'],
            ['number' => '8422', 'name' => 'Dröjsmålsräntor för leverantörsskulder', 'type' => 'expense'],
            ['number' => '8423', 'name' => 'Räntekostnader för skatter och avgifter', 'type' => 'expense'],
            ['number' => '8490', 'name' => 'Övriga finansiella kostnader', 'type' => 'expense'],

            // Bokslutsdispositioner
            ['number' => '8810', 'name' => 'Förändring av periodiseringsfonder', 'type' => 'expense'],
            ['number' => '8850', 'name' => 'Förändring av överavskrivningar', 'type' => 'expense'],
            ['number' => '8890', 'name' => 'Övriga bokslutsdispositioner', 'type' => 'expense'],

            // Skatter
            ['number' => '8910', 'name' => 'Skatt på årets resultat', 'type' => 'expense'],
            ['number' => '8999', 'name' => 'Årets resultat', 'type' => 'expense'],
        ];
    }
}
