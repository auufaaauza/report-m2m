<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\StoreAdminRequest;
use App\Http\Requests\Admin\UpdateAdminRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $admins = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admins.index', [
            'admins' => $admins,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admins.create');
    }

    public function store(StoreAdminRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('admins.index')
            ->with('success', 'Akun administrator baru berhasil ditambahkan.');
    }

    public function edit(User $admin): View
    {
        return view('admins.edit', [
            'admin' => $admin,
        ]);
    }

    public function update(UpdateAdminRequest $request, User $admin): RedirectResponse
    {
        $validated = $request->validated();
        $isActive = $request->boolean('is_active', true);

        if ($request->user()?->id === $admin->id && ! $isActive) {
            return back()
                ->withInput()
                ->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        if (! $isActive && User::query()->where('is_active', true)->where('id', '!=', $admin->id)->count() === 0) {
            return back()
                ->withInput()
                ->withErrors(['is_active' => 'Minimal harus ada satu akun administrator aktif.']);
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $isActive,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $admin->update($payload);

        return redirect()
            ->route('admins.index')
            ->with('success', 'Data administrator berhasil diperbarui.');
    }

    public function destroy(Request $request, User $admin): RedirectResponse
    {
        if ($request->user()?->id === $admin->id) {
            return back()->withErrors(['delete' => 'Anda tidak dapat menghapus akun yang sedang digunakan.']);
        }

        if (User::query()->where('is_active', true)->where('id', '!=', $admin->id)->count() === 0) {
            return back()->withErrors(['delete' => 'Minimal harus ada satu akun administrator aktif di sistem.']);
        }

        $admin->delete();

        return redirect()
            ->route('admins.index')
            ->with('success', 'Akun administrator berhasil dihapus.');
    }
}

