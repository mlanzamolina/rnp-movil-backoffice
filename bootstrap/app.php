<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Exceptions\ApiException;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Services\Soap\SoapRequestException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'ApiKey'                => \App\Http\Middleware\ValidateApiKey::class,
            'auth'                => \Illuminate\Auth\Middleware\Authenticate::class,
            'auth.basic'          => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
            'bindings'            => \Illuminate\Routing\Middleware\SubstituteBindings::class,
            'cache.headers'       => \Illuminate\Http\Middleware\SetCacheHeaders::class,
            'can'                 => \Illuminate\Auth\Middleware\Authorize::class,
            'guest'               => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'signed'              => \Illuminate\Routing\Middleware\ValidateSignature::class,
            'throttle'            => \Illuminate\Routing\Middleware\ThrottleRequests::class,
            'verified'            => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
            'role'                => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'          => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission'  => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            '2fa'                 => \App\Http\Middleware\LoginSecurityMiddleware::class,
            // new '2fa' => \PragmaRX\Google2FALaravel\Middleware::class,
            'xss'                 => \App\Http\Middleware\XSS::class,
            'cors'                => \App\Http\Middleware\Cors::class,
            'Setting'             => \App\Http\Middleware\Setting::class,
            'verified_phone'      => \App\Http\Middleware\EnsurePhoneIsVerified::class,
            'Upload'              => \App\Http\Middleware\Upload::class,
            'password_protection' => \App\Http\Middleware\PasswordProtection::class,
            'formIntegration'     => \App\Http\Middleware\FormIntegration::class,
            // RNP MÓVIL (plan de remediación 2026-09)
            'sesion'              => \App\Http\Middleware\VerificarSesion::class,
            'token.consulta'      => \App\Http\Middleware\TokenConsulta::class,
        ]);
        // Detrás del balanceador solo se toma la IP del cliente (X-Forwarded-For), y solo si la
        // petición viene de un proxy de config/trustedproxy.php. Host, puerto y esquema no cambian.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR);
        // ApiKey corre antes del throttle: así los 429 también quedan en apilogs.
        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\ThrottleRequests::class,
            \App\Http\Middleware\ValidateApiKey::class,
        );
        $middleware->validateCsrfTokens(except: [
            '/fillcallback*',
            '/paytm-callback*',
            'forms/fill/*',
            '/payumoney/fill/prepare*',
            'payumoney-fill-payment/*',
            'feedback*',
            'timer/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // 429 con contrato RNP MÓVIL y Retry-After.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiHelpers::codigo(429, 'LIMITE_EXCEDIDO', 'Demasiadas peticiones. Intente más tarde.', $e->getHeaders());
            }
        });

        // Fallo SOAP: una línea de log sin traza (los argumentos podrían llevar fotos o huellas en Base64).
        $exceptions->report(function (SoapRequestException $e) {
            Log::error('SOAP ' . $e->accion . ': ' . $e->getMessage());
        })->stop();
        $exceptions->dontReport(ApiException::class);

        // Contrato de error de la API: v2 responde {codigo, mensaje}; v1 conserva sus formas históricas.
        $exceptions->render(function (SoapRequestException $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return $request->is('api/v2/*')
                ? ApiHelpers::codigo(502, 'SERVICIO_NO_DISPONIBLE', $e->mensajeCliente())
                : response()->json(['error' => $e->mensajeCliente()], 500);
        });
        $exceptions->render(function (ApiException $e, Request $request) {
            return $request->is('api/v2/*')
                ? ApiHelpers::codigo($e->http, $e->codigo, $e->getMessage())
                : ApiHelpers::validation(['error' => [$e->getMessage()]]);
        });
        $exceptions->render(function (ValidationException $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return $request->is('api/v2/*')
                ? ApiHelpers::codigo(400, 'SOLICITUD_INVALIDA', $e->validator->errors()->first())
                : ApiHelpers::validation(['error' => $e->validator->errors()->all()]);
        });
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (!$request->is('api/v2/*')) {
                return null;
            }

            return ApiHelpers::codigo(404, 'NO_ENCONTRADO', $e->getMessage() ?: 'Recurso no encontrado.');
        });
    })->create();
