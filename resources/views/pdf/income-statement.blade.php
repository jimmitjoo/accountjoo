@extends('pdf.layout')

@section('title', 'Resultaträkning')

@section('period')
    Period: {{ $dateFrom }} - {{ $dateTo }}
@endsection

@section('content')
    @if($revenueAccounts->count() > 0 || $expenseAccounts->count() > 0)
        <table>
            <thead>
                <tr>
                    <th>Konto</th>
                    <th>Namn</th>
                    <th class="text-right">Belopp</th>
                </tr>
            </thead>
            <tbody>
                {{-- Revenue section --}}
                @if($revenueAccounts->count() > 0)
                    <tr class="section-header">
                        <td colspan="3">Intäkter</td>
                    </tr>
                    @foreach($revenueAccounts as $item)
                        <tr>
                            <td>{{ $item['account']->number }}</td>
                            <td>{{ $item['account']->name }}</td>
                            <td class="text-right">{{ number_format($item['balance'], 2, ',', ' ') }}</td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td colspan="2" class="font-bold">Summa intäkter</td>
                        <td class="text-right font-bold">{{ number_format($totalRevenue, 2, ',', ' ') }}</td>
                    </tr>
                @endif

                {{-- Expense section --}}
                @if($expenseAccounts->count() > 0)
                    <tr class="section-header">
                        <td colspan="3">Kostnader</td>
                    </tr>
                    @foreach($expenseAccounts as $item)
                        <tr>
                            <td>{{ $item['account']->number }}</td>
                            <td>{{ $item['account']->name }}</td>
                            <td class="text-right">{{ number_format($item['balance'], 2, ',', ' ') }}</td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td colspan="2" class="font-bold">Summa kostnader</td>
                        <td class="text-right font-bold">{{ number_format($totalExpenses, 2, ',', ' ') }}</td>
                    </tr>
                @endif
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="2" class="font-bold">Resultat</td>
                    <td class="text-right font-bold {{ $netResult >= 0 ? 'positive' : 'negative' }}">
                        {{ number_format($netResult, 2, ',', ' ') }}
                    </td>
                </tr>
            </tfoot>
        </table>
    @else
        <p>Inga transaktioner för vald period.</p>
    @endif
@endsection
