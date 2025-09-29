<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\AuthController; 
use App\Http\Controllers\Api\TareaController; 
use Stancl\Tenancy\Middleware\InitializeTenancyBySubdomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/

// Grupo web básico (podrías agregar vistas por tenant si hiciera falta)
Route::middleware([
    'web',                             // Sesiones, cookies, CSRF, etc.
    InitializeTenancyBySubdomain::class, // Resuelve el tenant según el subdominio recibido
    PreventAccessFromCentralDomains::class, // Evita que se acceda a estas rutas usando el dominio central
])->group(function () {
    Route::get('/', function () {
        // Ejemplo simple para verificar qué tenant se está resolviendo
        return 'Multi-tenant OK. Tenant actual: ' . tenant('id');
    });
});

// ==============================
// RUTAS API (aisladas por tenant)
// Prefijo /api. Cada request pasa primero por InitializeTenancyBySubdomain
// para apuntar a la base de datos correcta antes de tocar controladores.
// ==============================
Route::prefix('api')->middleware([
    InitializeTenancyBySubdomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    
    // -----------------------
    // Usuario autenticado
    // -----------------------
    Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
        return $request->user();
    });

    // -----------------------
    // Autenticación (login público / logout protegido)
    // -----------------------
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

    // -----------------------
    // CRUD Usuarios (token requerido)
    // -----------------------
    Route::prefix('usuarios')->middleware('auth:sanctum')->group(function () {
        Route::get('/listUsers', [UsuarioController::class, 'index']);
        Route::post('/addUser', [UsuarioController::class, 'store']);
        Route::get('/getUser/{id}', [UsuarioController::class, 'show']);
        Route::put('/updateUser/{id}', [UsuarioController::class, 'update']);
        Route::delete('/deleteUser/{id}', [UsuarioController::class, 'destroy']);
    });

    // -----------------------
    // Tareas (token requerido)
    // Exportación CSV de pendientes
    // -----------------------
    Route::prefix('tareas')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [TareaController::class, 'index']);
        Route::post('/', [TareaController::class, 'store']);
        Route::get('/export/pendientes', [TareaController::class, 'exportPendientes']);
    });
});
