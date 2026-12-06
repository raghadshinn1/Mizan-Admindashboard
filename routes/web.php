<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\InvoiceExtractionController;

Route::get('/', [LandingController::class, 'index'])->name('home');
Route::post('/subscribe', [LandingController::class, 'subscribe'])->name('subscribe');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/admin', [AuthController::class, 'createAdmin'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'storeAdmin'])->middleware('throttle:5,1')->name('admin.login.store');
    Route::get('/setup', [SetupController::class, 'create'])->name('setup');
    Route::post('/setup', [SetupController::class, 'store'])->name('setup.store');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'admin.role'])->get('/admin/dashboard', [WorkspaceController::class, 'dashboard'])
    ->name('admin.dashboard');

Route::get('/dashboard', function () {
    return redirect()->route('dashboard');
})->middleware('auth')->name('dashboard.redirect');

Route::middleware('auth')->prefix('app')->group(function () {
    Route::get('dashboard', [WorkspaceController::class, 'dashboard'])->name('dashboard');
    Route::get('sales', [WorkspaceController::class, 'sales'])->name('sales');
    Route::get('purchases', [WorkspaceController::class, 'purchases'])->name('purchases');
    Route::view('ai-invoice-capture', 'app.ai-invoice-capture')
        ->middleware('accountant.role')
        ->name('ai-capture');
    Route::get('payments', [WorkspaceController::class, 'payments'])->name('payments');
    Route::get('accounting', [WorkspaceController::class, 'accounting'])->name('accounting');
    Route::get('reports', [WorkspaceController::class, 'reports'])->name('reports');
    Route::get('contacts', [WorkspaceController::class, 'contacts'])->name('contacts');
    Route::get('settings', [WorkspaceController::class, 'settings'])->name('settings');

    Route::post('contacts', [WorkspaceController::class, 'storeContact'])->name('contacts.store');
    Route::post('invoices', [WorkspaceController::class, 'storeInvoice'])->name('invoices.store');
    Route::post('invoices/{invoice}/approve', [WorkspaceController::class, 'approveInvoice'])->name('invoices.approve');
    Route::post('payments', [WorkspaceController::class, 'storePayment'])->name('payments.store');
    Route::post('journal-entries', [WorkspaceController::class, 'storeJournalEntry'])->name('journal.store');
    Route::get('reports/export', [WorkspaceController::class, 'exportReport'])->name('reports.export');
    Route::post('reports/periods/{period}/file', [WorkspaceController::class, 'filePeriod'])->name('reports.periods.file');
    Route::post('reports/periods/{period}/reopen', [WorkspaceController::class, 'reopenPeriod'])->name('reports.periods.reopen');
    Route::put('company', [WorkspaceController::class, 'updateCompany'])->name('company.update');
    Route::post('users', [WorkspaceController::class, 'inviteUser'])->name('users.store');
    Route::post('/ai-invoice-capture/extract', [InvoiceExtractionController::class, 'extract'])
        ->middleware('accountant.role')
        ->name('ai-invoice-capture.extract');
});