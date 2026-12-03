<?php

use App\Http\Controllers\Animais\AnimalController;
use Illuminate\Support\Facades\Route;

Route::apiResource('animais', AnimalController::class)
    ->parameters(['animais' => 'animal']);
