<div>
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Balansräkning</h1>
        <a href="{{ route('reports.balance-sheet.pdf', ['asOfDate' => $asOfDate]) }}"
           target="_blank"
           class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
            Exportera PDF
        </a>
    </div>

    <div class="bg-white rounded-lg shadow mb-6 p-4">
        <div class="max-w-xs">
            <label for="asOfDate" class="block text-sm font-medium text-gray-700">Per datum</label>
            <input type="date" id="asOfDate" wire:model.live="asOfDate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
        </div>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        @if($assetAccounts->count() > 0 || $liabilityAccounts->count() > 0 || $equityAccounts->count() > 0)
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Konto</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Namn</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Belopp</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    {{-- Assets section --}}
                    @if($assetAccounts->count() > 0)
                        <tr class="bg-gray-100">
                            <td colspan="3" class="px-6 py-3 text-sm font-semibold text-gray-900">Tillgångar</td>
                        </tr>
                        @foreach($assetAccounts as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">{{ $item['account']->number }}</td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">{{ $item['account']->name }}</td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900 text-right">{{ number_format($item['balance'], 2, ',', ' ') }}</td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-50 border-t-2 border-gray-300">
                            <td colspan="2" class="px-6 py-2 text-sm font-medium text-gray-700">Summa tillgångar</td>
                            <td class="px-6 py-2 text-sm font-semibold text-gray-900 text-right">{{ number_format($totalAssets, 2, ',', ' ') }}</td>
                        </tr>
                    @endif

                    {{-- Liabilities section --}}
                    @if($liabilityAccounts->count() > 0)
                        <tr class="bg-gray-100">
                            <td colspan="3" class="px-6 py-3 text-sm font-semibold text-gray-900">Skulder</td>
                        </tr>
                        @foreach($liabilityAccounts as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">{{ $item['account']->number }}</td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">{{ $item['account']->name }}</td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900 text-right">{{ number_format($item['balance'], 2, ',', ' ') }}</td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-50 border-t-2 border-gray-300">
                            <td colspan="2" class="px-6 py-2 text-sm font-medium text-gray-700">Summa skulder</td>
                            <td class="px-6 py-2 text-sm font-semibold text-gray-900 text-right">{{ number_format($totalLiabilities, 2, ',', ' ') }}</td>
                        </tr>
                    @endif

                    {{-- Equity section --}}
                    <tr class="bg-gray-100">
                        <td colspan="3" class="px-6 py-3 text-sm font-semibold text-gray-900">Eget kapital</td>
                    </tr>
                    @foreach($equityAccounts as $item)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">{{ $item['account']->number }}</td>
                            <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">{{ $item['account']->name }}</td>
                            <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900 text-right">{{ number_format($item['balance'], 2, ',', ' ') }}</td>
                        </tr>
                    @endforeach
                    @if($currentYearResult != 0)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900"></td>
                            <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900 italic">Årets resultat</td>
                            <td class="px-6 py-2 whitespace-nowrap text-sm text-right {{ $currentYearResult >= 0 ? 'text-green-700' : 'text-red-700' }}">{{ number_format($currentYearResult, 2, ',', ' ') }}</td>
                        </tr>
                    @endif
                    <tr class="bg-gray-50 border-t-2 border-gray-300">
                        <td colspan="2" class="px-6 py-2 text-sm font-medium text-gray-700">Summa eget kapital</td>
                        <td class="px-6 py-2 text-sm font-semibold text-gray-900 text-right">{{ number_format($totalEquity, 2, ',', ' ') }}</td>
                    </tr>
                </tbody>
                <tfoot class="bg-indigo-50">
                    <tr>
                        <td colspan="2" class="px-6 py-3 text-sm font-bold text-gray-900">Summa skulder och eget kapital</td>
                        <td class="px-6 py-3 text-right text-sm font-bold text-gray-900">
                            {{ number_format($totalLiabilities + $totalEquity, 2, ',', ' ') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm text-gray-500">Inga transaktioner för vald period</p>
            </div>
        @endif
    </div>
</div>
