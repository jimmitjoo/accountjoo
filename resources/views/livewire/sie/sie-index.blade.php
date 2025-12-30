<div>
    <h1 class="text-2xl font-bold mb-6">SIE Import/Export</h1>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Export Section -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Exportera SIE</h2>
            <p class="text-gray-600 text-sm mb-4">
                Exportera bokföringsdata i SIE-format för att överföra till annat program.
            </p>

            <div class="space-y-4">
                <div>
                    <label for="fiscalYear" class="block text-sm font-medium text-gray-700 mb-1">
                        Räkenskapsår
                    </label>
                    <select
                        id="fiscalYear"
                        wire:model="selectedFiscalYearId"
                        class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                    >
                        <option value="">Välj räkenskapsår</option>
                        @foreach ($this->fiscalYears as $year)
                            <option value="{{ $year->id }}">
                                {{ $year->name }} ({{ $year->start_date->format('Y-m-d') }} - {{ $year->end_date->format('Y-m-d') }})
                            </option>
                        @endforeach
                    </select>
                    @error('selectedFiscalYearId')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        SIE-typ
                    </label>
                    <div class="space-y-2">
                        <label class="flex items-center">
                            <input
                                type="radio"
                                wire:model="exportType"
                                value="sie4"
                                class="text-blue-600 focus:ring-blue-500"
                            >
                            <span class="ml-2 text-sm">
                                <strong>SIE4</strong> - Komplett med verifikat
                            </span>
                        </label>
                        <label class="flex items-center">
                            <input
                                type="radio"
                                wire:model="exportType"
                                value="sie2"
                                class="text-blue-600 focus:ring-blue-500"
                            >
                            <span class="ml-2 text-sm">
                                <strong>SIE2</strong> - Periodsaldon
                            </span>
                        </label>
                        <label class="flex items-center">
                            <input
                                type="radio"
                                wire:model="exportType"
                                value="sie1"
                                class="text-blue-600 focus:ring-blue-500"
                            >
                            <span class="ml-2 text-sm">
                                <strong>SIE1</strong> - Årssaldon
                            </span>
                        </label>
                    </div>
                </div>

                <button
                    wire:click="export"
                    class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700"
                >
                    Exportera
                </button>
            </div>
        </div>

        <!-- Import Section -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Importera SIE</h2>
            <p class="text-gray-600 text-sm mb-4">
                Importera bokföringsdata från en SIE-fil från annat program.
            </p>

            @if ($importCompleted)
                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <div class="flex items-center mb-2">
                        <span class="text-green-600 text-xl mr-2">&#10003;</span>
                        <span class="font-semibold text-green-700">Importen slutförd</span>
                    </div>
                    <ul class="text-sm text-green-700 ml-6">
                        <li>{{ $importStats['accounts_imported'] ?? 0 }} konton importerade</li>
                        <li>{{ $importStats['vouchers_imported'] ?? 0 }} verifikat importerade</li>
                        <li>{{ $importStats['transactions_imported'] ?? 0 }} transaktioner importerade</li>
                    </ul>
                    <button
                        wire:click="resetImport"
                        class="mt-4 text-sm text-green-700 hover:text-green-900"
                    >
                        Importera en ny fil
                    </button>
                </div>
            @elseif ($previewMode)
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <h3 class="font-semibold text-yellow-800 mb-2">Förhandsgranskning</h3>
                    <ul class="text-sm text-yellow-700 mb-4">
                        <li>{{ count($previewData['accounts'] ?? []) }} konton att importera</li>
                        <li>{{ count($previewData['vouchers'] ?? []) }} verifikat att importera</li>
                    </ul>

                    @if (!empty($previewData['accounts']))
                        <div class="mb-4">
                            <h4 class="text-sm font-medium text-gray-700 mb-1">Konton:</h4>
                            <div class="max-h-32 overflow-y-auto bg-white rounded p-2 text-xs">
                                @foreach ($previewData['accounts'] as $number => $name)
                                    <div>{{ $number }} - {{ $name }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="flex gap-2">
                        <button
                            wire:click="confirmImport"
                            class="flex-1 bg-green-600 text-white py-2 px-4 rounded-md hover:bg-green-700"
                        >
                            Bekräfta import
                        </button>
                        <button
                            wire:click="cancelImport"
                            class="flex-1 bg-gray-200 text-gray-700 py-2 px-4 rounded-md hover:bg-gray-300"
                        >
                            Avbryt
                        </button>
                    </div>
                </div>
            @else
                <div class="space-y-4">
                    <div>
                        <label for="importFile" class="block text-sm font-medium text-gray-700 mb-1">
                            Välj SIE-fil
                        </label>
                        <input
                            type="file"
                            id="importFile"
                            wire:model="importFile"
                            accept=".se,.si,.sie"
                            class="block w-full text-sm text-gray-500
                                file:mr-4 file:py-2 file:px-4
                                file:rounded-md file:border-0
                                file:text-sm file:font-semibold
                                file:bg-blue-50 file:text-blue-700
                                hover:file:bg-blue-100"
                        >
                        @error('importFile')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div wire:loading wire:target="importFile" class="text-sm text-gray-500">
                        Laddar upp fil...
                    </div>

                    <button
                        wire:click="preview"
                        class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 disabled:opacity-50"
                        wire:loading.attr="disabled"
                    >
                        Förhandsgranska
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>
