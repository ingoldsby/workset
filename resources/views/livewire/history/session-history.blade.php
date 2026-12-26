<div class="space-y-6">
    <div class="bg-white overflow-hidden shadow-sm rounded-2xl">
        <div class="p-4 sm:p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-6">
                {{ __('Training History') }}
            </h3>

            <!-- Filters -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div>
                    <label for="history-search" class="block text-sm font-medium text-gray-700 mb-1">{{ __('Search') }}</label>
                    <input id="history-search"
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('Search exercises or cardio...') }}"
                        class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                    >
                </div>
                <div>
                    <label for="history-from" class="block text-sm font-medium text-gray-700 mb-1">{{ __('From') }}</label>
                    <input id="history-from"
                        type="date"
                        wire:model.live="dateFrom"
                        class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                    >
                </div>
                <div>
                    <label for="history-to" class="block text-sm font-medium text-gray-700 mb-1">{{ __('To') }}</label>
                    <input id="history-to"
                        type="date"
                        wire:model.live="dateTo"
                        class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 rounded-md shadow-sm"
                    >
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Status') }}</label>
                    <div class="space-y-2">
                        <label class="inline-flex items-center">
                            <input
                                type="checkbox"
                                wire:model.live="showCompleted"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                            >
                            <span class="ml-2 text-sm text-gray-700">{{ __('Completed') }}</span>
                        </label>
                        <label class="inline-flex items-center ml-4">
                            <input
                                type="checkbox"
                                wire:model.live="showIncomplete"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                            >
                            <span class="ml-2 text-sm text-gray-700">{{ __('Incomplete') }}</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Session List -->
            @if($sessions->isEmpty())
                <div class="text-center py-12 text-gray-500">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="mt-4">{{ __('No sessions found.') }}</p>
                    <p class="text-sm mt-2">{{ __('Start logging your workouts to see them here.') }}</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach($sessions as $session)
                        <a
                            href="{{ route('history.show', $session) }}"
                            class="block border border-gray-200 rounded-xl p-4 hover:border-green-700 hover:shadow-sm transition"
                        >
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <div class="font-semibold text-gray-900">
                                        {{ $session->started_at->format('l, j F Y') }}
                                    </div>
                                    <div class="text-sm text-gray-600">
                                        {{ $session->started_at->format('g:i A') }}
                                        @if($session->completed_at)
                                            - {{ $session->completed_at->format('g:i A') }}
                                            ({{ round($session->started_at->diffInMinutes($session->completed_at)) }} min)
                                        @endif
                                    </div>
                                </div>
                                <div>
                                    @if($session->completed_at)
                                        <span class="inline-flex items-center px-2 py-1 bg-green-100 text-green-800 rounded text-xs">
                                            {{ __('Completed') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 bg-yellow-100 text-yellow-800 rounded text-xs">
                                            {{ __('In Progress') }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if($session->exercises->isNotEmpty())
                                <div class="text-sm text-gray-600">
                                    {{ trans_choice('{1} 1 exercise|[2,*] :count exercises', $session->exercises->count()) }},
                                    {{ trans_choice('{1} 1 set|[0,*] :count sets', $session->session_sets_count) }}
                                </div>
                                <div class="mt-2 text-sm text-gray-700">
                                    {{ $session->exercises->take(3)->map(fn($exercise) => $exercise->getExerciseName())->implode(', ') }}
                                    @if($session->exercises->count() > 3)
                                        {{ __('and more…') }}
                                    @endif
                                </div>
                            @endif

                            @foreach($session->cardioEntries as $entry)
                                <div class="mt-2 text-sm text-gray-700">
                                    {{ $entry->cardio_type->label() }}
                                    @if($entry->distance !== null)
                                        · {{ $entry->distance }} {{ $entry->distance_unit }}
                                    @endif
                                </div>
                            @endforeach
                        </a>
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $sessions->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
