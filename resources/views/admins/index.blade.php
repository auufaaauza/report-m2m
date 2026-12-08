@extends('layouts.app')

@section('title', 'Manajemen Admin')
@section('header', 'Manajemen Akun Administrator')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
    <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <form method="GET" action="{{ route('admins.index') }}" class="flex items-center gap-2">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Cari nama atau email admin..."
                class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm w-64 focus:border-[#0787A5] focus:outline-none"
            >
            <button type="submit" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium">
                Cari
            </button>
        </form>

        <a href="{{ route('admins.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-sm font-medium transition">
            + Tambah Admin
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                <tr>
                    <th class="px-5 py-3 text-left font-semibold">Nama</th>
                    <th class="px-5 py-3 text-left font-semibold">Email</th>
                    <th class="px-5 py-3 text-left font-semibold">Status</th>
                    <th class="px-5 py-3 text-left font-semibold">Login Terakhir</th>
                    <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($admins as $admin)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 font-medium text-slate-900">
                            {{ $admin->name }}
                            @if (auth()->id() === $admin->id)
                                <span class="ml-1.5 px-2 py-0.5 text-[11px] rounded-full bg-blue-50 text-[#0787A5] font-medium">Anda</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $admin->email }}</td>
                        <td class="px-5 py-3.5">
                            @if ($admin->is_active)
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">Aktif</span>
                            @else
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-slate-500">
                            {{ $admin->last_login_at ? $admin->last_login_at->format('d M Y H:i') : 'Belum pernah' }}
                        </td>
                        <td class="px-5 py-3.5 text-right space-x-2">
                            <a href="{{ route('admins.edit', $admin) }}" class="text-[#0787A5] hover:underline font-medium">Edit</a>
                            @if (auth()->id() !== $admin->id)
                                <form method="POST" action="{{ route('admins.destroy', $admin) }}" class="inline" onsubmit="return confirm('Hapus akun administrator {{ $admin->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline font-medium cursor-pointer">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data administrator.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="p-4 border-t border-slate-200">
        {{ $admins->links() }}
    </div>
</div>
@endsection

