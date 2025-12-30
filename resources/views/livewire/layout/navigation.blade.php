<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" wire:navigate class="text-xl font-bold text-indigo-600">
                        Accountjoo
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-4 sm:-my-px sm:ms-10 sm:flex items-center">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>
                        Dashboard
                    </x-nav-link>

                    <!-- Bokföring Dropdown -->
                    <div class="relative" x-data="{ openMenu: false }">
                        <button @click="openMenu = !openMenu" @click.outside="openMenu = false"
                            class="inline-flex items-center px-3 py-2 text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300 focus:outline-none transition duration-150 ease-in-out {{ request()->routeIs('vouchers.*') ? 'text-gray-900 border-b-2 border-indigo-400' : '' }}">
                            Bokföring
                            <svg class="ml-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div x-show="openMenu" x-transition class="absolute left-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50">
                            <a href="{{ route('vouchers.index') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Verifikat</a>
                            <a href="{{ route('vouchers.create') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Nytt verifikat</a>
                            <hr class="my-1">
                            <a href="{{ route('bank-import.index') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Bankimport</a>
                            <a href="{{ route('sie.index') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">SIE Import/Export</a>
                        </div>
                    </div>

                    <!-- Kunder & Fakturor Dropdown -->
                    <div class="relative" x-data="{ openMenu: false }">
                        <button @click="openMenu = !openMenu" @click.outside="openMenu = false"
                            class="inline-flex items-center px-3 py-2 text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300 focus:outline-none transition duration-150 ease-in-out {{ request()->routeIs('customers.*') || request()->routeIs('invoices.*') ? 'text-gray-900 border-b-2 border-indigo-400' : '' }}">
                            Fakturering
                            <svg class="ml-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div x-show="openMenu" x-transition class="absolute left-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50">
                            <a href="{{ route('customers.index') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Kunder</a>
                            <a href="{{ route('customers.create') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Ny kund</a>
                            <hr class="my-1">
                            <a href="{{ route('invoices.index') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Fakturor</a>
                            <a href="{{ route('invoices.create') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Ny faktura</a>
                        </div>
                    </div>

                    <!-- Rapporter Dropdown -->
                    <div class="relative" x-data="{ openMenu: false }">
                        <button @click="openMenu = !openMenu" @click.outside="openMenu = false"
                            class="inline-flex items-center px-3 py-2 text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300 focus:outline-none transition duration-150 ease-in-out {{ request()->routeIs('reports.*') ? 'text-gray-900 border-b-2 border-indigo-400' : '' }}">
                            Rapporter
                            <svg class="ml-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div x-show="openMenu" x-transition class="absolute left-0 mt-2 w-56 bg-white rounded-md shadow-lg py-1 z-50">
                            <p class="px-4 py-1 text-xs font-semibold text-gray-400 uppercase">Bokföringsrapporter</p>
                            <a href="{{ route('reports.journal') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Dagbok</a>
                            <a href="{{ route('reports.general-ledger') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Huvudbok</a>
                            <hr class="my-1">
                            <p class="px-4 py-1 text-xs font-semibold text-gray-400 uppercase">Ekonomiska rapporter</p>
                            <a href="{{ route('reports.income-statement') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Resultaträkning</a>
                            <a href="{{ route('reports.balance-sheet') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Balansräkning</a>
                            <hr class="my-1">
                            <p class="px-4 py-1 text-xs font-semibold text-gray-400 uppercase">Skattedeklarationer</p>
                            <a href="{{ route('reports.vat-report') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Momsrapport</a>
                            <a href="{{ route('reports.annual-report') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Årsredovisning</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('settings.index')" wire:navigate>
                            Inställningar
                        </x-dropdown-link>

                        <x-dropdown-link :href="route('profile')" wire:navigate>
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <button wire:click="logout" class="w-full text-start">
                            <x-dropdown-link>
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </button>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>
                Dashboard
            </x-responsive-nav-link>

            <!-- Bokföring -->
            <div class="border-t border-gray-200 pt-2">
                <p class="px-4 py-1 text-xs font-semibold text-gray-400 uppercase">Bokföring</p>
                <x-responsive-nav-link :href="route('vouchers.index')" :active="request()->routeIs('vouchers.index')" wire:navigate>
                    Verifikat
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('vouchers.create')" :active="request()->routeIs('vouchers.create')" wire:navigate>
                    Nytt verifikat
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('bank-import.index')" :active="request()->routeIs('bank-import.index')" wire:navigate>
                    Bankimport
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('sie.index')" :active="request()->routeIs('sie.index')" wire:navigate>
                    SIE Import/Export
                </x-responsive-nav-link>
            </div>

            <!-- Fakturering -->
            <div class="border-t border-gray-200 pt-2">
                <p class="px-4 py-1 text-xs font-semibold text-gray-400 uppercase">Fakturering</p>
                <x-responsive-nav-link :href="route('customers.index')" :active="request()->routeIs('customers.index')" wire:navigate>
                    Kunder
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('customers.create')" :active="request()->routeIs('customers.create')" wire:navigate>
                    Ny kund
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('invoices.index')" :active="request()->routeIs('invoices.index')" wire:navigate>
                    Fakturor
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('invoices.create')" :active="request()->routeIs('invoices.create')" wire:navigate>
                    Ny faktura
                </x-responsive-nav-link>
            </div>

            <!-- Rapporter -->
            <div class="border-t border-gray-200 pt-2">
                <p class="px-4 py-1 text-xs font-semibold text-gray-400 uppercase">Bokföringsrapporter</p>
                <x-responsive-nav-link :href="route('reports.journal')" :active="request()->routeIs('reports.journal')" wire:navigate>
                    Dagbok
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('reports.general-ledger')" :active="request()->routeIs('reports.general-ledger')" wire:navigate>
                    Huvudbok
                </x-responsive-nav-link>
            </div>

            <div class="border-t border-gray-200 pt-2">
                <p class="px-4 py-1 text-xs font-semibold text-gray-400 uppercase">Ekonomiska rapporter</p>
                <x-responsive-nav-link :href="route('reports.income-statement')" :active="request()->routeIs('reports.income-statement')" wire:navigate>
                    Resultaträkning
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('reports.balance-sheet')" :active="request()->routeIs('reports.balance-sheet')" wire:navigate>
                    Balansräkning
                </x-responsive-nav-link>
            </div>

            <div class="border-t border-gray-200 pt-2">
                <p class="px-4 py-1 text-xs font-semibold text-gray-400 uppercase">Skattedeklarationer</p>
                <x-responsive-nav-link :href="route('reports.vat-report')" :active="request()->routeIs('reports.vat-report')" wire:navigate>
                    Momsrapport
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('reports.annual-report')" :active="request()->routeIs('reports.annual-report')" wire:navigate>
                    Årsredovisning
                </x-responsive-nav-link>
            </div>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="font-medium text-sm text-gray-500">{{ auth()->user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('settings.index')" wire:navigate>
                    Inställningar
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('profile')" wire:navigate>
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <button wire:click="logout" class="w-full text-start">
                    <x-responsive-nav-link>
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </button>
            </div>
        </div>
    </div>
</nav>
