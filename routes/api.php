<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UispController;

Route::prefix('uisp')->group(function () {
    Route::post('/clients/register', [UispController::class, 'registerClient']);
});

