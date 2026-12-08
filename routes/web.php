<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\MasterDataImportController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'active.admin'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // PDF Import & Preview Staging
    Route::get('/imports', [ImportController::class, 'index'])->name('imports.index');
    Route::post('/imports', [ImportController::class, 'upload'])->name('imports.upload');
    Route::get('/imports/{importHistory}/preview', [ImportController::class, 'preview'])->name('imports.preview');
    Route::post('/imports/{importHistory}/commit', [ImportController::class, 'commit'])->name('imports.commit');
    Route::delete('/imports/{importHistory}', [ImportController::class, 'cancel'])->name('imports.cancel');

    // Tickets
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::post('/tickets/bulk-edit', [TicketController::class, 'bulkEdit'])->name('tickets.bulk-edit');
    Route::put('/tickets/bulk-update', [TicketController::class, 'bulkUpdate'])->name('tickets.bulk-update');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/edit', [TicketController::class, 'edit'])->name('tickets.edit');
    Route::put('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
    Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');

    // Monthly Reports & Excel Export
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    // Master Customer & Stores
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'storeCustomer'])->name('customers.store');
    Route::post('/stores', [CustomerController::class, 'storeStore'])->name('stores.store');
    Route::get('/stores/import-template', [MasterDataImportController::class, 'downloadTemplate'])->name('stores.import-template');
    Route::post('/stores/import', [MasterDataImportController::class, 'import'])->name('stores.import');
    Route::put('/stores/{store}', [CustomerController::class, 'updateStore'])->name('stores.update');
    Route::delete('/stores/{store}', [CustomerController::class, 'destroyStore'])->name('stores.destroy');

    // Categories & Classification Rules
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'storeCategory'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'updateCategory'])->name('categories.update');
    Route::post('/categories/rules', [CategoryController::class, 'storeRule'])->name('categories.rules.store');
    Route::delete('/categories/rules/{rule}', [CategoryController::class, 'destroyRule'])->name('categories.rules.destroy');

    // Admin Account Management
    Route::resource('admins', AdminController::class)->except(['show']);
});
