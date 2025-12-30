@extends('pdf.layout')

@section('title', 'Balansräkning')

@section('period')
    Per datum: {{ $asOfDate }}
@endsection

@section('content')
    @if($assetAccounts->count() > 0 || $liabilityAccounts->count() > 0 || $equityAccounts->count() > 0)
        <table>
            <thead>
                <tr>
                    <th>Konto</th>
                    <th>Namn</th>
                    <th class="text-right">Belopp</th>
                </tr>
            </thead>
            <tbody>
                {{-- Assets section --}}
                @if($assetAccounts->count() > 0)
                    <tr class="section-header">
                        <td colspan="3">Tillgångar</td>
                    </tr>
                    @foreach($assetAccounts as $item)
                        <tr>
                            <td>{{ $item['account']->number }}</td>
                            <td>{{ $item['account']->name }}</td>
                            <td class="text-right">{{ number_format($item['balance'], 2, ',', ' ') }}</td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td colspan="2" class="font-bold">Summa tillgångar</td>
                        <td class="text-right font-bold">{{ number_format($totalAssets, 2, ',', ' ') }}</td>
                    </tr>
                @endif

                {{-- Liabilities section --}}
                @if($liabilityAccounts->count() > 0)
                    <tr class="section-header">
                        <td colspan="3">Skulder</td>
                    </tr>
                    @foreach($liabilityAccounts as $item)
                        <tr>
                            <td>{{ $item['account']->number }}</td>
                            <td>{{ $item['account']->name }}</td>
                            <td class="text-right">{{ number_format($item['balance'], 2, ',', ' ') }}</td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td colspan="2" class="font-bold">Summa skulder</td>
                        <td class="text-right font-bold">{{ number_format($totalLiabilities, 2, ',', ' ') }}</td>
                    </tr>
                @endif

                {{-- Equity section --}}
                <tr class="section-header">
                    <td colspan="3">Eget kapital</td>
                </tr>
                @foreach($equityAccounts as $item)
                    <tr>
                        <td>{{ $item['account']->number }}</td>
                        <td>{{ $item['account']->name }}</td>
                        <td class="text-right">{{ number_format($item['balance'], 2, ',', ' ') }}</td>
                    </tr>
                @endforeach
                @if($currentYearResult != 0)
                    <tr>
                        <td></td>
                        <td><em>Årets resultat</em></td>
                        <td class="text-right {{ $currentYearResult >= 0 ? 'positive' : 'negative' }}">
                            {{ number_format($currentYearResult, 2, ',', ' ') }}
                        </td>
                    </tr>
                @endif
                <tr class="subtotal-row">
                    <td colspan="2" class="font-bold">Summa eget kapital</td>
                    <td class="text-right font-bold">{{ number_format($totalEquity, 2, ',', ' ') }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="2" class="font-bold">Summa skulder och eget kapital</td>
                    <td class="text-right font-bold">{{ number_format($totalLiabilities + $totalEquity, 2, ',', ' ') }}</td>
                </tr>
            </tfoot>
        </table>
    @else
        <p>Inga transaktioner för vald period.</p>
    @endif
@endsection
