<?php

use App\Services\CustomerAuthService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->replace(TrustProxies::class, \App\Http\Middleware\TrustIngressProxies::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->redirectUsersTo(fn (Request $request) => route(
            $request->routeIs('admin.*') ? 'admin.dashboard' : 'customer.dashboard'
        ));

        $middleware->alias([
            'app.installed' => \App\Http\Middleware\EnsureAppInstalled::class,
            'auth.admin' => \App\Http\Middleware\AdminAuth::class,
            'admin.permission' => \App\Http\Middleware\AdminPermission::class,
            'store.analytics' => \App\Http\Middleware\StoreAnalytics::class,
            'store.locale' => \App\Http\Middleware\StoreLocale::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'payment/*/success',
            'payment/*/fail',
            'payment/*/cancel',
            'payment/*/ipn',
            'payment/bkash/callback',
            'telegram/webhook',
            'sendcloud/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            if (in_array('admin', $exception->guards(), true)) {
                return redirect()->route('admin.login');
            }

            if (in_array('web', $exception->guards(), true)) {
                if ($request->isMethod('GET') && $request->routeIs('customer.*', 'verification.*')) {
                    $destination = substr($request->getRequestUri(), strlen($request->getBaseUrl()));
                    $request->session()->put(CustomerAuthService::INTENDED_URL, $destination);
                }

                return redirect()->route('login');
            }

            return null;
        });
    })->create();
