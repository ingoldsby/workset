<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('history.index') }}" class="text-sm font-medium text-green-800">
            {{ __('← Back to history') }}
        </a>
    </x-slot>

    <div class="mx-auto max-w-xl px-4 py-8">
        <form action="{{ route('cardioImport.store') }}" method="post" enctype="multipart/form-data" class="space-y-6 rounded-xl bg-white p-6 shadow-sm">
            @csrf
            <div>
                <h1 class="text-xl font-semibold text-gray-900">{{ __('Import cardio') }}</h1>
                <p class="mt-2 text-sm text-gray-600">
                    {{ __('Choose a single workout exported as a TCX file from iCardio or another fitness app. On iPhone, save the export to Files first.') }}
                </p>
            </div>
            <div>
                <label for="activity" class="block font-medium text-gray-900">{{ __('TCX file (up to 2 MB)') }}</label>
                <input id="activity" name="activity" type="file" required
                    class="mt-2 block w-full rounded-lg border border-dashed border-gray-300 p-3 text-sm text-gray-700">
                <x-input-error :messages="$errors->get('activity')" class="mt-2" />
            </div>
            <div>
                <label for="cardioType" class="block font-medium text-gray-900">{{ __('Activity type') }}</label>
                <select id="cardioType" name="cardioType" class="mt-2 w-full rounded-lg border-gray-300">
                    <option value="">{{ __('Detect from file') }}</option>
                    @foreach($types as $type)
                        <option value="{{ $type->value }}" @selected(old('cardioType') === $type->value)>
                            {{ __($type->label()) }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('cardioType')" class="mt-2" />
            </div>
            <div>
                <label for="sessionId" class="block font-medium text-gray-900">{{ __('Link to workout') }}</label>
                <select id="sessionId" name="sessionId" class="mt-2 w-full rounded-lg border-gray-300">
                    <option value="">{{ __('Create a new workout') }}</option>
                    @foreach($sessions as $session)
                        <option value="{{ $session->id }}" @selected(old('sessionId', request('sessionId')) === $session->id)>
                            {{ $session->started_at->format('D j M Y, g:i a') }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('sessionId')" class="mt-2" />
            </div>
            <p class="text-sm leading-relaxed text-gray-600">
                {{ __('Workset saves the time, duration and available distance, calories and heart rate summaries. It discards the file and GPS track. Your workout’s usual sharing permissions apply.') }}
            </p>
            <button type="submit" class="w-full rounded-lg bg-[#17251f] px-4 py-3 font-semibold text-white hover:bg-[#324d40]">
                {{ __('Import activity') }}
            </button>
        </form>
    </div>
</x-app-layout>
