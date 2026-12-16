<?php

use App\Http\Controllers\OperationTypeController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyFeatureController;
use App\Http\Controllers\PropertyTypeController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PropertyController as SitePropertyController;
use App\Models\Property;
use App\Models\PropertyType;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('nosotros', fn () => view('site.about', [
    'propertiesCount' => Property::query()->publiclyVisible()->count(),
    'propertyTypesCount' => PropertyType::query()->count(),
]))->name('about');
Route::get('propiedades', [SitePropertyController::class, 'index'])->name('site.properties.index');
Route::get('propiedades/{property:slug}', [SitePropertyController::class, 'show'])->name('site.properties.show');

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
