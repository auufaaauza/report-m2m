@extends('layouts.app')

@section('title', 'Customer & Store')
@section('header', 'Master Data Customer & Store')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <!-- Customers list + add -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-5">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Daftar Perusahaan (Customer)</h2>
            <span class="text-xs text-slate-500">{{ $customers->count() }} customer</span>
        </div>

        <div class="space-y-2">
            @foreach ($customers as $cust)
                <a href="{{ route('customers.index', ['customer_id' => $cust->id]) }}"
                   class="block p-3 rounded-xl border transition {{ $selectedCustomerId === $cust->id ? 'border-[#0787A5] bg-blue-50/50' : 'border-slate-200 hover:bg-slate-50' }}">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-mono font-semibold text-[#182B72]">{{ $cust->customer_code }}</span>
                        <span class="text-xs text-slate-500">{{ $cust->stores_count }} store</span>
                    </div>
                    <div class="mt-0.5 text-sm font-medium text-slate-900">{{ $cust->name }}</div>
                    <div class="text-xs text-slate-500">Short: {{ $cust->short_name }} &middot; Sheet: {{ $cust->master_sheet_name }}</div>
                </a>
            @endforeach
        </div>

        <div class="pt-4 border-t border-slate-200" x-data="{ open: false }">
            <button type="button" @click="open = !open" class="text-xs font-semibold text-[#0787A5] hover:underline cursor-pointer">
                + Tambah Customer Baru
            </button>
            <form x-show="open" x-transition method="POST" action="{{ route('customers.store') }}" class="mt-3 space-y-3" style="display: none;">
                @csrf
                <input type="text" name="customer_code" placeholder="Customer ID (cth: 6637000005)" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                <input type="text" name="name" placeholder="Nama Perusahaan" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="short_name" placeholder="Singkatan (MAP)" required class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    <input type="text" name="master_sheet_name" placeholder="Nama Sheet Master" required class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>
                <textarea name="address" rows="2" placeholder="Alamat (opsional)" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs"></textarea>
                <button type="submit" class="w-full py-2 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-xs font-semibold cursor-pointer">
                    Simpan Customer
                </button>
            </form>
        </div>
    </div>

    <!-- Stores table + add store -->
    <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm">
        <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <form method="GET" action="{{ route('customers.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="customer_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Customer</option>
                    @foreach ($customers as $cust)
                        <option value="{{ $cust->id }}" @selected($selectedCustomerId === $cust->id)>{{ $cust->short_name }} — {{ $cust->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode, nama, serial, IMEI, MAC..." class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium cursor-pointer">Filter</button>
            </form>

            <div class="flex gap-2">
            <div x-data="{ open: false }">
                <button type="button" @click="open = !open" class="px-3.5 py-2 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-xs font-semibold cursor-pointer">
                    + Tambah Store
                </button>
                <div x-show="open" x-transition class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4" style="display: none;">
                    <div @click.outside="open = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
                        <h3 class="text-base font-semibold text-slate-900 mb-4">Tambah Store Baru</h3>
                        <form method="POST" action="{{ route('stores.store') }}" class="space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Customer</label>
                                <select name="customer_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    @foreach ($customers as $cust)
                                        <option value="{{ $cust->id }}" @selected($selectedCustomerId === $cust->id)>{{ $cust->short_name }} — {{ $cust->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Kode Store</label>
                                    <input type="text" name="store_code" required placeholder="CX2I" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Alias (opsional)</label>
                                    <input type="text" name="alias_codes" placeholder="WW01" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Lokasi / Nama Store</label>
                                <input type="text" name="name" required placeholder="CROCS - Trans Studio Mall Bali" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Serial Number Modem (opsional)</label>
                                <input type="text" name="serial_number_modem" maxlength="50" placeholder="Nomor serial modem" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">IMEI Modem (15 digit)</label>
                                    <input type="text" name="imei" inputmode="numeric" maxlength="15" placeholder="15 digit IMEI" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">MAC Address</label>
                                    <input type="text" name="mac_address" maxlength="17" placeholder="FC83C614008C" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Kuota / Bulan</label>
                                    <input type="text" name="monthly_quota" placeholder="100 Gb" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan</label>
                                    <input type="text" name="notes" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                </div>
                            </div>
                            <div class="pt-2 flex justify-end gap-2">
                                <button type="button" @click="open = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-medium">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#182B72] btn-primary text-white text-xs font-semibold cursor-pointer">Simpan Store</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div x-data="{ importOpen: false }">
                <button type="button" @click="importOpen = true" class="px-3.5 py-2 rounded-xl border border-[#0787A5] text-[#0787A5] hover:bg-blue-50 text-xs font-semibold cursor-pointer">
                    Import Massal
                </button>
                <a href="{{ route('stores.import-template') }}" class="block mt-1 text-center text-[11px] text-slate-500 hover:underline">Unduh template</a>
                <div x-show="importOpen" x-transition class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4" style="display: none;">
                    <div @click.outside="importOpen = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl">
                        <h3 class="text-base font-semibold text-slate-900 mb-2">Import Master Data Massal</h3>
                        <p class="text-xs leading-5 text-slate-600 mb-4">Gunakan format List Smart M2M. Baris yang cocok memperbarui data modem dan informasi store; kode store baru akan ditambahkan ke customer yang dipilih pada kolom CUSTOMER.</p>
                        <form method="POST" action="{{ route('stores.import') }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <input type="file" name="file" required accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" class="block w-full text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold">
                            <div class="flex items-center justify-end gap-2">
                                <button type="button" @click="importOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-medium">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#182B72] btn-primary text-white text-xs font-semibold cursor-pointer">Import Data</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Customer</th>
                        <th class="px-4 py-3 text-left font-semibold">Kode</th>
                        <th class="px-4 py-3 text-left font-semibold">Lokasi Site / Nama Store</th>
                        <th class="px-4 py-3 text-left font-semibold">Serial Number Modem</th>
                        <th class="px-4 py-3 text-left font-semibold">IMEI Modem</th>
                        <th class="px-4 py-3 text-left font-semibold">MAC Address</th>
                        <th class="px-4 py-3 text-left font-semibold">Kuota/Bln</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($stores as $store)
                        <tr class="hover:bg-slate-50" x-data="{ editOpen: false }">
                            <td class="px-4 py-3 text-xs font-semibold text-[#182B72]">{{ $store->customer->short_name }}</td>
                            <td class="px-4 py-3 font-mono font-semibold text-slate-900">
                                {{ $store->store_code }}
                                @if ($store->alias_codes)
                                    <span class="block text-[11px] font-normal text-slate-500">Alias: {{ $store->alias_codes }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $store->name }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $store->serial_number_modem ?? '-' }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $store->imei ?? '-' }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $store->mac_address ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $store->monthly_quota ?? '-' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button type="button" @click="editOpen = true" class="text-xs text-[#0787A5] hover:underline font-medium cursor-pointer mr-3">Edit</button>
                                <form method="POST" action="{{ route('stores.destroy', $store) }}" class="inline" onsubmit="return confirm('Hapus store {{ $store->store_code }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 hover:underline font-medium cursor-pointer">Hapus</button>
                                </form>
                                <div x-show="editOpen" x-transition class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4" style="display: none;">
                                    <div @click.outside="editOpen = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl text-left">
                                        <h3 class="text-base font-semibold text-slate-900 mb-4">Edit {{ $store->store_code }}</h3>
                                        <form method="POST" action="{{ route('stores.update', $store) }}" class="space-y-3">
                                            @csrf
                                            @method('PUT')
                                            <div class="grid grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Kode Store</label>
                                                    <input type="text" name="store_code" required maxlength="40" value="{{ $store->store_code }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Alias</label>
                                                    <input type="text" name="alias_codes" maxlength="120" value="{{ $store->alias_codes }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 mb-1">Lokasi / Nama Store</label>
                                                <input type="text" name="name" required maxlength="255" value="{{ $store->name }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 mb-1">Serial Number Modem</label>
                                                <input type="text" name="serial_number_modem" maxlength="50" value="{{ $store->serial_number_modem }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                            </div>
                                            <div class="grid grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">IMEI Modem (15 digit)</label>
                                                    <input type="text" name="imei" inputmode="numeric" maxlength="15" value="{{ $store->imei }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">MAC Address</label>
                                                    <input type="text" name="mac_address" maxlength="17" value="{{ $store->mac_address }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
                                                </div>
                                            </div>
                                            <div class="grid grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Kuota / Bulan</label>
                                                    <input type="text" name="monthly_quota" maxlength="40" value="{{ $store->monthly_quota }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan</label>
                                                    <input type="text" name="notes" maxlength="255" value="{{ $store->notes }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                                </div>
                                            </div>
                                            <div class="pt-2 flex justify-end gap-2">
                                                <button type="button" @click="editOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-medium">Batal</button>
                                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#182B72] btn-primary text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-500">Belum ada data store yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200">
            {{ $stores->links() }}
        </div>
    </div>
</div>
@endsection

