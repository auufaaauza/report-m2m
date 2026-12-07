<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Login') — {{ config('app.name', 'Ticket Analytics') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-6 text-center">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-[#1F3864] text-white font-bold text-lg shadow-sm">
                TA
            </div>
            <h1 class="mt-3 text-xl font-bold tracking-tight text-[#1F3864]">Ticket Analytics</h1>
            <p class="mt-1 text-sm text-slate-500">Internal SLA & M2M Service Report Management</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
            @yield('content')
        </div>

        <p class="mt-6 text-center text-xs text-slate-400">
            Internal Administrator Portal &middot; PT Netciti Persada
        </p>
    </div>
</body>
</html>

