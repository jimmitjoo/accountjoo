@extends('pdf.layout')

@section('title', 'Huvudbok')

@section('period')
    @if($account)
        Konto: {{ $account->number }} - {{ $account->name }}<br>
    @endif
    Period: {{ $dateFrom }} - {{ $dateTo }}
@endsection

@section('content')
    @if($account && $transactions->count() > 0)
        <table>
            <thead>
                <tr>
                    <th>Datum</th>
                    <th>Ver</th>
                    <th>Beskrivning</th>
                    <th class="text-right">Debet</th>
                    <th class="text-right">Kredit</th>
                    <th class="text-right">Saldo</th>
                </tr>
            </thead>
            <tbody>
                <tr class="section-header">
                    <td colspan="5">Ingående balans</td>
                    <td class="text-right font-bold">{{ number_format($openingBalance, 2, ',', ' ') }}</td>
                </tr>
                @php $runningBalance = $openingBalance; @endphp
                @foreach($transactions as $transaction)
                    @php
                        $change = match($account->type) {
                            'asset', 'expense' => $transaction->debit - $transaction->credit,
                            'liability', 'equity', 'revenue' => $transaction->credit - $transaction->debit,
                            default => 0,
                        };
                        $runningBalance += $change;
                    @endphp
                    <tr>
                        <td>{{ $transaction->voucher->date->format('Y-m-d') }}</td>
                        <td>{{ str_pad($transaction->voucher->voucher_number, 3, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $transaction->description ?? $transaction->voucher->description ?? '-' }}</td>
                        <td class="text-right">
                            @if($transaction->debit > 0)
                                {{ number_format($transaction->debit, 2, ',', ' ') }}
                            @endif
                        </td>
                        <td class="text-right">
                            @if($transaction->credit > 0)
                                {{ number_format($transaction->credit, 2, ',', ' ') }}
                            @endif
                        </td>
                        <td class="text-right">{{ number_format($runningBalance, 2, ',', ' ') }}</td>
                    </tr>
                @endforeach
                <tr class="subtotal-row">
                    <td colspan="3" class="font-bold">Periodens förändring</td>
                    <td class="text-right font-bold">{{ number_format($periodDebit, 2, ',', ' ') }}</td>
                    <td class="text-right font-bold">{{ number_format($periodCredit, 2, ',', ' ') }}</td>
                    <td></td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="5" class="font-bold">Utgående balans</td>
                    <td class="text-right font-bold">{{ number_format($closingBalance, 2, ',', ' ') }}</td>
                </tr>
            </tfoot>
        </table>
    @else
        <p>Inga transaktioner för valt konto och period.</p>
    @endif
@endsection
