<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800">{{ __('History') }}</h2>
            <a href="{{ route('cardioImport.create') }}" class="rounded-lg bg-[#17251f] px-4 py-3 text-sm font-semibold text-white hover:bg-[#324d40]">
                {{ __('Import cardio') }}
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-3 sm:px-6 lg:px-8">
            @livewire('history.session-history')
        </div>
    </div>
</x-app-layout>
