<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php', 
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        
    })
    ->withExceptions(function (Exceptions $exceptions) {
        
        // Подключаем классы ошибок
        $exceptions->render(function (Throwable $e, Request $request) {

            // Мы отвечаем кастомным JSON, только если это API-запрос
            // 1. Ошибка "Недостаточно средств" -> 409 Conflict
            if ($e instanceof \App\Exceptions\InsufficientFundsException) {
                return response()->json([
                    'error' => $e->getMessage()
                ], 409);
            }

            // 2. ИСПРАВЛЕННЫЙ БЛОК 404
            // Ловим ОБА типа 404-ошибок (не найден ресурс И не найден URL)
            // и возвращаем тот JSON, который ожидает тест.
            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException ||
                $e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                 return response()->json([
                    'error' => 'Ресурс не найден.'
                 ], 404);
            }
        });
        
    })->create();
        
