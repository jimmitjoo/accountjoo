<div>
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Årsredovisning</h1>
        <div class="flex items-center gap-4">
            @if($fiscalYearLocked)
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                    Låst
                </span>
            @endif
            <a href="{{ route('reports.annual-report.pdf', ['fiscal_year_id' => $selectedFiscalYearId]) }}"
               target="_blank"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500">
                Exportera PDF
            </a>
        </div>
    </div>

    @if(session('message'))
        <div class="bg-green-50 border border-green-200 rounded-md p-4 mb-6">
            <p class="text-sm text-green-700">{{ session('message') }}</p>
        </div>
    @endif

    <div class="bg-white rounded-lg shadow mb-6 p-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="fiscalYear" class="block text-sm font-medium text-gray-700">Räkenskapsår</label>
                <select id="fiscalYear" wire:model.live="selectedFiscalYearId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    @foreach($this->fiscalYears as $year)
                        <option value="{{ $year->id }}">
                            {{ $year->name }} ({{ $year->start_date->format('Y-m-d') }} - {{ $year->end_date->format('Y-m-d') }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                @if(!$fiscalYearLocked)
                    <button wire:click="lockFiscalYear"
                            wire:confirm="Är du säker på att du vill låsa räkenskapsåret? Detta kan inte ångras."
                            class="px-4 py-2 bg-yellow-600 text-white rounded-md hover:bg-yellow-700">
                        Lås räkenskapsår
                    </button>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Income Statement (Resultaträkning) -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Resultaträkning</h2>
                <p class="text-sm text-gray-600">{{ $companyInfo['fiscal_year_start'] ?? '' }} - {{ $companyInfo['fiscal_year_end'] ?? '' }}</p>
            </div>
            <div class="p-6">
                <table class="w-full text-sm">
                    <tbody>
                        <tr class="border-b">
                            <td class="py-2 font-medium">Nettoomsättning</td>
                            <td class="py-2 text-right">{{ number_format($incomeStatement['net_sales'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="border-b">
                            <td class="py-2 font-medium">Övriga intäkter</td>
                            <td class="py-2 text-right">{{ number_format($incomeStatement['other_revenue'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="border-b bg-gray-50">
                            <td class="py-2 font-bold">Summa intäkter</td>
                            <td class="py-2 text-right font-bold">{{ number_format($incomeStatement['total_revenue'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="border-b">
                            <td class="py-2 font-medium">Rörelsekostnader</td>
                            <td class="py-2 text-right">-{{ number_format($incomeStatement['operating_expenses'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="border-b bg-gray-50">
                            <td class="py-2 font-bold">Rörelseresultat</td>
                            <td class="py-2 text-right font-bold">{{ number_format($incomeStatement['operating_result'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="border-b">
                            <td class="py-2 font-medium">Finansiella poster, netto</td>
                            <td class="py-2 text-right">{{ number_format($incomeStatement['financial_net'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="border-b">
                            <td class="py-2 font-medium">Skatt</td>
                            <td class="py-2 text-right">-{{ number_format($incomeStatement['tax'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="bg-indigo-50">
                            <td class="py-3 font-bold text-indigo-900">Årets resultat</td>
                            <td class="py-3 text-right font-bold text-indigo-900 {{ ($incomeStatement['year_result'] ?? 0) >= 0 ? '' : 'text-red-700' }}">
                                {{ number_format($incomeStatement['year_result'] ?? 0, 0, ',', ' ') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Balance Sheet (Balansräkning) -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Balansräkning</h2>
                <p class="text-sm text-gray-600">Per {{ $companyInfo['fiscal_year_end'] ?? '' }}</p>
            </div>
            <div class="p-6">
                <table class="w-full text-sm">
                    <tbody>
                        <tr class="border-b bg-gray-100">
                            <td colspan="2" class="py-2 font-bold">Tillgångar</td>
                        </tr>
                        <tr class="border-b">
                            <td class="py-2 pl-4">Anläggningstillgångar</td>
                            <td class="py-2 text-right">{{ number_format($balanceSheet['total_fixed_assets'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="border-b">
                            <td class="py-2 pl-4">Omsättningstillgångar</td>
                            <td class="py-2 text-right">{{ number_format($balanceSheet['total_current_assets'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="border-b bg-gray-50">
                            <td class="py-2 font-bold">Summa tillgångar</td>
                            <td class="py-2 text-right font-bold">{{ number_format($balanceSheet['total_assets'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>

                        <tr class="border-b bg-gray-100">
                            <td colspan="2" class="py-2 font-bold">Eget kapital och skulder</td>
                        </tr>
                        <tr class="border-b">
                            <td class="py-2 pl-4">Aktiekapital</td>
                            <td class="py-2 text-right">{{ number_format($balanceSheet['share_capital'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="border-b">
                            <td class="py-2 pl-4">Balanserad vinst</td>
                            <td class="py-2 text-right">{{ number_format($balanceSheet['retained_earnings'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="border-b">
                            <td class="py-2 pl-4">Årets resultat</td>
                            <td class="py-2 text-right">{{ number_format($incomeStatement['year_result'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="border-b bg-gray-50">
                            <td class="py-2 font-bold">Summa eget kapital</td>
                            <td class="py-2 text-right font-bold">{{ number_format(($balanceSheet['total_equity'] ?? 0) + ($incomeStatement['year_result'] ?? 0), 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="border-b">
                            <td class="py-2 pl-4">Skulder</td>
                            <td class="py-2 text-right">{{ number_format($balanceSheet['total_liabilities'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        <tr class="bg-indigo-50">
                            <td class="py-3 font-bold text-indigo-900">Summa eget kapital och skulder</td>
                            <td class="py-3 text-right font-bold text-indigo-900">{{ number_format(($balanceSheet['total_equity'] ?? 0) + ($incomeStatement['year_result'] ?? 0) + ($balanceSheet['total_liabilities'] ?? 0), 0, ',', ' ') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Key Ratios (Nyckeltal) -->
    <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Nyckeltal</h2>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="text-center">
                    <p class="text-sm text-gray-500">Vinstmarginal</p>
                    <p class="text-2xl font-bold {{ ($keyRatios['profit_margin'] ?? 0) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ number_format($keyRatios['profit_margin'] ?? 0, 1, ',', ' ') }}%
                    </p>
                </div>
                <div class="text-center">
                    <p class="text-sm text-gray-500">Soliditet</p>
                    <p class="text-2xl font-bold text-blue-600">
                        {{ number_format($keyRatios['equity_ratio'] ?? 0, 1, ',', ' ') }}%
                    </p>
                </div>
                <div class="text-center">
                    <p class="text-sm text-gray-500">Räntabilitet på eget kapital</p>
                    <p class="text-2xl font-bold {{ ($keyRatios['return_on_equity'] ?? 0) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ number_format($keyRatios['return_on_equity'] ?? 0, 1, ',', ' ') }}%
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Management Report (Förvaltningsberättelse) -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Förvaltningsberättelse</h2>
        </div>
        <div class="p-6">
            @error('locked')
                <div class="bg-red-50 border border-red-200 rounded-md p-4 mb-4">
                    <p class="text-sm text-red-700">{{ $message }}</p>
                </div>
            @enderror

            <form wire:submit.prevent="saveManagementReport" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Allmänt om verksamheten</label>
                    <textarea
                        wire:model="managementReport.business_description"
                        rows="4"
                        class="w-full rounded-md border-gray-300 shadow-sm"
                        placeholder="Beskriv bolagets verksamhet..."
                        {{ $fiscalYearLocked ? 'disabled' : '' }}
                    ></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Väsentliga händelser under året</label>
                    <textarea
                        wire:model="managementReport.significant_events"
                        rows="3"
                        class="w-full rounded-md border-gray-300 shadow-sm"
                        placeholder="Beskriv viktiga händelser..."
                        {{ $fiscalYearLocked ? 'disabled' : '' }}
                    ></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Förväntad framtida utveckling</label>
                    <textarea
                        wire:model="managementReport.future_outlook"
                        rows="3"
                        class="w-full rounded-md border-gray-300 shadow-sm"
                        placeholder="Beskriv förväntad utveckling..."
                        {{ $fiscalYearLocked ? 'disabled' : '' }}
                    ></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Antal anställda</label>
                        <input
                            type="number"
                            wire:model="managementReport.number_of_employees"
                            class="w-full rounded-md border-gray-300 shadow-sm"
                            {{ $fiscalYearLocked ? 'disabled' : '' }}
                        >
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Medelantal anställda</label>
                        <input
                            type="number"
                            step="0.1"
                            wire:model="managementReport.average_employees"
                            class="w-full rounded-md border-gray-300 shadow-sm"
                            {{ $fiscalYearLocked ? 'disabled' : '' }}
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Ägarstruktur</label>
                    <textarea
                        wire:model="managementReport.ownership_structure"
                        rows="2"
                        class="w-full rounded-md border-gray-300 shadow-sm"
                        placeholder="Beskriv ägarstrukturen..."
                        {{ $fiscalYearLocked ? 'disabled' : '' }}
                    ></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Resultatdisposition</label>
                    <textarea
                        wire:model="managementReport.profit_appropriation"
                        rows="2"
                        class="w-full rounded-md border-gray-300 shadow-sm"
                        placeholder="Förslag till disposition av vinst/förlust..."
                        {{ $fiscalYearLocked ? 'disabled' : '' }}
                    ></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Övriga upplysningar</label>
                    <textarea
                        wire:model="managementReport.other_disclosures"
                        rows="3"
                        class="w-full rounded-md border-gray-300 shadow-sm"
                        placeholder="Övriga upplysningar..."
                        {{ $fiscalYearLocked ? 'disabled' : '' }}
                    ></textarea>
                </div>

                @if(!$fiscalYearLocked)
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                            Spara förvaltningsberättelse
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </div>
</div>
