<div>
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Resultaträkning</h1>
        <a href="{{ route('reports.income-statement.pdf', ['dateFrom' => $dateFrom, 'dateTo' => $dateTo]) }}"
           target="_blank"
           class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
            Exportera PDF
        </a>
    </div>

    <div class="bg-white rounded-lg shadow mb-6 p-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="dateFrom" class="block text-sm font-medium text-gray-700">Från</label>
                <input type="date" id="dateFrom" wire:model.live="dateFrom" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            </div>
            <div>
                <label for="dateTo" class="block text-sm font-medium text-gray-700">Till</label>
                <input type="date" id="dateTo" wire:model.live="dateTo" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        @if($revenueAccounts->count() > 0 || $expenseAccounts->count() > 0)
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Konto</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Namn</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Belopp</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    {{-- Revenue section --}}
                    @if($revenueAccounts->count() > 0)
                        <tr class="bg-gray-100">
                            <td colspan="3" class="px-6 py-3 text-sm font-semibold text-gray-900">Intäkter</td>
                        </tr>
                        @foreach($revenueAccounts as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">{{ $item['account']->number }}</td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">{{ $item['account']->name }}</td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900 text-right">{{ number_format($item['balance'], 2, ',', ' ') }}</td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-50 border-t-2 border-gray-300">
                            <td colspan="2" class="px-6 py-2 text-sm font-medium text-gray-700">Summa intäkter</td>
                            <td class="px-6 py-2 text-sm font-semibold text-gray-900 text-right">{{ number_format($totalRevenue, 2, ',', ' ') }}</td>
                        </tr>
                    @endif

                    {{-- Expense section --}}
                    @if($expenseAccounts->count() > 0)
                        <tr class="bg-gray-100">
                            <td colspan="3" class="px-6 py-3 text-sm font-semibold text-gray-900">Kostnader</td>
                        </tr>
                        @foreach($expenseAccounts as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">{{ $item['account']->number }}</td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">{{ $item['account']->name }}</td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900 text-right">{{ number_format($item['balance'], 2, ',', ' ') }}</td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-50 border-t-2 border-gray-300">
                            <td colspan="2" class="px-6 py-2 text-sm font-medium text-gray-700">Summa kostnader</td>
                            <td class="px-6 py-2 text-sm font-semibold text-gray-900 text-right">{{ number_format($totalExpenses, 2, ',', ' ') }}</td>
                        </tr>
                    @endif
                </tbody>
                <tfoot class="bg-indigo-50">
                    <tr>
                        <td colspan="2" class="px-6 py-3 text-sm font-bold text-gray-900">Resultat</td>
                        <td class="px-6 py-3 text-right text-sm font-bold {{ $netResult >= 0 ? 'text-green-700' : 'text-red-700' }}">
                            {{ number_format($netResult, 2, ',', ' ') }}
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
