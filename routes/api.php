<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

Route::get('status', StatusController::class);

Route::post('tokens', [AuthController::class, 'store']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::delete('tokens/atual', [AuthController::class, 'destroy']);

    require __DIR__.'/animais.php';
    require __DIR__.'/adocao.php';
});
