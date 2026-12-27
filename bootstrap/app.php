<?php

declare(strict_types=1);

use App\Exceptions\BusinessException;
use App\Http\Middleware\Admin;
use App\Http\Middleware\Bank;
use App\Http\Middleware\Patient;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'admin' => Admin::class,
            'bank' => Bank::class,
            'patient' => Patient::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Handle all BusinessException subclasses with a consistent JSON format
        $exceptions->render(function (BusinessException $exception, Request $request): ?JsonResponse {
            if (! ($request->expectsJson() || $request->ajax())) {
                return null;
            }

            Log::error($exception->getErrorKey(), [
                'exception' => $exception,
                'url' => $request->fullUrl(),
            ]);

            return new JsonResponse(
                [
                    'code' => $exception->getStatusCode(),
                    'message' => __($exception->getErrorKey()),
                    'errors' => [__($exception->getErrorKey())],
                    'data' => null,
                    'messages' => [],
                ],
                $exception->getStatusCode()
            );
        });

        // Handle AuthenticationException (JSON only for AJAX/JSON requests)
        $exceptions->render(function (AuthenticationException $exception, Request $request): ?JsonResponse {
            if (! ($request->expectsJson() || $request->ajax())) {
                return null;
            }

            return new JsonResponse(
                [
                    'code' => 401,
                    'message' => __('messages.auth.unauthenticated'),
                    'errors' => [__('messages.auth.unauthenticated')],
                    'data' => null,
                    'messages' => [],
                ],
                401
            );
        });

        // Handle ValidationException (JSON only for AJAX/JSON requests)
        $exceptions->render(function (ValidationException $exception, Request $request): ?JsonResponse {
            if (! ($request->expectsJson() || $request->ajax())) {
                return null;
            }

            $formattedErrors = [];
            foreach ($exception->errors() as $fieldErrors) {
                foreach ($fieldErrors as $message) {
                    $formattedErrors[] = $message;
                }
            }

            return new JsonResponse(
                [
                    'code' => 422,
                    'message' => $formattedErrors[0] ?? __('messages.general.server_error'),
                    'errors' => $formattedErrors,
                    'data' => null,
                    'messages' => [],
                ],
                422
            );
        });

        // Handle HTTP exceptions (e.g. 403 Forbidden, 404 Not Found) for AJAX/JSON requests
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request): ?JsonResponse {
            if (! ($request->expectsJson() || $request->ajax())) {
                return null;
            }

            $message = $exception->getMessage() ?: (
                $exception->getStatusCode() === 403
                    ? __('messages.general.forbidden')
                    : __('messages.general.server_error')
            );

            return new JsonResponse(
                [
                    'code' => $exception->getStatusCode(),
                    'message' => $message,
                    'errors' => [$message],
                    'data' => null,
                    'messages' => [],
                ],
                $exception->getStatusCode()
            );
        });

        // Catch-all for unhandled exceptions — JSON only for AJAX/JSON requests
        $exceptions->render(function (Throwable $exception, Request $request): ?JsonResponse {
            if (! ($request->expectsJson() || $request->ajax())) {
                return null;
            }

            Log::error('Unhandled exception', [
                'exception' => $exception,
                'url' => $request->fullUrl(),
            ]);

            $isDebug = in_array(config('app.env'), ['local', 'testing'], true) || (bool) config('app.debug');
            $errorMessage = $isDebug ? $exception->getMessage() : __('messages.general.server_error');

            return new JsonResponse(
                [
                    'code' => 500,
                    'message' => $errorMessage,
                    'errors' => [$errorMessage],
                    'data' => null,
                    'messages' => [],
                ],
                500
            );
        });
    })->create();
