<div>
    @if($isOpen)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <!-- Background overlay -->
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="close"></div>

                <!-- Modal panel -->
                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                    <!-- Header -->
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b">
                        <div class="flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-medium text-gray-900">Bokför transaktion</h3>
                                <p class="text-sm text-gray-500">
                                    {{ number_format($transaction['amount'] ?? 0, 2, ',', ' ') }} kr
                                    &bull; {{ $transaction['date'] ?? '' }}
                                    &bull; {{ $transaction['description'] ?? '' }}
                                </p>
                            </div>
                            <button wire:click="close" class="text-gray-400 hover:text-gray-600">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <!-- Progress indicator -->
                        <div class="mt-4 flex items-center">
                            <div class="flex items-center">
                                <span class="flex items-center justify-center w-8 h-8 rounded-full {{ $step >= 1 ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-500' }}">1</span>
                                <span class="ml-2 text-sm {{ $step >= 1 ? 'text-indigo-600 font-medium' : 'text-gray-500' }}">Välj typ</span>
                            </div>
                            <div class="flex-1 mx-4 h-0.5 {{ $step >= 2 ? 'bg-indigo-600' : 'bg-gray-200' }}"></div>
                            <div class="flex items-center">
                                <span class="flex items-center justify-center w-8 h-8 rounded-full {{ $step >= 2 ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-500' }}">2</span>
                                <span class="ml-2 text-sm {{ $step >= 2 ? 'text-indigo-600 font-medium' : 'text-gray-500' }}">Detaljer</span>
                            </div>
                            <div class="flex-1 mx-4 h-0.5 {{ $step >= 3 ? 'bg-indigo-600' : 'bg-gray-200' }}"></div>
                            <div class="flex items-center">
                                <span class="flex items-center justify-center w-8 h-8 rounded-full {{ $step >= 3 ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-500' }}">3</span>
                                <span class="ml-2 text-sm {{ $step >= 3 ? 'text-indigo-600 font-medium' : 'text-gray-500' }}">Granska</span>
                            </div>
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 max-h-96 overflow-y-auto">
                        @if($step === 1)
                            <!-- Step 1: Choose template -->
                            <div class="mb-4">
                                <input type="text" placeholder="Sök mall..." class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            </div>

                            <div class="space-y-4">
                                @foreach($categories as $category)
                                    <div x-data="{ open: '{{ $category }}' === '{{ $recommendedCategory }}' }">
                                        <button @click="open = !open" class="w-full flex justify-between items-center px-4 py-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                            <span class="font-medium text-gray-900">
                                                {{ $categoryNames[$category] }}
                                                @if($category === $recommendedCategory)
                                                    <span class="ml-2 text-xs font-normal text-indigo-600">(rekommenderat)</span>
                                                @endif
                                            </span>
                                            <svg class="w-5 h-5 text-gray-500 transition-transform" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>

                                        <div x-show="open" x-collapse class="mt-2 space-y-1">
                                            @foreach($templatesByCategory[$category] ?? [] as $template)
                                                <button
                                                    wire:click="selectTemplate('{{ $template['id'] }}')"
                                                    class="w-full text-left px-4 py-3 border rounded-lg hover:bg-indigo-50 hover:border-indigo-300 transition-colors"
                                                >
                                                    <span class="font-medium text-gray-900">{{ $template['name'] }}</span>
                                                    <span class="block text-sm text-gray-500">{{ $template['description'] }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if($step === 2)
                            <!-- Step 2: Enter details -->
                            @if($selectedTemplate)
                                <h4 class="font-medium text-gray-900 mb-4">{{ $selectedTemplate['name'] }}</h4>

                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Beskrivning</label>
                                    <input type="text" wire:model="description" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                </div>

                                @if($selectedTemplateId === 'tax_payment')
                                    <p class="text-sm text-gray-600 mb-4">Fyll i beloppen som ingår i betalningen:</p>

                                    <div class="space-y-3">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Arbetsgivaravgifter (2731)</label>
                                            <input type="number" step="0.01" wire:model="templateData.employer_contributions" placeholder="0,00" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-right">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Avdragen preliminärskatt (2710)</label>
                                            <input type="number" step="0.01" wire:model="templateData.withheld_tax" placeholder="0,00" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-right">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Moms att betala (2650)</label>
                                            <input type="number" step="0.01" wire:model="templateData.vat_payment" placeholder="0,00" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-right">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">F-skatt (2518)</label>
                                            <input type="number" step="0.01" wire:model="templateData.preliminary_tax" placeholder="0,00" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-right">
                                        </div>
                                    </div>

                                    <div class="mt-4 p-3 bg-gray-50 rounded-lg">
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Summa:</span>
                                            <span class="font-medium">
                                                {{ number_format(($templateData['employer_contributions'] ?? 0) + ($templateData['withheld_tax'] ?? 0) + ($templateData['vat_payment'] ?? 0) + ($templateData['preliminary_tax'] ?? 0), 2, ',', ' ') }} kr
                                            </span>
                                        </div>
                                        <div class="flex justify-between text-sm text-gray-500">
                                            <span>Förväntat:</span>
                                            <span>{{ number_format(abs($transaction['amount'] ?? 0), 2, ',', ' ') }} kr</span>
                                        </div>
                                    </div>

                                @elseif($selectedTemplateId === 'back_taxes')
                                    <p class="text-sm text-gray-600 mb-4">Fyll i beloppen som ingår:</p>

                                    <div class="space-y-3">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Skattetyp</label>
                                            <select wire:model="templateData.tax_type" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                <option value="vat">Moms (2650)</option>
                                                <option value="employer">Arbetsgivaravgifter (2731)</option>
                                                <option value="preliminary">Preliminärskatt (2510)</option>
                                                <option value="other">Övrigt (2510)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Ursprungligt belopp</label>
                                            <input type="number" step="0.01" wire:model="templateData.original_amount" placeholder="0,00" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-right">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Ränta (8423)</label>
                                            <input type="number" step="0.01" wire:model="templateData.interest" placeholder="0,00" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-right">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Avgifter (6992)</label>
                                            <input type="number" step="0.01" wire:model="templateData.fees" placeholder="0,00" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-right">
                                        </div>
                                    </div>

                                    <div class="mt-4 p-3 bg-gray-50 rounded-lg">
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">Summa:</span>
                                            <span class="font-medium">
                                                {{ number_format(($templateData['original_amount'] ?? 0) + ($templateData['interest'] ?? 0) + ($templateData['fees'] ?? 0), 2, ',', ' ') }} kr
                                            </span>
                                        </div>
                                        <div class="flex justify-between text-sm text-gray-500">
                                            <span>Förväntat:</span>
                                            <span>{{ number_format(abs($transaction['amount'] ?? 0), 2, ',', ' ') }} kr</span>
                                        </div>
                                    </div>

                                @elseif($selectedTemplateId === 'vat_settlement')
                                    <p class="text-sm text-gray-600 mb-4">Fyll i saldona från momskontona:</p>

                                    <div class="space-y-3">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Utgående moms 25% (2611)</label>
                                            <input type="number" step="0.01" wire:model="templateData.output_vat_25" placeholder="0,00" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-right">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Utgående moms 12% (2621)</label>
                                            <input type="number" step="0.01" wire:model="templateData.output_vat_12" placeholder="0,00" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-right">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Utgående moms 6% (2631)</label>
                                            <input type="number" step="0.01" wire:model="templateData.output_vat_6" placeholder="0,00" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-right">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Ingående moms (2641)</label>
                                            <input type="number" step="0.01" wire:model="templateData.input_vat" placeholder="0,00" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-right">
                                        </div>
                                    </div>

                                    @php
                                        $outputTotal = ($templateData['output_vat_25'] ?? 0) + ($templateData['output_vat_12'] ?? 0) + ($templateData['output_vat_6'] ?? 0);
                                        $inputTotal = $templateData['input_vat'] ?? 0;
                                        $vatDiff = $outputTotal - $inputTotal;
                                    @endphp

                                    <div class="mt-4 p-3 bg-gray-50 rounded-lg">
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-600">Utgående moms totalt:</span>
                                            <span>{{ number_format($outputTotal, 2, ',', ' ') }} kr</span>
                                        </div>
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-600">Ingående moms:</span>
                                            <span>{{ number_format($inputTotal, 2, ',', ' ') }} kr</span>
                                        </div>
                                        <hr class="my-2">
                                        <div class="flex justify-between font-medium {{ $vatDiff > 0 ? 'text-red-600' : 'text-green-600' }}">
                                            <span>{{ $vatDiff > 0 ? 'Moms att betala:' : 'Moms att få tillbaka:' }}</span>
                                            <span>{{ number_format(abs($vatDiff), 2, ',', ' ') }} kr</span>
                                        </div>
                                    </div>

                                @else
                                    <!-- Simple template - just show the amount -->
                                    <p class="text-sm text-gray-600 mb-4">Belopp: <strong>{{ number_format(abs($transaction['amount'] ?? 0), 2, ',', ' ') }} kr</strong></p>

                                    @if($selectedTemplate['vat_rate'] ?? null)
                                        @php
                                            $amount = abs($transaction['amount'] ?? 0);
                                            $vatRate = $selectedTemplate['vat_rate'];
                                            $net = $amount / (1 + $vatRate / 100);
                                            $vat = $amount - $net;
                                        @endphp
                                        <div class="p-3 bg-gray-50 rounded-lg">
                                            <p class="text-sm text-gray-600">Moms {{ $vatRate }}%:</p>
                                            <div class="flex justify-between text-sm">
                                                <span>Netto:</span>
                                                <span>{{ number_format($net, 2, ',', ' ') }} kr</span>
                                            </div>
                                            <div class="flex justify-between text-sm">
                                                <span>Moms:</span>
                                                <span>{{ number_format($vat, 2, ',', ' ') }} kr</span>
                                            </div>
                                            <div class="flex justify-between font-medium">
                                                <span>Brutto:</span>
                                                <span>{{ number_format($amount, 2, ',', ' ') }} kr</span>
                                            </div>
                                        </div>
                                    @endif
                                @endif

                                @error('sum')
                                    <p class="mt-4 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                        @endif

                        @if($step === 3)
                            <!-- Step 3: Preview -->
                            <h4 class="font-medium text-gray-900 mb-2">Förhandsgranska verifikat</h4>

                            <div class="mb-4">
                                <p class="text-sm text-gray-500">Datum: {{ $transaction['date'] ?? '' }}</p>
                                <p class="text-sm text-gray-500">Beskrivning: {{ $description }}</p>
                            </div>

                            <table class="min-w-full divide-y divide-gray-200 border rounded-lg overflow-hidden">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Konto</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Debet</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Kredit</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($previewRows as $row)
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-900">{{ $row['account_number'] }}</td>
                                            <td class="px-4 py-2 text-sm text-right {{ $row['debit'] > 0 ? 'text-gray-900' : 'text-gray-400' }}">
                                                {{ $row['debit'] > 0 ? number_format($row['debit'], 2, ',', ' ') : '-' }}
                                            </td>
                                            <td class="px-4 py-2 text-sm text-right {{ $row['credit'] > 0 ? 'text-gray-900' : 'text-gray-400' }}">
                                                {{ $row['credit'] > 0 ? number_format($row['credit'], 2, ',', ' ') : '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-50">
                                    <tr>
                                        <td class="px-4 py-2 text-sm font-medium text-gray-900">Summa</td>
                                        <td class="px-4 py-2 text-sm text-right font-medium text-gray-900">
                                            {{ number_format(collect($previewRows)->sum('debit'), 2, ',', ' ') }}
                                        </td>
                                        <td class="px-4 py-2 text-sm text-right font-medium text-gray-900">
                                            {{ number_format(collect($previewRows)->sum('credit'), 2, ',', ' ') }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>

                            @php
                                $totalDebit = collect($previewRows)->sum('debit');
                                $totalCredit = collect($previewRows)->sum('credit');
                                $isBalanced = abs($totalDebit - $totalCredit) < 0.01;
                            @endphp

                            <div class="mt-4 flex items-center {{ $isBalanced ? 'text-green-600' : 'text-red-600' }}">
                                @if($isBalanced)
                                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                    </svg>
                                    <span class="text-sm font-medium">Balanserat</span>
                                @else
                                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                    </svg>
                                    <span class="text-sm font-medium">Ej balanserat</span>
                                @endif
                            </div>

                            @error('save')
                                <p class="mt-4 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>

                    <!-- Footer -->
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        @if($step === 1)
                            <button wire:click="close" class="w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:w-auto sm:text-sm">
                                Avbryt
                            </button>
                        @endif

                        @if($step === 2)
                            <button wire:click="generatePreview" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm">
                                Nästa
                            </button>
                            <button wire:click="goBack" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:w-auto sm:text-sm">
                                Tillbaka
                            </button>
                        @endif

                        @if($step === 3)
                            <button wire:click="save" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-green-600 text-base font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 sm:ml-3 sm:w-auto sm:text-sm">
                                Spara
                            </button>
                            <button wire:click="goBack" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:w-auto sm:text-sm">
                                Tillbaka
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
