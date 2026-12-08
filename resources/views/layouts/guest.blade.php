<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Login') — {{ config('app.name', 'Netciti M2M Reports') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f6f8fb] text-slate-800 antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-6 text-center">
            <img src="{{ asset('storage/netciti-logo.png') }}" alt="Netciti Persada" class="mx-auto h-20 w-auto object-contain">
            <p class="mt-3 text-sm text-slate-500">Portal Laporan Layanan M2M</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 sm:p-8">
            @yield('content')
        </div>

        <p class="mt-6 text-center text-xs text-slate-400">PT Netciti Persada</p>
    </div>
</body>
</html>

