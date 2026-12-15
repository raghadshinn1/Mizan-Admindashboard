<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('reminders:prepare-overdue')->dailyAt('08:00');
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.role' => \App\Http\Middleware\RequireAdminRole::class,
            'accountant.role' => \App\Http\Middleware\RequireAccountantRole::class,
            'owner.role' => \App\Http\Middleware\RequireOwnerRole::class,
            'company.user' => \App\Http\Middleware\RequireCompanyUserRole::class,
            'active.user' => \App\Http\Middleware\RequireActiveUser::class,
            'api.auth' => \App\Http\Middleware\AuthenticateApiRequest::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
