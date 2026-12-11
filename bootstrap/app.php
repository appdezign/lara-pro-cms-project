<?php

use App\Http\Middleware\ClearV4AdminRedirect;
use App\Http\Middleware\RedirectToCanonicalHost;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use KitLoong\MigrationsGenerator\MigrateGenerateCommand;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend(ClearV4AdminRedirect::class);
        // prepended last, so it runs first: the old v4 admin page is answered on the canonical host
        $middleware->prepend(RedirectToCanonicalHost::class);
    })
    ->withCommands([
        // make sure we can use migrate:generate from controller
        MigrateGenerateCommand::class,
    ])
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
