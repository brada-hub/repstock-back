<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;

use App\Http\Controllers\ProductController;
use App\Http\Controllers\SupplierController;

use App\Http\Controllers\PosController;
use App\Http\Controllers\TenantDashboardController;
use App\Http\Controllers\EmployeeController;

Route::get('/health', function () {
    return response()->json(['status' => 'ok', 'message' => 'API is running', 'time' => now()]);
});

// Auth Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Dashboard principal del Owner (SaaS de Tienda)
    Route::get('/dashboard', [TenantDashboardController::class, 'index']);

    Route::middleware(\App\Http\Middleware\CheckSubscription::class)->group(function () {
        // Central de Reportes (Periodos)
        Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index']);

        // Equipo (Empleados limitados por Plan)
        Route::apiResource('employees', EmployeeController::class)->only(['index', 'store', 'destroy']);

        // Módulos Core (Protegidos por TenantScope internamente)
        Route::apiResource('products', ProductController::class);
        Route::apiResource('suppliers', SupplierController::class);

        // Módulo Punto de Venta y Caja Diaria
        Route::get('/pos/check-register', [PosController::class, 'checkRegister']);
        Route::post('/pos/open-register', [PosController::class, 'openRegister']);
        Route::post('/pos/close-register', [PosController::class, 'closeRegister']);
        Route::post('/pos/checkout', [PosController::class, 'checkout']);
        Route::post('/pos/movement', [PosController::class, 'addMovement']);
        Route::get('/pos/history', [PosController::class, 'history']);
    });

    // Admin Routes
    Route::middleware(\App\Http\Middleware\EnsureSuperAdmin::class)->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/tenants', [AdminController::class, 'getTenants']);
        Route::put('/tenants/{id}/status', [AdminController::class, 'toggleTenantStatus']);
        Route::put('/tenants/{id}/extend-trial', [AdminController::class, 'extendTrial']);
    });
});
