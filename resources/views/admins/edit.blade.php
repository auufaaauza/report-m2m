@extends('layouts.app')

@section('title', 'Edit Admin')
@section('header', 'Edit Akun Administrator')

@section('content')
<div class="max-w-xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <form method="POST" action="{{ route('admins.update', $admin) }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nama Lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name', $admin->name) }}" required
                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#0787A5] focus:outline-none">
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $admin->email) }}" required
                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#0787A5] focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Kata Sandi Baru (opsional)</label>
            <input id="password" type="password" name="password"
                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#0787A5] focus:outline-none">
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi Kata Sandi Baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation"
                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#0787A5] focus:outline-none">
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $admin->is_active) ? 'checked' : '' }} class="rounded border-slate-300 text-[#182B72]">
            <span>Akun aktif</span>
        </label>

        <div class="pt-3 flex items-center gap-3">
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-sm font-semibold cursor-pointer">
                Perbarui Admin
            </button>
            <a href="{{ route('admins.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">
                Batal
            </a>
        </div>
    </form>
</div>
@endsection

