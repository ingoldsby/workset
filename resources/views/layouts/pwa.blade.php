<link rel="manifest" href="/manifest.json">
<link rel="apple-touch-icon" sizes="180x180" href="/images/icons/icon-180x180.png">
<meta name="theme-color" content="#17251f">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Workset">
<script
    src="/pwa-register.js"
    data-shell="{{ route('log.shell', absolute: false) }}"
    data-offline="{{ route('offline', absolute: false) }}"
    data-logout="{{ route('logout', absolute: false) }}"
    @isset($account) data-account="{{ $account }}" @endisset
    @if(request()->routeIs('login')) data-signed-out @endif
></script>
