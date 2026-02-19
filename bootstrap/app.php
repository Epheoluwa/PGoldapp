<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Prevent redirect for API routes - exception handler will return JSON
        Authenticate::redirectUsing(function (Request $request) {
            // For API routes, return null to prevent redirect attempt
            // This allows the AuthenticationException to be caught by exception handler
            if ($request->is('api/*')) {
                return null;
            }
            // For web routes, you can customize redirect if needed
            return null;
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Handle AuthenticationException (401 - Token not provided)
        // This MUST be first to catch before redirect attempts
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            // Always return JSON for API routes, regardless of Accept header
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Unauthenticated. Token not provided.',
                ], 401);
            }
            // For non-API routes, check if JSON is expected
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthenticated. Token not provided.',
                ], 401);
            }
        });
        
        // Handle ValidationException (422 with errors array)
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'The given data was invalid.',
                    'errors' => $e->errors(),
                ], 422);
            }
        });
        
        // Handle HttpException (specific HTTP status codes)
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
            }
        });
        
        // Ensure all other API errors return JSON, not HTML
        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                // Skip if already handled by specific handlers above
                if ($e instanceof HttpException || $e instanceof ValidationException || $e instanceof AuthenticationException) {
                    return null;
                }
                
                $statusCode = 500;
                $message = $e->getMessage() ?: 'An error occurred';
                
                // Don't expose internal errors in production
                if (app()->environment('production') && $statusCode === 500) {
                    $message = 'Internal server error';
                }
                
                return response()->json([
                    'message' => $message,
                    'error' => app()->hasDebugModeEnabled() ? [
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ] : null,
                ], $statusCode);
            }
        });
    })->create();
