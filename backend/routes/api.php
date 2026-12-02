<?php

use App\Http\Controllers\Api\MonitorController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Rota pública de Health Check / Ping
Route::get('/ping', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'pong',
        'service' => 'PriceWatch API',
        'timestamp' => now()->toIso8601String(),
    ]);
});

// Rotas Públicas de Autenticação
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Rotas Protegidas (exigem Header Authorization: Bearer <token>)
Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    // CRUD de Monitoramento de Produtos
    Route::get('/monitors', [MonitorController::class, 'index']);
    Route::post('/monitors', [MonitorController::class, 'store'])->middleware('plan.limit');
    Route::patch('/monitors/{monitor}', [MonitorController::class, 'update']);
    Route::delete('/monitors/{monitor}', [MonitorController::class, 'destroy']);
});



