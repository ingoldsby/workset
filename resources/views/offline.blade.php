<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Offline') }} · Workset</title>
    <style>
        body { margin: 0; background: #17251f; color: white; font: 1rem/1.5 system-ui, sans-serif; }
        main { max-width: 24rem; margin: 20vh auto 0; padding: 1.5rem; }
        a { display: inline-block; background: #c4f455; color: #17251f; text-decoration: none;
            padding: .8rem 1.1rem; border-radius: .8rem; font-weight: 700; }
    </style>
</head>
<body>
    <main>
        <h1>{{ __('You’re offline') }}</h1>
        <p>{{ __('This page needs a connection. You can still log a workout if you’ve opened the logger online on this device.') }}</p>
        <a href="{{ route('log.index', absolute: false) }}">{{ __('Open workout logger') }}</a>
    </main>
</body>
</html>
