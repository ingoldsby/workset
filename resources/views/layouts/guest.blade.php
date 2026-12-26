<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        @if(request()->routeIs('login'))
            @include('layouts.pwa')
        @endif

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col justify-center items-center p-4 bg-[#f5f7f3]">
            <div>
                <a href="{{ route('log.index') }}" class="flex items-center gap-3 text-3xl font-extrabold tracking-tight text-[#17251f]">
                    <x-application-logo class="w-12 h-12" /> Workset
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 p-6 sm:p-8 bg-white border border-gray-200 shadow-sm rounded-2xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
