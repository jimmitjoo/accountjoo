@extends('pdf.layout')

@section('title', 'Dagbok')

@section('period')
    Period: {{ $dateFrom }} - {{ $dateTo }}
@endsection

@section('content')
    @if($vouchers->count() > 0)
        <table>
            <thead>
                <tr>
                    <th>Datum</th>
                    <th>Ver</th>
                    <th>Konto</th>
                    <th>Beskrivning</th>
                    <th class="text-right">Debet</th>
                    <th class="text-right">Kredit</th>
                </tr>
            </thead>
            <tbody>
                @foreach($vouchers as $voucher)
                    @foreach($voucher->transactions as $index => $transaction)
                        <tr>
                            <td>
                                @if($index === 0)
                                    {{ $voucher->date->format('Y-m-d') }}
                                @endif
                            </td>
                            <td>
                                @if($index === 0)
                                    {{ str_pad($voucher->voucher_number, 3, '0', STR_PAD_LEFT) }}
                                @endif
                            </td>
                            <td>{{ $transaction->account->number }}</td>
                            <td>
                                @if($index === 0)
                                    {{ $voucher->description ?? '-' }}
                                @else
                                    {{ $transaction->description ?? '' }}
                                @endif
                            </td>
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
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="4" class="font-bold">Summa</td>
                    <td class="text-right font-bold">{{ number_format($totalDebit, 2, ',', ' ') }}</td>
                    <td class="text-right font-bold">{{ number_format($totalCredit, 2, ',', ' ') }}</td>
                </tr>
            </tfoot>
        </table>
    @else
        <p>Inga verifikat för vald period.</p>
    @endif
@endsection
