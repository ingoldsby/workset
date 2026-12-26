<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        @include('layouts.pwa', ['account' => auth()->id()])

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased" data-account="{{ auth()->id() }}" data-workout-sync="{{ route('quickWorkouts.store', absolute: false) }}">
        <div class="min-h-screen bg-[#f5f7f3]">
            @include('layouts.navigation')

            <div hidden data-sync-success role="status" class="bg-green-100 p-4 text-center">
                {{ __('Your workouts synced.') }}
                <a class="underline" href="{{ route('history.index') }}">{{ __('View updated history') }}</a>
            </div>
            <div hidden data-sync-error role="status" class="bg-amber-100 p-4 text-center">
                <a class="underline" href="{{ route('log.index') }}">{{ __('Open your workout log to check sync.') }}</a>
            </div>

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
        @livewireScripts
    </body>
</html>
