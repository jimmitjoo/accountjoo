@extends('pdf.layout')

@section('title', 'Momsrapport')

@section('period')
    Period: {{ $periodStart }} - {{ $periodEnd }}
@endsection

@section('content')
    @if($report['total_output_vat'] > 0 || $report['input_vat'] > 0)
        <h2>Momssammanställning</h2>

        <table>
            <thead>
                <tr>
                    <th>Beskrivning</th>
                    <th class="text-right">Belopp</th>
                </tr>
            </thead>
            <tbody>
                <tr class="section-header">
                    <td colspan="2">Utgående moms</td>
                </tr>
                <tr>
                    <td>Utgående moms 25%</td>
                    <td class="text-right">{{ number_format($report['output_vat_25'], 2, ',', ' ') }} kr</td>
                </tr>
                <tr>
                    <td>Utgående moms 12%</td>
                    <td class="text-right">{{ number_format($report['output_vat_12'], 2, ',', ' ') }} kr</td>
                </tr>
                <tr>
                    <td>Utgående moms 6%</td>
                    <td class="text-right">{{ number_format($report['output_vat_6'], 2, ',', ' ') }} kr</td>
                </tr>
                <tr class="subtotal-row">
                    <td class="font-bold">Summa utgående moms</td>
                    <td class="text-right font-bold">{{ number_format($report['total_output_vat'], 2, ',', ' ') }} kr</td>
                </tr>

                <tr class="section-header">
                    <td colspan="2">Ingående moms</td>
                </tr>
                <tr>
                    <td>Ingående moms (avdragsgill)</td>
                    <td class="text-right">{{ number_format($report['input_vat'], 2, ',', ' ') }} kr</td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td class="font-bold">{{ $report['vat_to_pay'] >= 0 ? 'Moms att betala' : 'Moms att få tillbaka' }}</td>
                    <td class="text-right font-bold {{ $report['vat_to_pay'] >= 0 ? 'negative' : 'positive' }}">
                        {{ number_format(abs($report['vat_to_pay']), 2, ',', ' ') }} kr
                    </td>
                </tr>
            </tfoot>
        </table>

        <div style="margin-top: 30px;">
            <h2>SKV 4700 - Momsdeklaration</h2>
            <p style="color: #666; font-size: 10px; margin-bottom: 15px;">Underlag för skattedeklaration</p>

            <table>
                <thead>
                    <tr>
                        <th>Ruta</th>
                        <th>Beskrivning</th>
                        <th class="text-right">Belopp</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="section-header">
                        <td colspan="3">Beskattningsunderlag</td>
                    </tr>
                    <tr>
                        <td>05</td>
                        <td>Försäljning 25%</td>
                        <td class="text-right">{{ number_format($skv4700['ruta_05'], 0, ',', ' ') }}</td>
                    </tr>
                    <tr>
                        <td>06</td>
                        <td>Försäljning 12%</td>
                        <td class="text-right">{{ number_format($skv4700['ruta_06'], 0, ',', ' ') }}</td>
                    </tr>
                    <tr>
                        <td>07</td>
                        <td>Försäljning 6%</td>
                        <td class="text-right">{{ number_format($skv4700['ruta_07'], 0, ',', ' ') }}</td>
                    </tr>

                    <tr class="section-header">
                        <td colspan="3">Utgående moms</td>
                    </tr>
                    <tr>
                        <td>10</td>
                        <td>Utgående moms 25%</td>
                        <td class="text-right">{{ number_format($skv4700['ruta_10'], 0, ',', ' ') }}</td>
                    </tr>
                    <tr>
                        <td>11</td>
                        <td>Utgående moms 12%</td>
                        <td class="text-right">{{ number_format($skv4700['ruta_11'], 0, ',', ' ') }}</td>
                    </tr>
                    <tr>
                        <td>12</td>
                        <td>Utgående moms 6%</td>
                        <td class="text-right">{{ number_format($skv4700['ruta_12'], 0, ',', ' ') }}</td>
                    </tr>

                    <tr class="section-header">
                        <td colspan="3">Ingående moms</td>
                    </tr>
                    <tr>
                        <td>48</td>
                        <td>Ingående moms att dra av</td>
                        <td class="text-right">{{ number_format($skv4700['ruta_48'], 0, ',', ' ') }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td class="font-bold">49</td>
                        <td class="font-bold">Moms att betala eller få tillbaka</td>
                        <td class="text-right font-bold {{ $skv4700['ruta_49'] >= 0 ? 'negative' : 'positive' }}">
                            {{ number_format($skv4700['ruta_49'], 0, ',', ' ') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @else
        <p>Inga momstransaktioner för vald period.</p>
    @endif
@endsection
