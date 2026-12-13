<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') - {{ $schoolSetting->card_header_title ?? 'MIS DARUSSALAM' }} Absensi Digital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F5F8F7] text-[#17365D] antialiased">
    @yield('content')
    @stack('scripts')
</body>
</html>
