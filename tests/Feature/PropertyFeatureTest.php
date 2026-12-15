<?php

use App\Models\PropertyFeature;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login from property features', function () {
    $propertyFeature = PropertyFeature::create(['name' => 'Piscina', 'code' => 'piscina', 'icon_code' => 'waves']);

    $this->get(route('propertyFeatures.index'))->assertRedirect(route('login'));
    $this->post(route('propertyFeatures.store'), ['name' => 'Ascensor'])->assertRedirect(route('login'));
    $this->patch(route('propertyFeatures.update', $propertyFeature), ['name' => 'Ascensor'])->assertRedirect(route('login'));
    $this->delete(route('propertyFeatures.destroy', $propertyFeature))->assertRedirect(route('login'));

    expect($propertyFeature->fresh()->name)->toBe('Piscina');
});

test('property features index lists the catalog ordered by name with icons', function () {
    $user = User::factory()->create();
    PropertyFeature::create(['name' => 'Piscina', 'code' => 'piscina', 'icon_code' => 'waves']);
    PropertyFeature::create(['name' => 'Baños', 'code' => 'banos', 'icon_code' => 'bath']);

    $this->actingAs($user)
        ->get(route('propertyFeatures.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('PropertyFeature/Index')
            ->has('propertyFeatures.data', 2)
            ->where('propertyFeatures.data.0.name', 'Baños')
            ->where('propertyFeatures.data.0.code', 'banos')
            ->where('propertyFeatures.data.0.icon_code', 'bath')
            ->where('propertyFeatures.data.1.name', 'Piscina')
            ->where('propertyFeatures.data.1.code', 'piscina')
            ->where('propertyFeatures.data.1.icon_code', 'waves')
            ->has('icons', count(config('feature-icons')))
            ->where('icons.0.name', 'bed-double')
            ->where('icons.0.label', 'Habitaciones')
            ->where('propertyFeatures.per_page', 10)
            ->where('filters.search', '')
            ->where('filters.per_page', 10));
});

test('property features index can be filtered by name', function () {
    $user = User::factory()->create();
    PropertyFeature::create(['name' => 'Piscina', 'code' => 'piscina', 'icon_code' => 'waves']);
    PropertyFeature::create(['name' => 'Ascensor', 'code' => 'ascensor', 'icon_code' => 'arrow-up-down']);
    PropertyFeature::create(['name' => 'Piscina climatizada', 'code' => 'piscina-climatizada', 'icon_code' => 'waves']);

    $this->actingAs($user)
        ->get(route('propertyFeatures.index', ['search' => 'piscina']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('PropertyFeature/Index')
            ->has('propertyFeatures.data', 2)
            ->where('propertyFeatures.data.0.name', 'Piscina')
            ->where('propertyFeatures.data.1.name', 'Piscina climatizada')
            ->where('filters.search', 'piscina'));
});

test('property features index paginates with 10, 15 or 20 rows per page', function () {
    $user = User::factory()->create();

    foreach (range(1, 18) as $index) {
        PropertyFeature::create([
            'name' => sprintf('Característica %02d', $index),
            'code' => sprintf('caracteristica-%02d', $index),
        ]);
    }

    $this->actingAs($user)
        ->get(route('propertyFeatures.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('propertyFeatures.data', 10)
            ->where('propertyFeatures.total', 18)
            ->where('propertyFeatures.last_page', 2)
            ->where('propertyFeatures.per_page', 10));

    $this->actingAs($user)
        ->get(route('propertyFeatures.index', ['per_page' => 15]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('propertyFeatures.data', 15)
            ->where('propertyFeatures.per_page', 15)
            ->where('filters.per_page', 15));

    $this->actingAs($user)
        ->get(route('propertyFeatures.index', ['per_page' => 20]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('propertyFeatures.data', 18)
            ->where('propertyFeatures.per_page', 20)
            ->where('filters.per_page', 20));

    $this->actingAs($user)
        ->get(route('propertyFeatures.index', ['per_page' => 100]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('propertyFeatures.data', 10)
            ->where('propertyFeatures.per_page', 10)
            ->where('filters.per_page', 10));
});

test('property features index returns the requested page', function () {
    $user = User::factory()->create();

    foreach (range(1, 12) as $index) {
        PropertyFeature::create([
            'name' => sprintf('Característica %02d', $index),
            'code' => sprintf('caracteristica-%02d', $index),
        ]);
    }

    $this->actingAs($user)
        ->get(route('propertyFeatures.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('propertyFeatures.data', 2)
            ->where('propertyFeatures.current_page', 2)
            ->where('propertyFeatures.data.0.name', 'Característica 11')
            ->where('propertyFeatures.data.1.name', 'Característica 12'));
});

test('property feature create and edit pages are not exposed because forms use modals', function () {
    expect(Route::has('propertyFeatures.create'))->toBeFalse();
    expect(Route::has('propertyFeatures.edit'))->toBeFalse();
});

test('a property feature can be created with its code generated from the name and its icon', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('propertyFeatures.store'), [
        'name' => 'Superficie cubierta',
        'icon_code' => 'ruler',
    ]);

    $response->assertRedirect(route('propertyFeatures.index'));
    $this->assertDatabaseHas('property_features', [
        'name' => 'Superficie cubierta',
        'code' => 'superficie-cubierta',
        'icon_code' => 'ruler',
    ]);
});

test('a property feature can be created without an icon', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('propertyFeatures.store'), [
        'name' => 'Apto crédito',
    ]);

    $response->assertRedirect(route('propertyFeatures.index'));
    $this->assertDatabaseHas('property_features', [
        'name' => 'Apto crédito',
        'code' => 'apto-credito',
        'icon_code' => null,
    ]);
});

test('property feature icon must be a known icon code', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->from(route('propertyFeatures.index'))
        ->post(route('propertyFeatures.store'), [
            'name' => 'Ascensor',
            'icon_code' => 'icono-inexistente',
        ]);

    $response->assertSessionHasErrors(['icon_code' => 'Seleccioná un ícono válido.']);
    expect(PropertyFeature::count())->toBe(0);
});

test('property feature name is required', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->from(route('propertyFeatures.index'))
        ->post(route('propertyFeatures.store'), ['name' => '']);

    $response
        ->assertSessionHasErrors(['name' => 'El nombre es obligatorio.'])
        ->assertRedirect(route('propertyFeatures.index'));

    expect(PropertyFeature::count())->toBe(0);
});

test('property feature name must be unique', function () {
    $user = User::factory()->create();
    PropertyFeature::create(['name' => 'Piscina', 'code' => 'piscina', 'icon_code' => 'waves']);

    $response = $this->actingAs($user)
        ->from(route('propertyFeatures.index'))
        ->post(route('propertyFeatures.store'), ['name' => 'Piscina']);

    $response->assertSessionHasErrors(['name' => 'Ya existe una característica con ese nombre.']);
    expect(PropertyFeature::count())->toBe(1);
});

test('property feature name cannot generate a code that is already in use', function () {
    $user = User::factory()->create();
    PropertyFeature::create(['name' => 'Piscina', 'code' => 'piscina', 'icon_code' => 'waves']);

    $response = $this->actingAs($user)
        ->from(route('propertyFeatures.index'))
        ->post(route('propertyFeatures.store'), ['name' => 'Piscina!']);

    $response->assertSessionHasErrors(['name' => 'El nombre ingresado genera un código que ya está en uso.']);
    expect(PropertyFeature::count())->toBe(1);
});

test('a property feature can be updated without changing its code', function () {
    $user = User::factory()->create();
    $propertyFeature = PropertyFeature::create([
        'name' => 'Piscina',
        'code' => 'piscina',
        'icon_code' => 'waves',
    ]);

    $response = $this->actingAs($user)->patch(route('propertyFeatures.update', $propertyFeature), [
        'name' => 'Piscina climatizada',
        'icon_code' => 'flame',
    ]);

    $response->assertRedirect(route('propertyFeatures.index'));
    $this->assertDatabaseHas('property_features', [
        'id' => $propertyFeature->id,
        'name' => 'Piscina climatizada',
        'code' => 'piscina',
        'icon_code' => 'flame',
    ]);
});

test('property feature name must be unique when updating', function () {
    $user = User::factory()->create();
    PropertyFeature::create(['name' => 'Piscina', 'code' => 'piscina', 'icon_code' => 'waves']);
    $propertyFeature = PropertyFeature::create(['name' => 'Ascensor', 'code' => 'ascensor', 'icon_code' => 'arrow-up-down']);

    $response = $this->actingAs($user)
        ->from(route('propertyFeatures.index'))
        ->patch(route('propertyFeatures.update', $propertyFeature), [
            'name' => 'Piscina',
        ]);

    $response->assertSessionHasErrors(['name' => 'Ya existe una característica con ese nombre.']);
    expect($propertyFeature->fresh()->name)->toBe('Ascensor');
});

test('a property feature can be deleted', function () {
    $user = User::factory()->create();
    $propertyFeature = PropertyFeature::create(['name' => 'Piscina', 'code' => 'piscina', 'icon_code' => 'waves']);

    $response = $this->actingAs($user)->delete(route('propertyFeatures.destroy', $propertyFeature));

    $response->assertRedirect(route('propertyFeatures.index'));
    $this->assertDatabaseMissing('property_features', ['id' => $propertyFeature->id]);
});
