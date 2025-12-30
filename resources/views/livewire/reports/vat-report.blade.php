<div>
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Momsrapport</h1>
        @if($reportGenerated && ($report['total_output_vat'] > 0 || $report['input_vat'] > 0))
            <a href="{{ route('reports.vat-report.pdf', ['start' => $periods[$selectedPeriod]['start'] ?? '', 'end' => $periods[$selectedPeriod]['end'] ?? '']) }}"
               target="_blank"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                Exportera PDF
            </a>
        @endif
    </div>

    <div class="bg-white rounded-lg shadow mb-6 p-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label for="periodType" class="block text-sm font-medium text-gray-700">Periodtyp</label>
                <select id="periodType" wire:model.live="periodType" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <option value="monthly">Månadsvis</option>
                    <option value="quarterly">Kvartalsvis</option>
                    <option value="yearly">Helår</option>
                </select>
            </div>
            <div>
                <label for="selectedYear" class="block text-sm font-medium text-gray-700">År</label>
                <select id="selectedYear" wire:model.live="selectedYear" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label for="selectedPeriod" class="block text-sm font-medium text-gray-700">Period</label>
                <select id="selectedPeriod" wire:model.live="selectedPeriod" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <option value="">Välj period</option>
                    @foreach($periods as $index => $period)
                        <option value="{{ $index }}">{{ $period['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button
                    wire:click="generateReport"
                    class="w-full px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                    {{ $selectedPeriod === null ? 'disabled' : '' }}
                >
                    Generera rapport
                </button>
            </div>
        </div>
    </div>

    @if($reportGenerated)
        @if($report['total_output_vat'] > 0 || $report['input_vat'] > 0)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- VAT Summary -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-900">Momssammanställning</h2>
                        <p class="text-sm text-gray-600">{{ $periods[$selectedPeriod]['label'] ?? '' }}</p>
                    </div>

                    <div class="p-6">
                        <dl class="space-y-4">
                            <div class="border-b border-gray-100 pb-4">
                                <dt class="text-sm font-medium text-gray-500">Utgående moms 25%</dt>
                                <dd class="mt-1 text-lg font-semibold text-gray-900">{{ number_format($report['output_vat_25'], 2, ',', ' ') }} kr</dd>
                            </div>
                            <div class="border-b border-gray-100 pb-4">
                                <dt class="text-sm font-medium text-gray-500">Utgående moms 12%</dt>
                                <dd class="mt-1 text-lg font-semibold text-gray-900">{{ number_format($report['output_vat_12'], 2, ',', ' ') }} kr</dd>
                            </div>
                            <div class="border-b border-gray-100 pb-4">
                                <dt class="text-sm font-medium text-gray-500">Utgående moms 6%</dt>
                                <dd class="mt-1 text-lg font-semibold text-gray-900">{{ number_format($report['output_vat_6'], 2, ',', ' ') }} kr</dd>
                            </div>
                            <div class="border-b border-gray-100 pb-4 bg-gray-50 -mx-6 px-6 py-2">
                                <dt class="text-sm font-medium text-gray-700">Summa utgående moms</dt>
                                <dd class="mt-1 text-lg font-bold text-gray-900">{{ number_format($report['total_output_vat'], 2, ',', ' ') }} kr</dd>
                            </div>
                            <div class="border-b border-gray-100 pb-4">
                                <dt class="text-sm font-medium text-gray-500">Ingående moms</dt>
                                <dd class="mt-1 text-lg font-semibold text-gray-900">{{ number_format($report['input_vat'], 2, ',', ' ') }} kr</dd>
                            </div>
                            <div class="pt-2 {{ $report['vat_to_pay'] >= 0 ? 'bg-red-50' : 'bg-green-50' }} -mx-6 px-6 py-4 rounded-b-lg">
                                <dt class="text-sm font-bold {{ $report['vat_to_pay'] >= 0 ? 'text-red-700' : 'text-green-700' }}">
                                    {{ $report['vat_to_pay'] >= 0 ? 'Moms att betala' : 'Moms att få tillbaka' }}
                                </dt>
                                <dd class="mt-1 text-2xl font-bold {{ $report['vat_to_pay'] >= 0 ? 'text-red-900' : 'text-green-900' }}">
                                    {{ number_format(abs($report['vat_to_pay']), 2, ',', ' ') }} kr
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- SKV 4700 Data -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-900">SKV 4700 - Momsdeklaration</h2>
                        <p class="text-sm text-gray-600">Underlag för skattedeklaration</p>
                    </div>

                    <div class="p-6">
                        <dl class="space-y-3">
                            <div class="grid grid-cols-3 gap-4 text-sm border-b border-gray-100 pb-2">
                                <dt class="font-medium text-gray-500">Ruta</dt>
                                <dt class="font-medium text-gray-500">Beskrivning</dt>
                                <dt class="font-medium text-gray-500 text-right">Belopp</dt>
                            </div>

                            <div class="grid grid-cols-3 gap-4 text-sm">
                                <dd class="font-mono text-gray-700">Ruta 05</dd>
                                <dd class="text-gray-600">Försäljning 25%</dd>
                                <dd class="text-right font-semibold">{{ number_format($skv4700['ruta_05'], 0, ',', ' ') }}</dd>
                            </div>

                            <div class="grid grid-cols-3 gap-4 text-sm">
                                <dd class="font-mono text-gray-700">Ruta 06</dd>
                                <dd class="text-gray-600">Försäljning 12%</dd>
                                <dd class="text-right font-semibold">{{ number_format($skv4700['ruta_06'], 0, ',', ' ') }}</dd>
                            </div>

                            <div class="grid grid-cols-3 gap-4 text-sm">
                                <dd class="font-mono text-gray-700">Ruta 07</dd>
                                <dd class="text-gray-600">Försäljning 6%</dd>
                                <dd class="text-right font-semibold">{{ number_format($skv4700['ruta_07'], 0, ',', ' ') }}</dd>
                            </div>

                            <div class="grid grid-cols-3 gap-4 text-sm border-t border-gray-200 pt-2">
                                <dd class="font-mono text-gray-700">Ruta 10</dd>
                                <dd class="text-gray-600">Utgående moms 25%</dd>
                                <dd class="text-right font-semibold">{{ number_format($skv4700['ruta_10'], 0, ',', ' ') }}</dd>
                            </div>

                            <div class="grid grid-cols-3 gap-4 text-sm">
                                <dd class="font-mono text-gray-700">Ruta 11</dd>
                                <dd class="text-gray-600">Utgående moms 12%</dd>
                                <dd class="text-right font-semibold">{{ number_format($skv4700['ruta_11'], 0, ',', ' ') }}</dd>
                            </div>

                            <div class="grid grid-cols-3 gap-4 text-sm">
                                <dd class="font-mono text-gray-700">Ruta 12</dd>
                                <dd class="text-gray-600">Utgående moms 6%</dd>
                                <dd class="text-right font-semibold">{{ number_format($skv4700['ruta_12'], 0, ',', ' ') }}</dd>
                            </div>

                            <div class="grid grid-cols-3 gap-4 text-sm border-t border-gray-200 pt-2">
                                <dd class="font-mono text-gray-700">Ruta 48</dd>
                                <dd class="text-gray-600">Ingående moms</dd>
                                <dd class="text-right font-semibold">{{ number_format($skv4700['ruta_48'], 0, ',', ' ') }}</dd>
                            </div>

                            <div class="grid grid-cols-3 gap-4 text-sm border-t-2 border-gray-300 pt-3 bg-gray-50 -mx-6 px-6 py-3">
                                <dd class="font-mono font-bold text-gray-900">Ruta 49</dd>
                                <dd class="font-bold text-gray-900">Moms att betala/få tillbaka</dd>
                                <dd class="text-right font-bold text-lg {{ $skv4700['ruta_49'] >= 0 ? 'text-red-700' : 'text-green-700' }}">
                                    {{ number_format($skv4700['ruta_49'], 0, ',', ' ') }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        @else
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-12 text-center">
                    <p class="text-sm text-gray-500">Inga momstransaktioner för vald period</p>
                </div>
            </div>
        @endif
    @endif
</div>
