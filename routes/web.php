<?php

use App\Http\Controllers\NameController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::apiResource('names', NameController::class)->except('show');
});
