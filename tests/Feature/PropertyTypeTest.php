<?php

use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login from property types', function () {
    $propertyType = PropertyType::create(['name' => 'Casa', 'code' => 'casa']);

    $this->get(route('propertyTypes.index'))->assertRedirect(route('login'));
    $this->post(route('propertyTypes.store'), ['name' => 'Terreno'])->assertRedirect(route('login'));
    $this->patch(route('propertyTypes.update', $propertyType), ['name' => 'Terreno'])->assertRedirect(route('login'));
    $this->delete(route('propertyTypes.destroy', $propertyType))->assertRedirect(route('login'));

    expect($propertyType->fresh()->name)->toBe('Casa');
});

test('property types index lists the catalog ordered by name', function () {
    $user = User::factory()->create();
    PropertyType::create(['name' => 'Terreno', 'code' => 'terreno']);
    PropertyType::create(['name' => 'Casa', 'code' => 'casa']);

    $this->actingAs($user)
        ->get(route('propertyTypes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('PropertyType/Index')
            ->has('propertyTypes.data', 2)
            ->where('propertyTypes.data.0.name', 'Casa')
            ->where('propertyTypes.data.0.code', 'casa')
            ->where('propertyTypes.data.1.name', 'Terreno')
            ->where('propertyTypes.data.1.code', 'terreno')
            ->where('propertyTypes.per_page', 10)
            ->where('filters.search', '')
            ->where('filters.per_page', 10));
});

test('property types index can be filtered by name', function () {
    $user = User::factory()->create();
    PropertyType::create(['name' => 'Casa', 'code' => 'casa']);
    PropertyType::create(['name' => 'Departamento', 'code' => 'departamento']);
    PropertyType::create(['name' => 'Casa de campo', 'code' => 'casa-de-campo']);

    $this->actingAs($user)
        ->get(route('propertyTypes.index', ['search' => 'casa']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('PropertyType/Index')
            ->has('propertyTypes.data', 2)
            ->where('propertyTypes.data.0.name', 'Casa')
            ->where('propertyTypes.data.1.name', 'Casa de campo')
            ->where('filters.search', 'casa'));
});

test('property types index paginates with 10, 15 or 20 rows per page', function () {
    $user = User::factory()->create();

    foreach (range(1, 18) as $index) {
        PropertyType::create([
            'name' => sprintf('Tipo %02d', $index),
            'code' => sprintf('tipo-%02d', $index),
        ]);
    }

    $this->actingAs($user)
        ->get(route('propertyTypes.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('propertyTypes.data', 10)
            ->where('propertyTypes.total', 18)
            ->where('propertyTypes.last_page', 2)
            ->where('propertyTypes.per_page', 10));

    $this->actingAs($user)
        ->get(route('propertyTypes.index', ['per_page' => 15]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('propertyTypes.data', 15)
            ->where('propertyTypes.per_page', 15)
            ->where('filters.per_page', 15));

    $this->actingAs($user)
        ->get(route('propertyTypes.index', ['per_page' => 20]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('propertyTypes.data', 18)
            ->where('propertyTypes.per_page', 20)
            ->where('filters.per_page', 20));

    $this->actingAs($user)
        ->get(route('propertyTypes.index', ['per_page' => 100]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('propertyTypes.data', 10)
            ->where('propertyTypes.per_page', 10)
            ->where('filters.per_page', 10));
});

test('property types index returns the requested page', function () {
    $user = User::factory()->create();

    foreach (range(1, 12) as $index) {
        PropertyType::create([
            'name' => sprintf('Tipo %02d', $index),
            'code' => sprintf('tipo-%02d', $index),
        ]);
    }

    $this->actingAs($user)
        ->get(route('propertyTypes.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('propertyTypes.data', 2)
            ->where('propertyTypes.current_page', 2)
            ->where('propertyTypes.data.0.name', 'Tipo 11')
            ->where('propertyTypes.data.1.name', 'Tipo 12'));
});

test('property type create and edit pages are not exposed because forms use modals', function () {
    expect(Route::has('propertyTypes.create'))->toBeFalse();
    expect(Route::has('propertyTypes.edit'))->toBeFalse();
});

test('a property type can be created with its code generated from the name', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('propertyTypes.store'), [
        'name' => 'Casa con jardín',
    ]);

    $response->assertRedirect(route('propertyTypes.index'));
    $this->assertDatabaseHas('property_types', [
        'name' => 'Casa con jardín',
        'code' => 'casa-con-jardin',
    ]);
});

test('property type name is required', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->from(route('propertyTypes.index'))
        ->post(route('propertyTypes.store'), ['name' => '']);

    $response
        ->assertSessionHasErrors(['name' => 'El nombre es obligatorio.'])
        ->assertRedirect(route('propertyTypes.index'));

    expect(PropertyType::count())->toBe(0);
});

test('property type name must be unique', function () {
    $user = User::factory()->create();
    PropertyType::create(['name' => 'Casa', 'code' => 'casa']);

    $response = $this->actingAs($user)
        ->from(route('propertyTypes.index'))
        ->post(route('propertyTypes.store'), ['name' => 'Casa']);

    $response->assertSessionHasErrors(['name' => 'Ya existe un tipo de inmueble con ese nombre.']);
    expect(PropertyType::count())->toBe(1);
});

test('property type name cannot generate a code that is already in use', function () {
    $user = User::factory()->create();
    PropertyType::create(['name' => 'Casa', 'code' => 'casa']);

    $response = $this->actingAs($user)
        ->from(route('propertyTypes.index'))
        ->post(route('propertyTypes.store'), ['name' => 'Casa!']);

    $response->assertSessionHasErrors(['name' => 'El nombre ingresado genera un código que ya está en uso.']);
    expect(PropertyType::count())->toBe(1);
});

test('a property type can be updated without changing its code', function () {
    $user = User::factory()->create();
    $propertyType = PropertyType::create(['name' => 'Casa', 'code' => 'casa']);

    $response = $this->actingAs($user)->patch(route('propertyTypes.update', $propertyType), [
        'name' => 'Casa de campo',
    ]);

    $response->assertRedirect(route('propertyTypes.index'));
    $this->assertDatabaseHas('property_types', [
        'id' => $propertyType->id,
        'name' => 'Casa de campo',
        'code' => 'casa',
    ]);
});

test('property type name must be unique when updating', function () {
    $user = User::factory()->create();
    PropertyType::create(['name' => 'Casa', 'code' => 'casa']);
    $propertyType = PropertyType::create(['name' => 'Departamento', 'code' => 'departamento']);

    $response = $this->actingAs($user)
        ->from(route('propertyTypes.index'))
        ->patch(route('propertyTypes.update', $propertyType), [
            'name' => 'Casa',
        ]);

    $response->assertSessionHasErrors(['name' => 'Ya existe un tipo de inmueble con ese nombre.']);
    expect($propertyType->fresh()->name)->toBe('Departamento');
});

test('a property type can be deleted', function () {
    $user = User::factory()->create();
    $propertyType = PropertyType::create(['name' => 'Casa', 'code' => 'casa']);

    $response = $this->actingAs($user)->delete(route('propertyTypes.destroy', $propertyType));

    $response->assertRedirect(route('propertyTypes.index'));
    $this->assertDatabaseMissing('property_types', ['id' => $propertyType->id]);
});
