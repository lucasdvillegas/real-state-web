<?php

use App\Http\Controllers\OperationTypeController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyFeatureController;
use App\Http\Controllers\PropertyTypeController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::resource('operationTypes', OperationTypeController::class)
        ->parameters(['operationTypes' => 'operationType'])
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('propertyTypes', PropertyTypeController::class)
        ->parameters(['propertyTypes' => 'propertyType'])
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('propertyFeatures', PropertyFeatureController::class)
        ->parameters(['propertyFeatures' => 'propertyFeature'])
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('properties', PropertyController::class)
        ->parameters(['properties' => 'property'])
        ->except(['show']);
});

require __DIR__.'/settings.php';
