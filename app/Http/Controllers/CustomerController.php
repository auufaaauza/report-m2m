<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $selectedCustomerId = $request->integer('customer_id') ?: null;
        $search = trim((string) $request->query('search', ''));

        $customers = Customer::query()
            ->withCount('stores')
            ->orderBy('customer_code')
            ->get();

        $stores = Store::query()
            ->with('customer')
            ->when($selectedCustomerId !== null, fn ($q) => $q->where('customer_id', $selectedCustomerId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('store_code', 'like', "%{$search}%")
                        ->orWhere('alias_codes', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('serial_number_modem', 'like', "%{$search}%")
                        ->orWhere('imei', 'like', "%{$search}%")
                        ->orWhere('mac_address', 'like', "%{$search}%");
                });
            })
            ->orderBy('customer_id')
            ->orderBy('store_code')
            ->paginate(25)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'stores' => $stores,
            'selectedCustomerId' => $selectedCustomerId,
            'search' => $search,
        ]);
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_code' => ['required', 'string', 'max:32', 'unique:customers,customer_code'],
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['required', 'string', 'max:50'],
            'master_sheet_name' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string'],
        ]);

        Customer::query()->create([...$validated, 'is_active' => true]);

        return redirect()->route('customers.index')->with('success', 'Customer berhasil ditambahkan.');
    }

    public function storeStore(Request $request): RedirectResponse
    {
        $customerId = $request->integer('customer_id');

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'store_code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('stores', 'store_code')->where(fn ($q) => $q->where('customer_id', $customerId)),
            ],
            'alias_codes' => ['nullable', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:255'],
            'monthly_quota' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:255'],
            'serial_number_modem' => ['nullable', 'string', 'max:50', 'unique:stores,serial_number_modem'],
            'imei' => ['nullable', 'digits:15', 'unique:stores,imei'],
            'mac_address' => ['nullable', 'string', 'max:17'],
        ]);

        $validated['store_code'] = strtoupper(trim($validated['store_code']));
        $validated['alias_codes'] = $validated['alias_codes'] ? strtoupper(trim($validated['alias_codes'])) : null;
        $validated['imei'] = $validated['imei'] ?: null;
        $validated['serial_number_modem'] = $validated['serial_number_modem'] ? strtoupper(trim($validated['serial_number_modem'])) : null;
        $validated['mac_address'] = $validated['mac_address'] ? strtoupper(trim($validated['mac_address'])) : null;
        $validated['is_active'] = true;

        Store::query()->create($validated);

        return redirect()
            ->route('customers.index', ['customer_id' => $customerId])
            ->with('success', 'Store berhasil ditambahkan ke master data.');
    }

    public function updateStore(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'store_code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('stores', 'store_code')
                    ->where(fn ($q) => $q->where('customer_id', $store->customer_id))
                    ->ignore($store->id),
            ],
            'alias_codes' => ['nullable', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:255'],
            'monthly_quota' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:255'],
            'serial_number_modem' => ['nullable', 'string', 'max:50', Rule::unique('stores', 'serial_number_modem')->ignore($store->id)],
            'imei' => ['nullable', 'digits:15', Rule::unique('stores', 'imei')->ignore($store->id)],
            'mac_address' => ['nullable', 'string', 'max:17'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $store->update([
            'store_code' => strtoupper(trim($validated['store_code'])),
            'alias_codes' => $validated['alias_codes'] ? strtoupper(trim($validated['alias_codes'])) : null,
            'name' => $validated['name'],
            'monthly_quota' => $validated['monthly_quota'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'imei' => $validated['imei'] ?: null,
            'serial_number_modem' => $validated['serial_number_modem'] ? strtoupper(trim($validated['serial_number_modem'])) : null,
            'mac_address' => $validated['mac_address'] ? strtoupper(trim($validated['mac_address'])) : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Store {$store->store_code} berhasil diperbarui.");
    }

    public function destroyStore(Store $store): RedirectResponse
    {
        $code = $store->store_code;
        $store->delete();

        return back()->with('success', "Store {$code} berhasil dihapus.");
    }
}

