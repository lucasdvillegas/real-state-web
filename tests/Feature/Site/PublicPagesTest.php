<?php

use App\Models\OperationType;
use App\Models\Property;
use App\Models\PropertyFeature;
use App\Models\PropertyType;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\PropertyStatusSeeder;

beforeEach(function () {
    $this->seed([CurrencySeeder::class, PropertyStatusSeeder::class]);

    OperationType::create(['name' => 'Venta', 'code' => 'venta']);
    OperationType::create(['name' => 'Alquiler', 'code' => 'alquiler']);
    PropertyType::create(['name' => 'Casa', 'code' => 'casa']);
    PropertyType::create(['name' => 'Departamento', 'code' => 'departamento']);
    PropertyFeature::create(['name' => 'Ambientes', 'code' => 'ambientes', 'icon_code' => 'bed-double']);
    PropertyFeature::create(['name' => 'Piscina', 'code' => 'piscina', 'icon_code' => 'waves']);
});

function siteTestProperty(array $overrides = [], array $featureValues = []): Property
{
    $property = Property::create(array_merge([
        'title' => 'Casa en venta',
        'slug' => 'casa-en-venta',
        'description' => 'Amplia casa con jardín y cochera.',
        'address' => 'Av. Siempre Viva 742',
        'price' => 150000,
        'property_type_code' => 'casa',
        'operation_type_code' => 'venta',
        'currency_code' => 'USD',
        'status_code' => 'disponible',
    ], $overrides));

    foreach ($featureValues as $code => $value) {
        $property->propertyFeatures()->attach($code, ['value' => $value]);
    }

    return $property;
}

test('home page renders only publicly visible properties', function () {
    siteTestProperty(['title' => 'Casa visible', 'slug' => 'casa-visible']);
    siteTestProperty([
        'title' => 'Casa vendida',
        'slug' => 'casa-vendida',
        'status_code' => 'vendido',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Inmobiliaria Horizonte')
        ->assertSee('Casa visible')
        ->assertDontSee('Casa vendida');
});

test('about page renders', function () {
    siteTestProperty();

    $this->get(route('about'))
        ->assertOk()
        ->assertSee('Nosotros');
});

test('properties index renders and filters by operation and property type', function () {
    siteTestProperty(['title' => 'Casa en venta', 'slug' => 'casa-en-venta']);
    siteTestProperty([
        'title' => 'Depto en alquiler',
        'slug' => 'depto-en-alquiler',
        'property_type_code' => 'departamento',
        'operation_type_code' => 'alquiler',
    ]);

    $this->get(route('site.properties.index'))
        ->assertOk()
        ->assertSee('Casa en venta')
        ->assertSee('Depto en alquiler');

    $this->get(route('site.properties.index', ['operacion' => 'venta']))
        ->assertOk()
        ->assertSee('Casa en venta')
        ->assertDontSee('Depto en alquiler');

    $this->get(route('site.properties.index', ['tipo' => 'departamento']))
        ->assertOk()
        ->assertSee('Depto en alquiler')
        ->assertDontSee('Casa en venta');

    $this->get(route('site.properties.index', ['operacion' => 'inexistente']))
        ->assertOk()
        ->assertSee('Casa en venta')
        ->assertSee('Depto en alquiler');
});

test('properties index hides sold and rented properties', function () {
    siteTestProperty(['title' => 'Casa disponible', 'slug' => 'casa-disponible']);
    siteTestProperty([
        'title' => 'Casa vendida',
        'slug' => 'casa-vendida',
        'status_code' => 'vendido',
    ]);
    siteTestProperty([
        'title' => 'Depto alquilado',
        'slug' => 'depto-alquilado',
        'property_type_code' => 'departamento',
        'status_code' => 'alquilado',
    ]);

    $this->get(route('site.properties.index'))
        ->assertOk()
        ->assertSee('Casa disponible')
        ->assertDontSee('Casa vendida')
        ->assertDontSee('Depto alquilado');
});

test('properties index partial request returns only the results component', function () {
    siteTestProperty(['title' => 'Casa en venta', 'slug' => 'casa-en-venta']);

    $this->get(route('site.properties.index'), ['X-Partial' => 'listing'])
        ->assertOk()
        ->assertSee('Casa en venta')
        ->assertDontSee('<!DOCTYPE html>', false);
});

test('property detail page renders property information, features and operation', function () {
    siteTestProperty(
        ['title' => 'Casa en venta', 'slug' => 'casa-en-venta', 'status_code' => 'reservado'],
        ['ambientes' => '3', 'piscina' => 'Sí'],
    );

    $this->get(route('site.properties.show', 'casa-en-venta'))
        ->assertOk()
        ->assertSee('Casa en venta')
        ->assertSee('Amplia casa con jardín y cochera.')
        ->assertSee('USD 150.000')
        ->assertSee('Av. Siempre Viva 742')
        ->assertSee('Características')
        ->assertSee('Ambientes')
        ->assertSee('Piscina')
        ->assertSee('Operación')
        ->assertDontSee('Reservado');
});

test('hidden or unknown property slugs return 404', function () {
    siteTestProperty([
        'title' => 'Casa vendida',
        'slug' => 'casa-vendida',
        'status_code' => 'vendido',
    ]);
    siteTestProperty([
        'title' => 'Depto alquilado',
        'slug' => 'depto-alquilado',
        'property_type_code' => 'departamento',
        'status_code' => 'alquilado',
    ]);

    $this->get(route('site.properties.show', 'casa-vendida'))->assertNotFound();
    $this->get(route('site.properties.show', 'depto-alquilado'))->assertNotFound();
    $this->get('/propiedades/no-existe')->assertNotFound();
});
