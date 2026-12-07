<?php

use App\Http\Controllers\NameController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn (Request $request) => view('dashboard', [
        'passkeys' => $request->user()->passkeys()->latest()->get(),
    ]))->name('dashboard');
    Route::apiResource('names', NameController::class)->except('show');
});
