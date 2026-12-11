<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApiAuthController;

Route::post('/login', [ApiAuthController::class, 'login'])->name('api.login');

Route::middleware(['api.auth', 'active.user', 'accountant.role'])->group(function () {

});
