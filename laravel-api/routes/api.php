<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Central API Routes
|--------------------------------------------------------------------------
|
| Here you can register central API routes for your application.
| These routes are for tenant management and other central operations.
| Tenant-specific routes are in routes/tenant.php
|
*/

// Ruta de prueba para la aplicación central
Route::get('/central', function () {
    return response()->json([
        'message' => 'Central API is working',
        'timestamp' => now(),
    ]);
});

// Aquí podremos agregar rutas para:
// - Crear tenants
// - Administración central
// - Métricas globales
// etc.
