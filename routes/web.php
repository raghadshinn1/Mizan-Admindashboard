<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\LocalInvoiceAiController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\CompanyApplicationController;

Route::get('/', [LandingController::class, 'index'])->name('home');
Route::post('/subscribe', [LandingController::class, 'subscribe'])->name('subscribe');

Route::middleware('guest')->group(function () {
    Route::get('/register-company', [CompanyApplicationController::class, 'create'])->name('company.register');
    Route::post('/register-company', [CompanyApplicationController::class, 'store'])->middleware('throttle:3,10')->name('company.register.store');

    Route::get('/terms', function () {
        return view('auth.legal', [
            'title' => 'Terms of Use',
            'summary' => 'These terms govern use of the Mizan platform and company application process.',
            'sections' => [
                'Platform use' => 'Users must provide accurate information and are responsible for all activity under their account.',
                'Company applications' => 'Submitting an application does not create a company, activate an account, or guarantee approval.',
                'Acceptable use' => 'Users must not misuse the platform, attempt unauthorized access, or submit unlawful content.',
            ],
        ]);
    })->name('terms');

    Route::get('/privacy', function () {
        return view('auth.legal', [
            'title' => 'Privacy Policy',
            'summary' => 'This policy describes how company application information is handled within Mizan.',
            'sections' => [
                'Information collected' => 'Company name, country, industry, contact details, application notes, and review decisions may be stored.',
                'Purpose' => 'Information is used to review and administer company access requests.',
                'Retention and access' => 'Application records are retained for platform administration and are restricted to authorized platform owners.',
            ],
        ]);
    })->name('privacy');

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

Route::middleware(['auth', 'active.user', 'admin.role'])->get('/admin/dashboard', [WorkspaceController::class, 'dashboard'])
    ->name('admin.dashboard');

Route::middleware(['auth', 'active.user', 'owner.role'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('dashboard', [OwnerController::class, 'dashboard'])->name('dashboard');
    Route::get('companies', [OwnerController::class, 'companies'])->name('companies');
    Route::get('company-admins', [OwnerController::class, 'companyAdmins'])->name('company-admins');
    Route::get('users', [OwnerController::class, 'platformUsers'])->name('users');
    Route::get('audit-log', [OwnerController::class, 'auditLog'])->name('audit-log');
    Route::get('login-activity', [OwnerController::class, 'loginActivity'])->name('login-activity');
    Route::get('subscriptions', [OwnerController::class, 'subscriptions'])->name('subscriptions');
    Route::get('platform-invoices', [OwnerController::class, 'platformInvoices'])->name('platform-invoices');
    Route::get('settings', [OwnerController::class, 'platformSettings'])->name('settings');
    Route::post('admins', [OwnerController::class, 'storeAdmin'])->name('admins.store');
    Route::patch('admins/{user}/status', [OwnerController::class, 'updateAdminStatus'])->name('admins.status');
    Route::get('company-applications', [CompanyApplicationController::class, 'index'])->name('company-applications.index');
    Route::patch('company-applications/{application}', [CompanyApplicationController::class, 'review'])->middleware('throttle:30,1')->name('company-applications.review');
});

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::get('/profile', [WorkspaceController::class, 'profile'])->name('profile');
    Route::put('/profile', [WorkspaceController::class, 'updateProfile'])->name('profile.update');
});

Route::get('/dashboard', function () {
    return redirect()->route('dashboard');
})->middleware('auth')->name('dashboard.redirect');

Route::middleware(['auth', 'active.user', 'company.user'])->prefix('app')->group(function () {
    Route::get('dashboard', [WorkspaceController::class, 'dashboard'])->name('dashboard');
    Route::get('sales', [WorkspaceController::class, 'sales'])->name('sales');
    Route::get('purchases', [WorkspaceController::class, 'purchases'])->name('purchases');
    Route::get('ai-invoice-capture', [LocalInvoiceAiController::class, 'index'])
        ->middleware('accountant.role')
        ->name('ai-capture');
    Route::get('payments', [WorkspaceController::class, 'payments'])->name('payments');
    Route::get('bank-reconciliation', [WorkspaceController::class, 'bankReconciliation'])->name('bank-reconciliation');
    Route::get('accounting', [WorkspaceController::class, 'accounting'])->name('accounting');
    Route::get('reports', [WorkspaceController::class, 'reports'])->name('reports');
    Route::get('contacts', [WorkspaceController::class, 'contacts'])->name('contacts');
    Route::get('settings', [WorkspaceController::class, 'settings'])->name('settings');

    Route::post('contacts', [WorkspaceController::class, 'storeContact'])->name('contacts.store');
    Route::put('contacts/{contact}', [WorkspaceController::class, 'updateContact'])->name('contacts.update');
    Route::patch('contacts/{contact}/status', [WorkspaceController::class, 'updateContactStatus'])->name('contacts.status');
    Route::post('invoices', [WorkspaceController::class, 'storeInvoice'])->name('invoices.store');
    Route::get('invoices/{invoice}', [WorkspaceController::class, 'showInvoice'])->name('invoices.show');
    Route::get('invoices/{invoice}/edit', [WorkspaceController::class, 'editInvoice'])->name('invoices.edit');
    Route::put('invoices/{invoice}', [WorkspaceController::class, 'updateDraftInvoice'])->name('invoices.update');
    Route::delete('invoices/{invoice}', [WorkspaceController::class, 'destroyDraftInvoice'])->name('invoices.destroy');
    Route::post('invoices/{invoice}/approve', [WorkspaceController::class, 'approveInvoice'])->name('invoices.approve');
    Route::post('invoices/{invoice}/notes', [WorkspaceController::class, 'storeInvoiceNote'])->name('invoices.notes.store');
    Route::get('invoices/{invoice}/attachment', [WorkspaceController::class, 'downloadInvoiceAttachment'])->name('invoices.attachment');
    Route::post('invoices/{invoice}/void', [WorkspaceController::class, 'voidInvoice'])->middleware('admin.role')->name('invoices.void');
    Route::post('payments', [WorkspaceController::class, 'storePayment'])->name('payments.store');
    Route::get('payments/{payment}/receipt', [WorkspaceController::class, 'downloadPaymentReceipt'])->name('payments.receipt');
    Route::post('bank-reconciliation', [WorkspaceController::class, 'storeBankReconciliation'])->name('bank-reconciliation.store');
    Route::post('journal-entries', [WorkspaceController::class, 'storeJournalEntry'])->name('journal.store');
    Route::get('reports/export', [WorkspaceController::class, 'exportReport'])->name('reports.export');
    Route::post('reports/periods/{period}/file', [WorkspaceController::class, 'filePeriod'])->name('reports.periods.file');
    Route::post('reports/periods/{period}/reopen', [WorkspaceController::class, 'reopenPeriod'])->name('reports.periods.reopen');
    Route::put('company', [WorkspaceController::class, 'updateCompany'])->name('company.update');
    Route::post('users', [WorkspaceController::class, 'inviteUser'])->name('users.store');
    Route::put('invoice-reminders/{reminder}', [\App\Http\Controllers\InvoiceReminderController::class, 'update'])
        ->middleware('accountant.role')->name('invoice-reminders.update');
    Route::post('invoice-reminders/{reminder}/send', [\App\Http\Controllers\InvoiceReminderController::class, 'send'])
        ->middleware('accountant.role')->name('invoice-reminders.send');
});

require __DIR__.'/local_ai.php';