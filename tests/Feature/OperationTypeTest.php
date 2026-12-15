<?php

use App\Models\OperationType;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login from operation types', function () {
    $operationType = OperationType::create(['name' => 'Venta', 'code' => 'venta']);

    $this->get(route('operationTypes.index'))->assertRedirect(route('login'));
    $this->post(route('operationTypes.store'), ['name' => 'Alquiler'])->assertRedirect(route('login'));
    $this->patch(route('operationTypes.update', $operationType), ['name' => 'Alquiler'])->assertRedirect(route('login'));
    $this->delete(route('operationTypes.destroy', $operationType))->assertRedirect(route('login'));

    expect($operationType->fresh()->name)->toBe('Venta');
});

test('operation types index lists the catalog ordered by name', function () {
    $user = User::factory()->create();
    OperationType::create(['name' => 'Venta', 'code' => 'venta']);
    OperationType::create(['name' => 'Alquiler', 'code' => 'alquiler']);

    $this->actingAs($user)
        ->get(route('operationTypes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('OperationType/Index')
            ->has('operationTypes.data', 2)
            ->where('operationTypes.data.0.name', 'Alquiler')
            ->where('operationTypes.data.0.code', 'alquiler')
            ->where('operationTypes.data.1.name', 'Venta')
            ->where('operationTypes.data.1.code', 'venta')
            ->where('operationTypes.per_page', 10)
            ->where('filters.search', '')
            ->where('filters.per_page', 10));
});

test('operation types index can be filtered by name', function () {
    $user = User::factory()->create();
    OperationType::create(['name' => 'Venta', 'code' => 'venta']);
    OperationType::create(['name' => 'Alquiler', 'code' => 'alquiler']);
    OperationType::create(['name' => 'Venta de inmuebles', 'code' => 'venta-de-inmuebles']);

    $this->actingAs($user)
        ->get(route('operationTypes.index', ['search' => 'venta']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('OperationType/Index')
            ->has('operationTypes.data', 2)
            ->where('operationTypes.data.0.name', 'Venta')
            ->where('operationTypes.data.1.name', 'Venta de inmuebles')
            ->where('filters.search', 'venta'));
});

test('operation types index paginates with 10, 15 or 20 rows per page', function () {
    $user = User::factory()->create();

    foreach (range(1, 18) as $index) {
        OperationType::create([
            'name' => sprintf('Tipo %02d', $index),
            'code' => sprintf('tipo-%02d', $index),
        ]);
    }

    $this->actingAs($user)
        ->get(route('operationTypes.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('operationTypes.data', 10)
            ->where('operationTypes.total', 18)
            ->where('operationTypes.last_page', 2)
            ->where('operationTypes.per_page', 10));

    $this->actingAs($user)
        ->get(route('operationTypes.index', ['per_page' => 15]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('operationTypes.data', 15)
            ->where('operationTypes.per_page', 15)
            ->where('filters.per_page', 15));

    $this->actingAs($user)
        ->get(route('operationTypes.index', ['per_page' => 20]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('operationTypes.data', 18)
            ->where('operationTypes.per_page', 20)
            ->where('filters.per_page', 20));

    $this->actingAs($user)
        ->get(route('operationTypes.index', ['per_page' => 100]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('operationTypes.data', 10)
            ->where('operationTypes.per_page', 10)
            ->where('filters.per_page', 10));
});

test('operation types index returns the requested page', function () {
    $user = User::factory()->create();

    foreach (range(1, 12) as $index) {
        OperationType::create([
            'name' => sprintf('Tipo %02d', $index),
            'code' => sprintf('tipo-%02d', $index),
        ]);
    }

    $this->actingAs($user)
        ->get(route('operationTypes.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('operationTypes.data', 2)
            ->where('operationTypes.current_page', 2)
            ->where('operationTypes.data.0.name', 'Tipo 11')
            ->where('operationTypes.data.1.name', 'Tipo 12'));
});

test('operation type create and edit pages are not exposed because forms use modals', function () {
    expect(Route::has('operationTypes.create'))->toBeFalse();
    expect(Route::has('operationTypes.edit'))->toBeFalse();
});

test('an operation type can be created with its code generated from the name', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('operationTypes.store'), [
        'name' => 'Alquiler con opción a compra',
    ]);

    $response->assertRedirect(route('operationTypes.index'));
    $this->assertDatabaseHas('operation_types', [
        'name' => 'Alquiler con opción a compra',
        'code' => 'alquiler-con-opcion-a-compra',
    ]);
});

test('operation type name is required', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->from(route('operationTypes.index'))
        ->post(route('operationTypes.store'), ['name' => '']);

    $response
        ->assertSessionHasErrors(['name' => 'El nombre es obligatorio.'])
        ->assertRedirect(route('operationTypes.index'));

    expect(OperationType::count())->toBe(0);
});

test('operation type name must be unique', function () {
    $user = User::factory()->create();
    OperationType::create(['name' => 'Venta', 'code' => 'venta']);

    $response = $this->actingAs($user)
        ->from(route('operationTypes.index'))
        ->post(route('operationTypes.store'), ['name' => 'Venta']);

    $response->assertSessionHasErrors(['name' => 'Ya existe un tipo de operación con ese nombre.']);
    expect(OperationType::count())->toBe(1);
});

test('operation type name cannot generate a code that is already in use', function () {
    $user = User::factory()->create();
    OperationType::create(['name' => 'Venta', 'code' => 'venta']);

    $response = $this->actingAs($user)
        ->from(route('operationTypes.index'))
        ->post(route('operationTypes.store'), ['name' => 'Venta!']);

    $response->assertSessionHasErrors(['name' => 'El nombre ingresado genera un código que ya está en uso.']);
    expect(OperationType::count())->toBe(1);
});

test('an operation type can be updated without changing its code', function () {
    $user = User::factory()->create();
    $operationType = OperationType::create(['name' => 'Venta', 'code' => 'venta']);

    $response = $this->actingAs($user)->patch(route('operationTypes.update', $operationType), [
        'name' => 'Venta de inmuebles',
    ]);

    $response->assertRedirect(route('operationTypes.index'));
    $this->assertDatabaseHas('operation_types', [
        'id' => $operationType->id,
        'name' => 'Venta de inmuebles',
        'code' => 'venta',
    ]);
});

test('operation type name must be unique when updating', function () {
    $user = User::factory()->create();
    OperationType::create(['name' => 'Venta', 'code' => 'venta']);
    $operationType = OperationType::create(['name' => 'Alquiler', 'code' => 'alquiler']);

    $response = $this->actingAs($user)
        ->from(route('operationTypes.index'))
        ->patch(route('operationTypes.update', $operationType), [
            'name' => 'Venta',
        ]);

    $response->assertSessionHasErrors(['name' => 'Ya existe un tipo de operación con ese nombre.']);
    expect($operationType->fresh()->name)->toBe('Alquiler');
});

test('an operation type can be deleted', function () {
    $user = User::factory()->create();
    $operationType = OperationType::create(['name' => 'Venta', 'code' => 'venta']);

    $response = $this->actingAs($user)->delete(route('operationTypes.destroy', $operationType));

    $response->assertRedirect(route('operationTypes.index'));
    $this->assertDatabaseMissing('operation_types', ['id' => $operationType->id]);
});
