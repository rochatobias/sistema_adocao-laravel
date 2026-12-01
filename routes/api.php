<?php

use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

Route::get('status', StatusController::class);

// A rota de emissão de tokens será registrada aqui.

Route::middleware('auth:sanctum')->group(function (): void {
    require __DIR__.'/animais.php';
    require __DIR__.'/adocao.php';
});
