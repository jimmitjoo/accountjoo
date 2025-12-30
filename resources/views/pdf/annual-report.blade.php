@extends('pdf.layout')

@section('title', 'Årsredovisning')

@section('period')
    Räkenskapsår: {{ $companyInfo['fiscal_year_start'] }} - {{ $companyInfo['fiscal_year_end'] }}
@endsection

@section('content')
    <div style="text-align: center; margin-bottom: 30px;">
        <h1 style="font-size: 24px; margin-bottom: 5px;">ÅRSREDOVISNING</h1>
        <p style="font-size: 18px; font-weight: bold;">{{ $companyInfo['name'] }}</p>
        <p>Organisationsnummer: {{ $companyInfo['org_number'] }}</p>
        <p>Räkenskapsår: {{ $companyInfo['fiscal_year_start'] }} - {{ $companyInfo['fiscal_year_end'] }}</p>
    </div>

    @if($managementReport)
        <div style="margin-bottom: 30px;">
            <h2>Förvaltningsberättelse</h2>

            @if($managementReport->business_description)
                <h3>Allmänt om verksamheten</h3>
                <p>{{ $managementReport->business_description }}</p>
            @endif

            @if($managementReport->significant_events)
                <h3>Väsentliga händelser under räkenskapsåret</h3>
                <p>{{ $managementReport->significant_events }}</p>
            @endif

            @if($managementReport->future_outlook)
                <h3>Förväntad framtida utveckling</h3>
                <p>{{ $managementReport->future_outlook }}</p>
            @endif

            @if($managementReport->ownership_structure)
                <h3>Ägarstruktur</h3>
                <p>{{ $managementReport->ownership_structure }}</p>
            @endif

            @if($managementReport->number_of_employees !== null)
                <h3>Personal</h3>
                <p>Antal anställda: {{ $managementReport->number_of_employees }}</p>
                @if($managementReport->average_employees !== null)
                    <p>Medelantal anställda: {{ $managementReport->average_employees }}</p>
                @endif
            @endif

            @if($managementReport->profit_appropriation)
                <h3>Resultatdisposition</h3>
                <p>{{ $managementReport->profit_appropriation }}</p>
            @endif

            @if($managementReport->other_disclosures)
                <h3>Övriga upplysningar</h3>
                <p>{{ $managementReport->other_disclosures }}</p>
            @endif
        </div>
    @endif

    <div style="page-break-before: always;">
        <h2>Resultaträkning</h2>
        <table>
            <thead>
                <tr>
                    <th>Post</th>
                    <th class="text-right">Belopp</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Nettoomsättning</td>
                    <td class="text-right">{{ number_format($incomeStatement['net_sales'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td>Övriga rörelseintäkter</td>
                    <td class="text-right">{{ number_format($incomeStatement['other_revenue'], 0, ',', ' ') }}</td>
                </tr>
                <tr class="subtotal-row">
                    <td class="font-bold">Summa intäkter</td>
                    <td class="text-right font-bold">{{ number_format($incomeStatement['total_revenue'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td>Råvaror och förnödenheter</td>
                    <td class="text-right">-{{ number_format($incomeStatement['cost_of_goods'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td>Övriga externa kostnader</td>
                    <td class="text-right">-{{ number_format($incomeStatement['other_operating_expenses'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td>Personalkostnader</td>
                    <td class="text-right">-{{ number_format($incomeStatement['personnel_costs'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td>Avskrivningar</td>
                    <td class="text-right">-{{ number_format($incomeStatement['depreciation'], 0, ',', ' ') }}</td>
                </tr>
                <tr class="subtotal-row">
                    <td class="font-bold">Rörelseresultat</td>
                    <td class="text-right font-bold">{{ number_format($incomeStatement['operating_result'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td>Finansiella intäkter</td>
                    <td class="text-right">{{ number_format($incomeStatement['financial_income'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td>Finansiella kostnader</td>
                    <td class="text-right">-{{ number_format($incomeStatement['financial_expenses'], 0, ',', ' ') }}</td>
                </tr>
                <tr class="subtotal-row">
                    <td class="font-bold">Resultat före skatt</td>
                    <td class="text-right font-bold">{{ number_format($incomeStatement['result_before_tax'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td>Skatt på årets resultat</td>
                    <td class="text-right">-{{ number_format($incomeStatement['tax'], 0, ',', ' ') }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td class="font-bold">Årets resultat</td>
                    <td class="text-right font-bold {{ $incomeStatement['year_result'] >= 0 ? 'positive' : 'negative' }}">
                        {{ number_format($incomeStatement['year_result'], 0, ',', ' ') }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div style="page-break-before: always;">
        <h2>Balansräkning</h2>
        <table>
            <thead>
                <tr>
                    <th>Post</th>
                    <th class="text-right">Belopp</th>
                </tr>
            </thead>
            <tbody>
                <tr class="section-header">
                    <td colspan="2">TILLGÅNGAR</td>
                </tr>
                <tr class="section-header" style="background-color: #e5e7eb;">
                    <td colspan="2">Anläggningstillgångar</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Immateriella anläggningstillgångar</td>
                    <td class="text-right">{{ number_format($balanceSheet['intangible_assets'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Materiella anläggningstillgångar</td>
                    <td class="text-right">{{ number_format($balanceSheet['tangible_assets'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Finansiella anläggningstillgångar</td>
                    <td class="text-right">{{ number_format($balanceSheet['financial_assets'], 0, ',', ' ') }}</td>
                </tr>
                <tr class="subtotal-row">
                    <td>Summa anläggningstillgångar</td>
                    <td class="text-right">{{ number_format($balanceSheet['total_fixed_assets'], 0, ',', ' ') }}</td>
                </tr>
                <tr class="section-header" style="background-color: #e5e7eb;">
                    <td colspan="2">Omsättningstillgångar</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Varulager</td>
                    <td class="text-right">{{ number_format($balanceSheet['inventory'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Fordringar</td>
                    <td class="text-right">{{ number_format($balanceSheet['receivables'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Kassa och bank</td>
                    <td class="text-right">{{ number_format($balanceSheet['cash_and_bank'], 0, ',', ' ') }}</td>
                </tr>
                <tr class="subtotal-row">
                    <td>Summa omsättningstillgångar</td>
                    <td class="text-right">{{ number_format($balanceSheet['total_current_assets'], 0, ',', ' ') }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td class="font-bold">SUMMA TILLGÅNGAR</td>
                    <td class="text-right font-bold">{{ number_format($balanceSheet['total_assets'], 0, ',', ' ') }}</td>
                </tr>
            </tfoot>
        </table>

        <table style="margin-top: 20px;">
            <tbody>
                <tr class="section-header">
                    <td colspan="2">EGET KAPITAL OCH SKULDER</td>
                </tr>
                <tr class="section-header" style="background-color: #e5e7eb;">
                    <td colspan="2">Eget kapital</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Aktiekapital</td>
                    <td class="text-right">{{ number_format($balanceSheet['share_capital'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Balanserad vinst/förlust</td>
                    <td class="text-right">{{ number_format($balanceSheet['retained_earnings'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Årets resultat</td>
                    <td class="text-right">{{ number_format($incomeStatement['year_result'], 0, ',', ' ') }}</td>
                </tr>
                <tr class="subtotal-row">
                    <td>Summa eget kapital</td>
                    <td class="text-right">{{ number_format($balanceSheet['total_equity'] + $incomeStatement['year_result'], 0, ',', ' ') }}</td>
                </tr>
                <tr class="section-header" style="background-color: #e5e7eb;">
                    <td colspan="2">Skulder</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Långfristiga skulder</td>
                    <td class="text-right">{{ number_format($balanceSheet['long_term_liabilities'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Leverantörsskulder</td>
                    <td class="text-right">{{ number_format($balanceSheet['accounts_payable'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Skatteskulder</td>
                    <td class="text-right">{{ number_format($balanceSheet['tax_liabilities'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Momsskuld</td>
                    <td class="text-right">{{ number_format($balanceSheet['vat_liabilities'], 0, ',', ' ') }}</td>
                </tr>
                <tr>
                    <td style="padding-left: 20px;">Övriga kortfristiga skulder</td>
                    <td class="text-right">{{ number_format($balanceSheet['other_current_liabilities'], 0, ',', ' ') }}</td>
                </tr>
                <tr class="subtotal-row">
                    <td>Summa skulder</td>
                    <td class="text-right">{{ number_format($balanceSheet['total_liabilities'], 0, ',', ' ') }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td class="font-bold">SUMMA EGET KAPITAL OCH SKULDER</td>
                    <td class="text-right font-bold">{{ number_format($balanceSheet['total_equity'] + $incomeStatement['year_result'] + $balanceSheet['total_liabilities'], 0, ',', ' ') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div style="margin-top: 30px;">
        <h2>Nyckeltal</h2>
        <table>
            <tbody>
                <tr>
                    <td>Vinstmarginal</td>
                    <td class="text-right">{{ number_format($keyRatios['profit_margin'], 1, ',', ' ') }}%</td>
                </tr>
                <tr>
                    <td>Soliditet</td>
                    <td class="text-right">{{ number_format($keyRatios['equity_ratio'], 1, ',', ' ') }}%</td>
                </tr>
                <tr>
                    <td>Räntabilitet på eget kapital</td>
                    <td class="text-right">{{ number_format($keyRatios['return_on_equity'], 1, ',', ' ') }}%</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 50px; text-align: center;">
        <p style="margin-bottom: 50px;">
            Årsredovisningen är upprättad enligt K2 - Årsredovisning i mindre företag.
        </p>
        <p>Ort: __________________ Datum: __________________</p>
        <br><br>
        <p>____________________________________</p>
        <p>Underskrift</p>
    </div>
@endsection
