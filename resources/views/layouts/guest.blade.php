<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') - {{ $schoolSetting->card_header_title ?? 'MIS DARUSSALAM' }} Absensi Digital</title>
    @if(!empty($schoolSetting?->logo_path))
        <link rel="icon" href="{{ asset('storage/' . $schoolSetting->logo_path) }}">
        <link rel="apple-touch-icon" href="{{ asset('storage/' . $schoolSetting->logo_path) }}">
    @else
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%2317365D'/%3E%3Cpath d='M32 9L38 24L53 30L38 36L32 51L26 36L11 30L26 24Z' fill='%23087F5B' stroke='%23D6AD55' stroke-width='2'/%3E%3C/svg%3E">
    @endif
    <x-motion-boot />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F5F8F7] text-[#17365D] antialiased">
    @yield('content')
    @stack('scripts')
</body>
</html>
