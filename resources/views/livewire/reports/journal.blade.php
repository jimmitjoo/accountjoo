<div>
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Dagbok</h1>
        <a href="{{ route('reports.journal.pdf', ['dateFrom' => $dateFrom, 'dateTo' => $dateTo]) }}"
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
        @if($vouchers->count() > 0)
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Datum</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ver</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Konto</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Beskrivning</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Debet</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Kredit</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($vouchers as $voucher)
                        @foreach($voucher->transactions as $index => $transaction)
                            <tr class="hover:bg-gray-50 {{ $index === 0 ? 'border-t-2 border-gray-300' : '' }}">
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-500">
                                    @if($index === 0)
                                        {{ $voucher->date->format('Y-m-d') }}
                                    @endif
                                </td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">
                                    @if($index === 0)
                                        {{ str_pad($voucher->voucher_number, 3, '0', STR_PAD_LEFT) }}
                                    @endif
                                </td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">
                                    {{ $transaction->account->number }}
                                </td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900">
                                    @if($index === 0)
                                        {{ $voucher->description ?? '-' }}
                                    @else
                                        {{ $transaction->description ?? '' }}
                                    @endif
                                </td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900 text-right">
                                    @if($transaction->debit > 0)
                                        {{ number_format($transaction->debit, 2, ',', ' ') }}
                                    @endif
                                </td>
                                <td class="px-6 py-2 whitespace-nowrap text-sm text-gray-900 text-right">
                                    @if($transaction->credit > 0)
                                        {{ number_format($transaction->credit, 2, ',', ' ') }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="4" class="px-6 py-3 text-sm font-medium text-gray-700">Summa</td>
                        <td class="px-6 py-3 text-right text-sm font-semibold text-gray-900">{{ number_format($totalDebit, 2, ',', ' ') }}</td>
                        <td class="px-6 py-3 text-right text-sm font-semibold text-gray-900">{{ number_format($totalCredit, 2, ',', ' ') }}</td>
                    </tr>
                </tfoot>
            </table>
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm text-gray-500">Inga verifikat för vald period</p>
            </div>
        @endif
    </div>
</div>
