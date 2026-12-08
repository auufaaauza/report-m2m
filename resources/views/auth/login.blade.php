@extends('layouts.guest')

@section('title', 'Login Administrator')

@section('content')
    <h2 class="text-lg font-semibold text-slate-900">Masuk Administrator</h2>
    <p class="mt-1 text-sm text-slate-500">Gunakan akun administrator internal yang terdaftar.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="mt-5 space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email Administrator</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#0787A5] focus:ring-2 focus:ring-[#0787A5]/20 focus:outline-none"
                placeholder="admin@perusahaan.co.id"
            >
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Kata Sandi</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#0787A5] focus:ring-2 focus:ring-[#0787A5]/20 focus:outline-none"
                placeholder="••••••••"
            >
        </div>

        <div class="flex items-center justify-between">
            <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-[#182B72] focus:ring-[#0787A5]">
                <span>Ingat sesi ini</span>
            </label>
        </div>

        <button
            type="submit"
            class="w-full py-2.5 px-4 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-sm font-semibold transition shadow-sm cursor-pointer"
        >
            Masuk ke Dashboard
        </button>
    </form>
@endsection

