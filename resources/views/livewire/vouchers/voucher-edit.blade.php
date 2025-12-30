<div>
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Redigera verifikat #{{ str_pad($voucher->voucher_number, 3, '0', STR_PAD_LEFT) }}</h1>
        @if($isLocked)
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                Räkenskapsåret är låst
            </span>
        @endif
    </div>

    <form wire:submit="save">
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="date" class="block text-sm font-medium text-gray-700">Datum</label>
                    <input type="date" id="date" wire:model="date" @if($isLocked) disabled @endif class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm @error('date') border-red-500 @enderror @if($isLocked) bg-gray-100 @endif">
                    @error('date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700">Beskrivning</label>
                    <input type="text" id="description" wire:model="description" @if($isLocked) disabled @endif placeholder="Valfri beskrivning..." class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm @if($isLocked) bg-gray-100 @endif">
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-1/3">Konto</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Beskrivning</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Debet</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Kredit</th>
                        <th scope="col" class="px-4 py-3 w-12"></th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($rows as $index => $row)
                        <tr>
                            <td class="px-4 py-2">
                                <select wire:model.live="rows.{{ $index }}.account_id" @if($isLocked) disabled @endif class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm @if($isLocked) bg-gray-100 @endif">
                                    <option value="">Välj konto...</option>
                                    @foreach($accounts as $account)
                                        <option value="{{ $account->id }}">{{ $account->number }} {{ $account->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-4 py-2">
                                <input type="text" wire:model="rows.{{ $index }}.description" @if($isLocked) disabled @endif placeholder="Beskrivning..." class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm @if($isLocked) bg-gray-100 @endif">
                            </td>
                            <td class="px-4 py-2">
                                <input type="number" step="0.01" wire:model.blur="rows.{{ $index }}.debit" @if($isLocked) disabled @endif placeholder="0,00" class="block w-full text-right rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm @if($isLocked) bg-gray-100 @endif">
                            </td>
                            <td class="px-4 py-2">
                                <input type="number" step="0.01" wire:model.blur="rows.{{ $index }}.credit" @if($isLocked) disabled @endif placeholder="0,00" class="block w-full text-right rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm @if($isLocked) bg-gray-100 @endif">
                            </td>
                            <td class="px-4 py-2 text-center">
                                @if(!$isLocked && count($rows) > 2)
                                    <button type="button" wire:click="removeRow({{ $index }})" class="text-red-600 hover:text-red-800">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="2" class="px-4 py-3">
                            @if(!$isLocked)
                                <button type="button" wire:click="addRow" class="inline-flex items-center text-sm text-indigo-600 hover:text-indigo-800">
                                    <svg class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    Lägg till rad
                                </button>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-medium">
                            {{ number_format($totalDebit, 2, ',', ' ') }}
                        </td>
                        <td class="px-4 py-3 text-right font-medium">
                            {{ number_format($totalCredit, 2, ',', ' ') }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Documents Section --}}
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Bifogade dokument</h3>

            {{-- Existing Documents --}}
            @if($documents->count() > 0)
                <ul class="space-y-2 mb-4">
                    @foreach($documents as $document)
                        <li class="flex items-center justify-between p-3 bg-gray-50 rounded">
                            <div class="flex items-center">
                                @if($document->isPdf())
                                    <svg class="h-6 w-6 text-red-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                @else
                                    <svg class="h-6 w-6 text-blue-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                @endif
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $document->filename }}</p>
                                    <p class="text-xs text-gray-500">{{ $document->humanReadableSize() }}</p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('documents.download', $document) }}" class="text-indigo-600 hover:text-indigo-800 text-sm">
                                    Ladda ner
                                </a>
                                @if(!$isLocked)
                                    <button type="button" wire:click="deleteDocument({{ $document->id }})" wire:confirm="Vill du radera detta dokument?" class="text-red-600 hover:text-red-800">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-gray-500 mb-4">Inga dokument bifogade</p>
            @endif

            {{-- Upload New Documents --}}
            @if(!$isLocked)
                <div class="flex items-center justify-center w-full">
                    <label for="newDocuments" class="flex flex-col items-center justify-center w-full h-32 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100">
                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                            <svg class="w-8 h-8 mb-2 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            <p class="mb-1 text-sm text-gray-500"><span class="font-semibold">Klicka för att ladda upp</span> eller dra och släpp</p>
                            <p class="text-xs text-gray-500">PDF, JPG, PNG (max 10MB)</p>
                        </div>
                        <input id="newDocuments" type="file" wire:model="newDocuments" multiple accept=".pdf,.jpg,.jpeg,.png,.gif" class="hidden" />
                    </label>
                </div>
                @error('newDocuments.*') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror

                @if($newDocuments && count($newDocuments) > 0)
                    <div class="mt-4">
                        <h4 class="text-sm font-medium text-gray-700 mb-2">Nya filer att ladda upp:</h4>
                        <ul class="space-y-2">
                            @foreach($newDocuments as $doc)
                                <li class="flex items-center justify-between p-2 bg-green-50 rounded">
                                    <div class="flex items-center">
                                        <svg class="h-5 w-5 text-green-500 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span class="text-sm text-gray-900">{{ $doc->getClientOriginalName() }}</span>
                                    </div>
                                    <span class="text-xs text-gray-500">{{ number_format($doc->getSize() / 1024, 0) }} KB</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div wire:loading wire:target="newDocuments" class="mt-4">
                    <div class="flex items-center text-sm text-gray-500">
                        <svg class="animate-spin h-4 w-4 mr-2 text-indigo-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Laddar upp...
                    </div>
                </div>
            @endif
        </div>

        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                @if($isBalanced)
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                        <svg class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Balanserat
                    </span>
                @else
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                        <svg class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Ej balanserat ({{ number_format(abs($totalDebit - $totalCredit), 2, ',', ' ') }})
                    </span>
                @endif

                @if(!$isLocked)
                    <button type="button" wire:click="delete" wire:confirm="Är du säker på att du vill radera detta verifikat?" class="inline-flex items-center text-sm text-red-600 hover:text-red-800">
                        <svg class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Radera
                    </button>
                @endif
            </div>

            <div class="flex items-center space-x-3">
                @error('balance') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @error('rows') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @error('fiscal_year') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                <a href="{{ route('vouchers.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Avbryt
                </a>
                @if(!$isLocked)
                    <button type="submit" @if(!$isBalanced) disabled @endif class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed">
                        Spara
                    </button>
                @endif
            </div>
        </div>
    </form>
</div>
