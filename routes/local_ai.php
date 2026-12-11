<?php
use App\Http\Controllers\LocalInvoiceAiController;
use Illuminate\Support\Facades\Route;
// Included from web.php: retains the web session and CSRF middleware.
Route::middleware(['auth', 'active.user', 'company.user', 'accountant.role', 'throttle:30,1'])->prefix('workspace/local-ai')->group(function () {
    Route::get('/', [LocalInvoiceAiController::class, 'index']);
    Route::post('/extractions', [LocalInvoiceAiController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/extractions/{id}', [LocalInvoiceAiController::class, 'show'])->whereNumber('id');
    Route::put('/extractions/{id}/review', [LocalInvoiceAiController::class, 'review'])->whereNumber('id');
});
