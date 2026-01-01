<div>
    <h1 class="text-2xl font-bold mb-6">Bankimport</h1>

    @if ($step === 'upload')
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Ladda upp bankfil</h2>
            <p class="text-gray-600 mb-4">
                Ladda upp en CSV-fil exporterad från din bank (Swedbank, SEB, Nordea eller Handelsbanken).
            </p>

            <form wire:submit.prevent="processFile">
                <div class="mb-4">
                    <label for="csvFile" class="block text-sm font-medium text-gray-700 mb-2">
                        Välj CSV-fil
                    </label>
                    <input
                        type="file"
                        id="csvFile"
                        wire:model.live="csvFile"
                        accept=".csv,.txt"
                        class="block w-full text-sm text-gray-500
                            file:mr-4 file:py-2 file:px-4
                            file:rounded-md file:border-0
                            file:text-sm file:font-semibold
                            file:bg-blue-50 file:text-blue-700
                            hover:file:bg-blue-100"
                    >
                    @error('csvFile')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div wire:loading wire:target="csvFile" class="text-sm text-gray-500 mb-4">
                    Laddar upp fil...
                </div>

                <button
                    type="submit"
                    class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 disabled:opacity-50"
                    wire:loading.attr="disabled"
                    wire:target="csvFile,processFile"
                    @if(!$csvFile) disabled @endif
                >
                    <span wire:loading.remove wire:target="processFile">Ladda upp och analysera</span>
                    <span wire:loading wire:target="processFile">Analyserar...</span>
                </button>
            </form>
        </div>
    @endif

    @if ($step === 'preview')
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h2 class="text-lg font-semibold">Förhandsgranskning</h2>
                    <p class="text-sm text-gray-500">
                        Format: {{ $detectedFormat === 'swedbank' ? 'Swedbank' : 'SEB' }}
                        | {{ count($transactions) }} transaktioner
                    </p>
                </div>
                <button
                    wire:click="resetUpload"
                    class="text-gray-600 hover:text-gray-800 text-sm"
                >
                    &larr; Ladda upp annan fil
                </button>
            </div>

            <div class="grid grid-cols-2 gap-4 mb-6">
                <div class="bg-green-50 p-4 rounded-lg">
                    <p class="text-sm text-green-600">Inkommande</p>
                    <p class="text-xl font-semibold text-green-700">{{ $this->formatAmount($totalIncoming) }} kr</p>
                </div>
                <div class="bg-red-50 p-4 rounded-lg">
                    <p class="text-sm text-red-600">Utgående</p>
                    <p class="text-xl font-semibold text-red-700">{{ $this->formatAmount($totalOutgoing) }} kr</p>
                </div>
            </div>

            @if (count($duplicateWarnings) > 0)
                <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-yellow-600 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <div>
                            <p class="font-medium text-yellow-800">
                                {{ count($duplicateWarnings) }} möjlig{{ count($duplicateWarnings) > 1 ? 'a' : '' }} dubblett{{ count($duplicateWarnings) > 1 ? 'er' : '' }} hittade{{ count($duplicateWarnings) > 1 ? 's' : '' }}
                            </p>
                            <p class="text-sm text-yellow-700 mt-1">
                                Transaktioner markerade med gult kan redan vara bokförda. Granska dem innan du importerar.
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            <div class="flex justify-between items-center mb-4">
                <div class="flex gap-2">
                    <button
                        wire:click="selectAll"
                        class="text-sm text-blue-600 hover:text-blue-800"
                    >
                        Markera alla
                    </button>
                    <span class="text-gray-300">|</span>
                    <button
                        wire:click="deselectAll"
                        class="text-sm text-blue-600 hover:text-blue-800"
                    >
                        Avmarkera alla
                    </button>
                </div>
                <span class="text-sm text-gray-500">
                    {{ count($selectedTransactions) }} valda
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Välj
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Status
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Datum
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Beskrivning
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Belopp
                            </th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Saldo
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Matchad faktura
                            </th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Åtgärd
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach ($transactions as $index => $transaction)
                            @php
                                $isDuplicate = isset($duplicateWarnings[$index]);
                                $isSelected = in_array($index, $selectedTransactions);
                                $rowClass = $isDuplicate ? 'bg-yellow-50' : ($isSelected ? 'bg-blue-50' : '');
                            @endphp
                            <tr class="{{ $rowClass }}">
                                <td class="px-4 py-3">
                                    <input
                                        type="checkbox"
                                        wire:click="toggleTransaction({{ $index }})"
                                        {{ $isSelected ? 'checked' : '' }}
                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                    >
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    @if ($isDuplicate)
                                        <div class="group relative">
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                                </svg>
                                                Möjlig dubblett
                                            </span>
                                            <div class="absolute left-0 top-full mt-1 w-64 p-3 bg-white border border-gray-200 rounded-lg shadow-lg z-10 hidden group-hover:block">
                                                <p class="text-xs font-medium text-gray-900 mb-1">Liknar befintligt verifikat:</p>
                                                <p class="text-xs text-gray-600">
                                                    Verifikat #{{ $duplicateWarnings[$index]['voucher_number'] }}<br>
                                                    {{ $duplicateWarnings[$index]['voucher_date'] }}<br>
                                                    {{ $duplicateWarnings[$index]['voucher_description'] }}<br>
                                                    <span class="font-medium">Konfidensgrad: {{ $duplicateWarnings[$index]['confidence'] }}%</span>
                                                </p>
                                            </div>
                                        </div>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            Ny
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    {{ $transaction['date'] }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    {{ $transaction['description'] }}
                                    @if ($transaction['reference'])
                                        <span class="text-gray-500 text-xs block">
                                            Ref: {{ $transaction['reference'] }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-right {{ $transaction['amount'] > 0 ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $this->formatAmount($transaction['amount']) }}
                                </td>
                                <td class="px-4 py-3 text-sm text-right text-gray-500">
                                    {{ $this->formatAmount($transaction['balance']) }}
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    @if ($transaction['amount'] > 0)
                                        @if (isset($transactionAssignments[$index]))
                                            @php
                                                $assignedInvoice = \App\Models\Invoice::with('customer')->find($transactionAssignments[$index]['invoice_id']);
                                            @endphp
                                            @if ($assignedInvoice)
                                                <div class="flex items-center gap-2">
                                                    <span class="text-green-600">
                                                        Faktura #{{ $assignedInvoice->invoice_number }}
                                                        <span class="text-gray-500 text-xs block">
                                                            {{ $assignedInvoice->customer->name ?? 'Okänd kund' }}
                                                        </span>
                                                    </span>
                                                    <button
                                                        wire:click="unassignInvoice({{ $index }})"
                                                        class="text-red-500 hover:text-red-700 text-xs"
                                                    >
                                                        &times;
                                                    </button>
                                                </div>
                                            @endif
                                        @elseif (!empty($invoiceMatches[$index]))
                                            <div class="space-y-1">
                                                @foreach ($invoiceMatches[$index] as $match)
                                                    <button
                                                        wire:click="assignInvoice({{ $index }}, {{ $match['invoice']->id }})"
                                                        class="block w-full text-left px-2 py-1 rounded text-xs
                                                            {{ $match['confidence'] >= 80 ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}
                                                            hover:bg-opacity-75"
                                                    >
                                                        Faktura #{{ $match['invoice']->invoice_number }}
                                                        <span class="text-gray-500 block">
                                                            {{ $match['invoice']->customer->name ?? 'Okänd kund' }}
                                                        </span>
                                                        <span class="text-xs opacity-75">
                                                            ({{ $match['confidence'] }}% - {{ $match['match_type'] }})
                                                        </span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-gray-400 text-xs">Ingen matchning</span>
                                        @endif
                                    @else
                                        <span class="text-gray-400 text-xs">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button
                                        wire:click="openWizard({{ $index }})"
                                        class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-md text-indigo-700 bg-indigo-100 hover:bg-indigo-200 transition-colors"
                                    >
                                        <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                        </svg>
                                        Bokför
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($errorMessage)
                <div class="mt-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                    <p class="text-red-700">{{ $errorMessage }}</p>
                </div>
            @endif

            @if (count($selectedTransactions) > 0)
                <div class="mt-6 flex justify-end">
                    <button
                        wire:click="bookSelected"
                        class="bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700 disabled:opacity-50"
                        wire:loading.attr="disabled"
                        wire:target="bookSelected"
                    >
                        <span wire:loading.remove wire:target="bookSelected">
                            Bokför {{ count($selectedTransactions) }} transaktion{{ count($selectedTransactions) > 1 ? 'er' : '' }}
                        </span>
                        <span wire:loading wire:target="bookSelected">
                            Bokför...
                        </span>
                    </button>
                </div>
            @endif
        </div>
    @endif

    @if ($step === 'completed')
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-center">
                <div class="text-green-600 text-5xl mb-4">&#10003;</div>
                <h2 class="text-xl font-semibold text-gray-900 mb-2">Bokföring slutförd</h2>
                <p class="text-gray-600 mb-6">
                    {{ $bookedCount }} transaktion{{ $bookedCount > 1 ? 'er' : '' }} har bokförts.
                </p>
                <div class="flex justify-center gap-4">
                    <button
                        wire:click="resetUpload"
                        class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700"
                    >
                        Importera fler transaktioner
                    </button>
                    <a
                        href="{{ route('vouchers.index') }}"
                        class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300"
                    >
                        Visa verifikat
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Voucher Wizard Modal --}}
    @livewire('vouchers.voucher-wizard-modal')
</div>
