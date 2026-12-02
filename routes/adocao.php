<?php

use App\Http\Controllers\Adocao\AdotanteController;
use App\Http\Controllers\Adocao\LocalidadeController;
use App\Http\Controllers\Adocao\SolicitacaoController;
use Illuminate\Support\Facades\Route;

Route::controller(AdotanteController::class)->prefix('adotantes')->group(function (): void {
    Route::get('/', 'index');
    Route::post('/', 'store');
    Route::get('{adotante}', 'show');
    Route::put('{adotante}', 'update');
    Route::delete('{adotante}', 'destroy');
});

Route::controller(SolicitacaoController::class)->prefix('solicitacoes')->group(function (): void {
    Route::get('/', 'index');
    Route::post('/', 'store');
    Route::get('{solicitacao}', 'show');
    Route::put('{solicitacao}', 'update');
    Route::delete('{solicitacao}', 'destroy');
});

Route::get('localidades/cep/{cep}', LocalidadeController::class);
