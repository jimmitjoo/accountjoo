<div>
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Ny faktura</h1>
        <span class="text-lg font-medium text-gray-600">Faktura #{{ str_pad($invoiceNumber, 4, '0', STR_PAD_LEFT) }}</span>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4">Kundinformation</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label for="customerId" class="block text-sm font-medium text-gray-700">Kund *</label>
                    <select id="customerId" wire:model.live="customerId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        <option value="">Välj kund...</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </select>
                    @error('customerId') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="invoiceDate" class="block text-sm font-medium text-gray-700">Fakturadatum *</label>
                    <input type="date" id="invoiceDate" wire:model="invoiceDate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    @error('invoiceDate') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="dueDate" class="block text-sm font-medium text-gray-700">Förfallodatum *</label>
                    <input type="date" id="dueDate" wire:model="dueDate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    @error('dueDate') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="reference" class="block text-sm font-medium text-gray-700">Er referens</label>
                    <input type="text" id="reference" wire:model="reference" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-medium text-gray-900">Fakturarader</h2>
                <button type="button" wire:click="addLine" class="inline-flex items-center px-3 py-1.5 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    + Lägg till rad
                </button>
            </div>

            @error('lines') <div class="mb-4 text-red-500 text-sm">{{ $message }}</div> @enderror

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase w-1/3">Beskrivning</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase w-20">Antal</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase w-28">Pris</th>
                            <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase w-20">Moms</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase w-28">Summa</th>
                            <th class="px-4 py-2 w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($lines as $index => $line)
                            <tr>
                                <td class="px-4 py-2">
                                    <input type="text" wire:model.live="lines.{{ $index }}.description" placeholder="Beskrivning..." class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                </td>
                                <td class="px-4 py-2">
                                    <input type="number" step="0.01" wire:model.live="lines.{{ $index }}.quantity" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm text-right">
                                </td>
                                <td class="px-4 py-2">
                                    <input type="number" step="0.01" wire:model.live="lines.{{ $index }}.unitPrice" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm text-right">
                                </td>
                                <td class="px-4 py-2">
                                    <select wire:model.live="lines.{{ $index }}.vatRate" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        <option value="25">25%</option>
                                        <option value="12">12%</option>
                                        <option value="6">6%</option>
                                        <option value="0">0%</option>
                                    </select>
                                </td>
                                <td class="px-4 py-2 text-right text-sm text-gray-900">
                                    {{ number_format($line['lineTotal'] ?? 0, 2, ',', ' ') }}
                                </td>
                                <td class="px-4 py-2">
                                    @if(count($lines) > 1)
                                        <button type="button" wire:click="removeLine({{ $index }})" class="text-red-600 hover:text-red-800">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-6 flex justify-end">
                <div class="w-64 space-y-2">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Summa exkl. moms:</span>
                        <span class="font-medium">{{ number_format($totalExcludingVat, 2, ',', ' ') }} kr</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Moms:</span>
                        <span class="font-medium">{{ number_format($totalVat, 2, ',', ' ') }} kr</span>
                    </div>
                    <div class="flex justify-between text-lg font-semibold border-t pt-2">
                        <span>Att betala:</span>
                        <span>{{ number_format($totalIncludingVat, 2, ',', ' ') }} kr</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <label for="notes" class="block text-sm font-medium text-gray-700">Noteringar</label>
            <textarea id="notes" wire:model="notes" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Ytterligare information till kunden..."></textarea>
        </div>

        <div class="flex justify-end gap-4">
            <a href="{{ route('invoices.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                Avbryt
            </a>
            <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                Spara som utkast
            </button>
        </div>
    </form>
</div>
