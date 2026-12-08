<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.role' => \App\Http\Middleware\RequireAdminRole::class,
            'accountant.role' => \App\Http\Middleware\RequireAccountantRole::class,
            'owner.role' => \App\Http\Middleware\RequireOwnerRole::class,
            'company.user' => \App\Http\Middleware\RequireCompanyUserRole::class,
            'active.user' => \App\Http\Middleware\RequireActiveUser::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
