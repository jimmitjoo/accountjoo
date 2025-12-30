<div>
    <h1 class="text-2xl font-bold mb-6">Inställningar</h1>

    @if ($successMessage)
        <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg">
            <p class="text-green-700">{{ $successMessage }}</p>
        </div>
    @endif

    @if ($errorMessage)
        <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
            <p class="text-red-700">{{ $errorMessage }}</p>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Företagslista -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-semibold">Mina företag</h2>
                <button
                    wire:click="openCreateForm"
                    class="text-sm bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700"
                >
                    + Nytt företag
                </button>
            </div>

            @if ($this->organizations->isEmpty())
                <p class="text-gray-500 text-sm">Du har inga företag ännu. Skapa ditt första företag.</p>
            @else
                <ul class="space-y-2">
                    @foreach ($this->organizations as $org)
                        <li>
                            <button
                                wire:click="selectOrganization({{ $org->id }})"
                                class="w-full text-left p-3 rounded-lg border {{ $selectedOrganizationId === $org->id ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:bg-gray-50' }}"
                            >
                                <span class="font-medium">{{ $org->name }}</span>
                                <span class="text-sm text-gray-500 block">{{ $org->org_number }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <!-- Huvudinnehåll -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Skapa företag formulär -->
            @if ($showCreateForm)
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-lg font-semibold mb-4">Skapa nytt företag</h2>
                    <form wire:submit.prevent="createOrganization">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Företagsnamn *</label>
                                <input
                                    type="text"
                                    wire:model="name"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="Exempel AB"
                                >
                                @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Organisationsnummer *</label>
                                <input
                                    type="text"
                                    wire:model="orgNumber"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="556123-4567"
                                >
                                @error('orgNumber') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Momsperiod</label>
                                <select
                                    wire:model="vatPeriod"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                >
                                    <option value="monthly">Månadsvis</option>
                                    <option value="quarterly">Kvartalsvis</option>
                                    <option value="yearly">Årsvis</option>
                                </select>
                            </div>

                            <div class="flex gap-2">
                                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                                    Skapa företag
                                </button>
                                <button type="button" wire:click="$set('showCreateForm', false)" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300">
                                    Avbryt
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            @endif

            <!-- Redigera företag formulär -->
            @if ($showEditForm && $this->currentOrganization)
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-lg font-semibold mb-4">Redigera företag</h2>
                    <form wire:submit.prevent="updateOrganization">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Företagsnamn *</label>
                                <input
                                    type="text"
                                    wire:model="name"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                >
                                @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Organisationsnummer *</label>
                                <input
                                    type="text"
                                    wire:model="orgNumber"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                >
                                @error('orgNumber') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Momsperiod</label>
                                <select
                                    wire:model="vatPeriod"
                                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                >
                                    <option value="monthly">Månadsvis</option>
                                    <option value="quarterly">Kvartalsvis</option>
                                    <option value="yearly">Årsvis</option>
                                </select>
                            </div>

                            <div class="flex gap-2">
                                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                                    Spara ändringar
                                </button>
                                <button type="button" wire:click="$set('showEditForm', false)" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300">
                                    Avbryt
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            @endif

            <!-- Valt företag info -->
            @if ($this->currentOrganization && !$showCreateForm && !$showEditForm)
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h2 class="text-lg font-semibold">{{ $this->currentOrganization->name }}</h2>
                            <p class="text-gray-500">{{ $this->currentOrganization->org_number }}</p>
                        </div>
                        <button
                            wire:click="openEditForm"
                            class="text-sm text-blue-600 hover:text-blue-800"
                        >
                            Redigera
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <span class="text-gray-500">Momsperiod:</span>
                            <span class="ml-2">
                                @if ($this->currentOrganization->vat_period === 'monthly') Månadsvis
                                @elseif ($this->currentOrganization->vat_period === 'quarterly') Kvartalsvis
                                @else Årsvis
                                @endif
                            </span>
                        </div>
                        <div>
                            <span class="text-gray-500">Antal konton:</span>
                            <span class="ml-2">{{ $this->currentOrganization->accounts->count() }}</span>
                        </div>
                    </div>
                </div>

                <!-- Kontoplan -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-lg font-semibold mb-4">Kontoplan</h2>

                    @if ($this->currentOrganization->accounts->count() > 0)
                        <p class="text-green-600 mb-4">
                            BAS-kontoplanen är aktiverad med {{ $this->currentOrganization->accounts->count() }} konton.
                        </p>
                    @else
                        <p class="text-gray-500 mb-4">
                            Kontoplanen är inte skapad ännu. Klicka på knappen nedan för att skapa den svenska BAS-kontoplanen.
                        </p>
                        <button
                            wire:click="seedAccounts"
                            class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700"
                        >
                            Skapa BAS-kontoplan
                        </button>
                    @endif
                </div>

                <!-- Räkenskapsår -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-lg font-semibold">Räkenskapsår</h2>
                        <button
                            wire:click="openFiscalYearForm"
                            class="text-sm bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700"
                        >
                            + Nytt räkenskapsår
                        </button>
                    </div>

                    @if ($showFiscalYearForm)
                        <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                            <h3 class="font-medium mb-3">Skapa räkenskapsår</h3>
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Namn</label>
                                    <input
                                        type="text"
                                        wire:model="fiscalYearName"
                                        class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    >
                                    @error('fiscalYearName') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Startdatum</label>
                                        <input
                                            type="date"
                                            wire:model="fiscalYearStart"
                                            class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        >
                                        @error('fiscalYearStart') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Slutdatum</label>
                                        <input
                                            type="date"
                                            wire:model="fiscalYearEnd"
                                            class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        >
                                        @error('fiscalYearEnd') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <button wire:click="createFiscalYear" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                                        Skapa
                                    </button>
                                    <button wire:click="$set('showFiscalYearForm', false)" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300">
                                        Avbryt
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($this->currentOrganization->fiscalYears->isEmpty())
                        <p class="text-gray-500 text-sm">Inga räkenskapsår skapade ännu.</p>
                    @else
                        <ul class="space-y-2">
                            @php $currentFiscalYearId = session('current_fiscal_year_id'); @endphp
                            @foreach ($this->currentOrganization->fiscalYears as $fy)
                                <li class="flex items-center justify-between p-3 rounded-lg border {{ $currentFiscalYearId === $fy->id ? 'border-blue-500 bg-blue-50' : 'border-gray-200' }}">
                                    <div>
                                        <span class="font-medium">{{ $fy->name }}</span>
                                        <span class="text-sm text-gray-500 block">
                                            {{ $fy->start_date->format('Y-m-d') }} - {{ $fy->end_date->format('Y-m-d') }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if ($fy->is_locked)
                                            <span class="text-xs bg-gray-200 text-gray-600 px-2 py-1 rounded">Låst</span>
                                        @endif
                                        @if ($currentFiscalYearId !== $fy->id)
                                            <button
                                                wire:click="selectFiscalYear({{ $fy->id }})"
                                                class="text-sm text-blue-600 hover:text-blue-800"
                                            >
                                                Välj
                                            </button>
                                        @else
                                            <span class="text-sm text-green-600">Aktivt</span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            <!-- Ingen organisation vald -->
            @if (!$this->currentOrganization && !$showCreateForm)
                <div class="bg-white rounded-lg shadow p-6 text-center">
                    <p class="text-gray-500 mb-4">Välj ett företag i listan till vänster eller skapa ett nytt.</p>
                    <button
                        wire:click="openCreateForm"
                        class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700"
                    >
                        Skapa ditt första företag
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>
