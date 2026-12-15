<?php

use App\Http\Controllers\OperationTypeController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::resource('operationTypes', OperationTypeController::class)
        ->parameters(['operationTypes' => 'operationType'])
        ->only(['index', 'store', 'update', 'destroy']);
});

require __DIR__.'/settings.php';
