@extends('layouts.app')

@section('title', 'Kategori & Aturan Klasifikasi')
@section('header', 'Master Kategori & Aturan Klasifikasi Keyword')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Add category & rule forms -->
    <div class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <h2 class="text-sm font-semibold text-slate-900 mb-3">Tambah Kategori Masalah</h2>
            <form method="POST" action="{{ route('categories.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Kategori</label>
                    <input type="text" name="name" required placeholder="Contoh: Maintenance" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Warna Grafik</label>
                        <input type="color" name="color" value="#0787A5" class="h-9 w-full rounded-lg border border-slate-300 cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Urutan</label>
                        <input type="number" name="sort_order" value="10" min="1" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="w-full py-2 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-xs font-semibold cursor-pointer">
                    Tambah Kategori
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <h2 class="text-sm font-semibold text-slate-900 mb-3">Tambah Aturan Keyword</h2>
            <form method="POST" action="{{ route('categories.rules.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Kategori Target</label>
                    <select name="category_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Keyword / Frasa</label>
                    <input type="text" name="keyword" required placeholder="Contoh: add booster" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Target Kolom PDF</label>
                        <select name="target_field" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="all">Semua (Problem/Reason/Solution)</option>
                            <option value="problem">Problem</option>
                            <option value="reason">Reason</option>
                            <option value="solution">Solution</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Prioritas (kecil = duluan)</label>
                        <input type="number" name="priority" value="50" min="1" max="999" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="w-full py-2 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-xs font-semibold cursor-pointer">
                    Simpan Aturan Keyword
                </button>
            </form>
        </div>
    </div>

    <!-- Categories & rules list -->
    <div class="lg:col-span-2 space-y-4">
        @foreach ($categories as $category)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <span class="w-3.5 h-3.5 rounded-full shrink-0" style="background-color: {{ $category->color }}"></span>
                        <h3 class="text-base font-semibold text-slate-900">{{ $category->name }}</h3>
                        @if ($category->is_default)
                            <span class="px-2 py-0.5 rounded-full text-[11px] bg-slate-100 text-slate-600">Default</span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-500">
                        {{ $category->tickets_count }} tiket &middot; {{ $category->classificationRules->count() }} keyword rules
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap gap-2">
                    @forelse ($category->classificationRules as $rule)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700">
                            <span class="font-mono text-[10px] text-slate-400">P{{ $rule->priority }}</span>
                            <span class="font-medium">{{ $rule->keyword }}</span>
                            <span class="text-[10px] text-slate-400">({{ $rule->target_field }})</span>
                            <form method="POST" action="{{ route('categories.rules.destroy', $rule) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Hapus aturan" class="text-slate-400 hover:text-rose-600 cursor-pointer">&times;</button>
                            </form>
                        </span>
                    @empty
                        <span class="text-xs text-slate-400 italic">Belum ada aturan keyword untuk kategori ini.</span>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

