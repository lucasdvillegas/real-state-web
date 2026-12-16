<?php

use App\Models\OperationType;
use App\Models\Property;
use App\Models\PropertyFeature;
use App\Models\PropertyImage;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\PropertyStatusSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->seed([CurrencySeeder::class, PropertyStatusSeeder::class]);
    $this->user = User::factory()->create();
});

function propertyTestCatalogs(): array
{
    return [
        'venta' => OperationType::create(['name' => 'Venta', 'code' => 'venta']),
        'alquiler' => OperationType::create(['name' => 'Alquiler', 'code' => 'alquiler']),
        'casa' => PropertyType::create(['name' => 'Casa', 'code' => 'casa']),
        'departamento' => PropertyType::create(['name' => 'Departamento', 'code' => 'departamento']),
        'ambientes' => PropertyFeature::create(['name' => 'Ambientes', 'code' => 'ambientes', 'icon_code' => 'bed-double']),
        'superficie' => PropertyFeature::create(['name' => 'Superficie cubierta', 'code' => 'superficie-cubierta', 'icon_code' => 'ruler']),
        'piscina' => PropertyFeature::create(['name' => 'Piscina', 'code' => 'piscina', 'icon_code' => 'waves']),
    ];
}

function propertyTestPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Casa en venta',
        'description' => 'Amplia casa con jardín y cochera.',
        'address' => 'Av. Siempre Viva 742',
        'price' => '150000',
        'property_type_code' => 'casa',
        'operation_type_code' => 'venta',
        'currency_code' => 'ARS',
        'status_code' => 'disponible',
        'features' => [
            ['property_feature_code' => 'ambientes', 'value' => '3'],
            ['property_feature_code' => 'superficie-cubierta', 'value' => '80'],
        ],
    ], $overrides);
}

function propertyTestUpdatePayload(Property $property, array $overrides = []): array
{
    $property->load(['propertyFeatures', 'images']);

    return array_merge([
        'title' => $property->title,
        'description' => $property->description,
        'address' => $property->address,
        'price' => (string) $property->price,
        'property_type_code' => $property->property_type_code,
        'operation_type_code' => $property->operation_type_code,
        'currency_code' => $property->currency_code,
        'status_code' => $property->status_code,
        'features' => $property->propertyFeatures
            ->map(fn (PropertyFeature $feature) => [
                'property_feature_code' => $feature->code,
                'value' => (string) $feature->pivot->value,
            ])
            ->values()
            ->all(),
        'existing_images' => $property->images
            ->map(fn (PropertyImage $image) => [
                'id' => $image->id,
                'alt' => $image->alt,
            ])
            ->values()
            ->all(),
        'primary_existing_id' => $property->images->firstWhere('is_primary', true)?->id,
    ], $overrides);
}

function propertyTestCreate($test, array $overrides = [], array $files = [], array $extra = []): Property
{
    $payload = array_merge(propertyTestPayload($overrides), $extra);

    if ($files !== []) {
        $payload['images'] = $files;
    }

    $response = $test->actingAs($test->user)->post(route('properties.store'), $payload);
    $response->assertSessionHasNoErrors();

    return Property::query()->latest('id')->firstOrFail();
}

test('guests are redirected to login from properties', function () {
    $this->get(route('properties.index'))->assertRedirect(route('login'));
    $this->get(route('properties.create'))->assertRedirect(route('login'));
    $this->post(route('properties.store'), propertyTestPayload())->assertRedirect(route('login'));
});

test('properties index lists properties with filters and catalog options', function () {
    propertyTestCatalogs();

    $first = propertyTestCreate($this, [
        'title' => 'Casa en venta',
        'address' => 'Calle 1',
        'price' => '100000',
    ], [UploadedFile::fake()->image('frente.jpg')]);

    $second = propertyTestCreate($this, [
        'title' => 'Depto en alquiler',
        'address' => 'Calle 2',
        'price' => '50000',
        'property_type_code' => 'departamento',
        'operation_type_code' => 'alquiler',
        'status_code' => 'disponible',
    ], [UploadedFile::fake()->image('living.jpg')]);

    $this->actingAs($this->user)
        ->get(route('properties.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Property/Index')
            ->has('properties.data', 2)
            ->where('properties.data.0.id', $second->id)
            ->where('properties.data.0.title', 'Depto en alquiler')
            ->where('properties.data.0.property_type', 'Departamento')
            ->where('properties.data.0.operation_type', 'Alquiler')
            ->where('properties.data.0.currency_code', 'ARS')
            ->where('properties.data.0.status', 'Disponible')
            ->has('properties.data.0.primary_image_url')
            ->where('properties.data.1.id', $first->id)
            ->has('propertyTypes', 2)
            ->has('operationTypes', 2)
            ->where('filters.search', '')
            ->where('filters.per_page', 10));

    $this->actingAs($this->user)
        ->get(route('properties.index', [
            'search' => 'Casa',
            'property_type_code' => 'casa',
            'operation_type_code' => 'venta',
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('properties.data', 1)
            ->where('properties.data.0.id', $first->id)
            ->where('filters.search', 'Casa')
            ->where('filters.property_type_code', 'casa')
            ->where('filters.operation_type_code', 'venta'));

    $this->actingAs($this->user)
        ->get(route('properties.index', ['operation_type_code' => 'alquiler']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('properties.data', 1)
            ->where('properties.data.0.id', $second->id));
});

test('property create and edit pages render their catalog options', function () {
    propertyTestCatalogs();
    $property = propertyTestCreate($this, [], [UploadedFile::fake()->image('frente.jpg')]);

    $this->actingAs($this->user)
        ->get(route('properties.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Property/Create')
            ->has('propertyTypes', 2)
            ->has('operationTypes', 2)
            ->has('currencies', 3)
            ->has('propertyStatuses', 4)
            ->has('propertyFeatures', 3));

    $this->actingAs($this->user)
        ->get(route('properties.edit', $property))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Property/Update')
            ->where('property.id', $property->id)
            ->where('property.title', 'Casa en venta')
            ->where('property.address', 'Av. Siempre Viva 742')
            ->where('property.price', '150000.00')
            ->has('property.features', 2)
            ->where('property.features.0.property_feature_code', 'ambientes')
            ->where('property.features.0.value', '3')
            ->has('property.images', 1)
            ->where('property.images.0.is_primary', true)
            ->missing('property.slug'));
});

test('a property can be created with generated slug, feature values and images', function () {
    propertyTestCatalogs();

    $response = $this->actingAs($this->user)->post(route('properties.store'), array_merge(
        propertyTestPayload(),
        [
            'images' => [
                UploadedFile::fake()->image('frente.jpg'),
                UploadedFile::fake()->image('living.jpg'),
            ],
            'new_image_alts' => ['Frente', 'Living'],
            'primary_new_index' => 1,
        ],
    ));

    $response->assertRedirect(route('properties.index'));

    $property = Property::query()->firstOrFail();

    expect($property->slug)->toBe('casa-en-venta-av-siempre-viva-742-150000');
    expect($property->address)->toBe('Av. Siempre Viva 742');
    expect((string) $property->price)->toBe('150000.00');

    $this->assertDatabaseHas('property_property_feature', [
        'property_id' => $property->id,
        'property_feature_code' => 'ambientes',
        'value' => '3',
    ]);
    $this->assertDatabaseHas('property_property_feature', [
        'property_id' => $property->id,
        'property_feature_code' => 'superficie-cubierta',
        'value' => '80',
    ]);

    $images = $property->images()->orderBy('id')->get();

    expect($images)->toHaveCount(2);
    expect($images[0]->is_primary)->toBeFalse();
    expect($images[0]->alt)->toBe('Frente');
    expect($images[1]->is_primary)->toBeTrue();
    expect($images[1]->alt)->toBe('Living');

    foreach ($images as $image) {
        Storage::disk('public')->assertExists($image->path);
    }
});

test('the first image becomes primary when no primary image is selected', function () {
    propertyTestCatalogs();

    $this->actingAs($this->user)->post(route('properties.store'), array_merge(
        propertyTestPayload(),
        [
            'images' => [
                UploadedFile::fake()->image('uno.jpg'),
                UploadedFile::fake()->image('dos.jpg'),
            ],
        ],
    ))->assertRedirect(route('properties.index'));

    $images = Property::query()->firstOrFail()->images()->orderBy('id')->get();

    expect($images[0]->is_primary)->toBeTrue();
    expect($images[1]->is_primary)->toBeFalse();
});

test('slug collisions get a numeric suffix', function () {
    propertyTestCatalogs();

    $first = propertyTestCreate($this, [
        'title' => 'Casa',
        'address' => 'Av. Siempre Viva 742',
        'price' => '150000',
    ], [UploadedFile::fake()->image('uno.jpg')]);

    $second = propertyTestCreate($this, [
        'title' => 'Casa!',
        'address' => 'Av. Siempre Viva 742',
        'price' => '150000',
    ], [UploadedFile::fake()->image('dos.jpg')]);

    expect($first->slug)->toBe('casa-av-siempre-viva-742-150000');
    expect($second->slug)->toBe('casa-av-siempre-viva-742-150000-2');
});

test('property validation requires fields, matching status, features and images', function () {
    propertyTestCatalogs();

    $response = $this->actingAs($this->user)
        ->from(route('properties.create'))
        ->post(route('properties.store'), [
            'title' => '',
            'description' => '',
            'address' => '',
            'price' => '0',
            'property_type_code' => '',
            'operation_type_code' => '',
            'currency_code' => '',
            'status_code' => '',
            'features' => [],
        ]);

    $response
        ->assertSessionHasErrors([
            'title' => 'El título es obligatorio.',
            'description' => 'La descripción es obligatoria.',
            'address' => 'La dirección es obligatoria.',
            'price' => 'El precio debe ser mayor a 0.',
            'property_type_code' => 'Seleccioná un tipo de inmueble.',
            'operation_type_code' => 'Seleccioná un tipo de operación.',
            'currency_code' => 'Seleccioná una moneda.',
            'status_code' => 'Seleccioná un estado.',
            'features' => 'Agregá al menos una característica.',
            'images' => 'Seleccioná al menos una imagen.',
        ])
        ->assertRedirect(route('properties.create'));

    expect(Property::count())->toBe(0);
});

test('property status must match the selected operation type', function () {
    propertyTestCatalogs();

    $response = $this->actingAs($this->user)
        ->from(route('properties.create'))
        ->post(route('properties.store'), array_merge(
            propertyTestPayload(['status_code' => 'alquilado']),
            ['images' => [UploadedFile::fake()->image('frente.jpg')]],
        ));

    $response->assertSessionHasErrors([
        'status_code' => 'El estado seleccionado no corresponde al tipo de operación.',
    ]);

    expect(Property::count())->toBe(0);
});

test('property validation rejects duplicate features and oversized images', function () {
    propertyTestCatalogs();

    $response = $this->actingAs($this->user)
        ->from(route('properties.create'))
        ->post(route('properties.store'), array_merge(
            propertyTestPayload([
                'features' => [
                    ['property_feature_code' => 'ambientes', 'value' => '3'],
                    ['property_feature_code' => 'ambientes', 'value' => '4'],
                ],
            ]),
            ['images' => [UploadedFile::fake()->image('grande.jpg')->size(2049)]],
        ));

    $response->assertSessionHasErrors(['images.0' => 'Cada imagen puede pesar hasta 2 MB.']);
    $response->assertSessionHasErrors('features.1.property_feature_code');

    expect(Property::count())->toBe(0);
});

test('property text fields respect their maximum lengths', function () {
    propertyTestCatalogs();
    $long = str_repeat('a', 21);

    $response = $this->actingAs($this->user)
        ->from(route('properties.create'))
        ->post(route('properties.store'), array_merge(
            propertyTestPayload([
                'title' => $long,
                'description' => str_repeat('b', 256),
                'address' => $long,
                'features' => [
                    ['property_feature_code' => 'ambientes', 'value' => $long],
                ],
            ]),
            [
                'images' => [UploadedFile::fake()->image('frente.jpg')],
                'new_image_alts' => [$long],
            ],
        ));

    $response->assertSessionHasErrors([
        'title' => 'El título no puede superar los 20 caracteres.',
        'description' => 'La descripción no puede superar los 255 caracteres.',
        'address' => 'La dirección no puede superar los 20 caracteres.',
        'features.0.value' => 'El valor de la característica no puede superar los 20 caracteres.',
        'new_image_alts.0' => 'El texto alternativo no puede superar los 20 caracteres.',
    ]);

    expect(Property::count())->toBe(0);
});

test('property title must be unique', function () {
    propertyTestCatalogs();
    propertyTestCreate($this, [], [UploadedFile::fake()->image('frente.jpg')]);

    $response = $this->actingAs($this->user)
        ->from(route('properties.create'))
        ->post(route('properties.store'), array_merge(
            propertyTestPayload(['address' => 'Otra dirección 123']),
            ['images' => [UploadedFile::fake()->image('otra.jpg')]],
        ));

    $response->assertSessionHasErrors(['title' => 'Ya existe un inmueble con ese título.']);
    expect(Property::count())->toBe(1);
});

test('updating a property regenerates the slug only when title, address or price change', function () {
    propertyTestCatalogs();
    $property = propertyTestCreate($this, [], [UploadedFile::fake()->image('frente.jpg')]);
    $originalSlug = $property->slug;

    $this->actingAs($this->user)
        ->patch(route('properties.update', $property), propertyTestUpdatePayload($property, [
            'description' => 'Nueva descripción sin cambiar el slug.',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('properties.index'));

    expect($property->fresh()->slug)->toBe($originalSlug);

    $this->actingAs($this->user)
        ->patch(route('properties.update', $property), propertyTestUpdatePayload($property->fresh(), [
            'title' => 'Casa en venta sur',
            'address' => 'Calle Nueva 456',
            'price' => '180000',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('properties.index'));

    expect($property->fresh()->slug)->toBe('casa-en-venta-sur-calle-nueva-456-180000');
});

test('updating a property syncs features and images, deletes removed files and changes the primary image', function () {
    propertyTestCatalogs();
    $property = propertyTestCreate($this, [], [
        UploadedFile::fake()->image('frente.jpg'),
        UploadedFile::fake()->image('living.jpg'),
    ]);

    $property->load(['images' => fn ($query) => $query->orderBy('id')]);
    $removedImage = $property->images[0];
    $keptImage = $property->images[1];

    $response = $this->actingAs($this->user)->post(route('properties.update', $property), [
        '_method' => 'put',
        ...propertyTestPayload([
            'features' => [
                ['property_feature_code' => 'piscina', 'value' => 'Sí'],
            ],
            'existing_images' => [
                ['id' => $keptImage->id, 'alt' => 'Living renovado'],
            ],
            'images' => [UploadedFile::fake()->image('nueva.jpg')],
            'new_image_alts' => ['Fondo'],
            'primary_new_index' => 0,
            'primary_existing_id' => null,
        ]),
    ]);

    $response->assertSessionHasNoErrors()->assertRedirect(route('properties.index'));

    $this->assertDatabaseMissing('property_images', ['id' => $removedImage->id]);
    Storage::disk('public')->assertMissing($removedImage->path);
    Storage::disk('public')->assertExists($keptImage->path);

    $this->assertDatabaseHas('property_images', [
        'id' => $keptImage->id,
        'alt' => 'Living renovado',
        'is_primary' => false,
    ]);

    $property->refresh();
    $images = $property->images()->orderBy('id')->get();

    expect($images)->toHaveCount(2);
    expect($images[0]->id)->toBe($keptImage->id);
    expect($images[1]->alt)->toBe('Fondo');
    expect($images[1]->is_primary)->toBeTrue();
    Storage::disk('public')->assertExists($images[1]->path);

    $this->assertDatabaseMissing('property_property_feature', [
        'property_id' => $property->id,
        'property_feature_code' => 'ambientes',
    ]);
    $this->assertDatabaseHas('property_property_feature', [
        'property_id' => $property->id,
        'property_feature_code' => 'piscina',
        'value' => 'Sí',
    ]);
});

test('updating a property requires at least one image to remain', function () {
    propertyTestCatalogs();
    $property = propertyTestCreate($this, [], [UploadedFile::fake()->image('frente.jpg')]);

    $response = $this->actingAs($this->user)
        ->from(route('properties.edit', $property))
        ->patch(route('properties.update', $property), propertyTestUpdatePayload($property, [
            'existing_images' => [],
            'primary_existing_id' => null,
        ]));

    $response->assertSessionHasErrors(['images' => 'Seleccioná al menos una imagen.']);
    expect($property->images()->count())->toBe(1);
});

test('deleting a property removes its images from the database and disk', function () {
    propertyTestCatalogs();
    $property = propertyTestCreate($this, [], [UploadedFile::fake()->image('frente.jpg')]);
    $image = $property->images()->firstOrFail();

    $response = $this->actingAs($this->user)->delete(route('properties.destroy', $property));

    $response->assertRedirect(route('properties.index'));
    $this->assertDatabaseMissing('properties', ['id' => $property->id]);
    $this->assertDatabaseMissing('property_images', ['id' => $image->id]);
    $this->assertDatabaseMissing('property_property_feature', ['property_id' => $property->id]);
    Storage::disk('public')->assertMissing($image->path);
});

test('catalog records in use by a property cannot be deleted', function () {
    $catalogs = propertyTestCatalogs();
    propertyTestCreate($this, [], [UploadedFile::fake()->image('frente.jpg')]);

    $this->actingAs($this->user)
        ->delete(route('operationTypes.destroy', $catalogs['venta']))
        ->assertRedirect(route('operationTypes.index'));
    $this->actingAs($this->user)
        ->delete(route('propertyTypes.destroy', $catalogs['casa']))
        ->assertRedirect(route('propertyTypes.index'));
    $this->actingAs($this->user)
        ->delete(route('propertyFeatures.destroy', $catalogs['ambientes']))
        ->assertRedirect(route('propertyFeatures.index'));

    $this->assertDatabaseHas('operation_types', ['id' => $catalogs['venta']->id]);
    $this->assertDatabaseHas('property_types', ['id' => $catalogs['casa']->id]);
    $this->assertDatabaseHas('property_features', ['id' => $catalogs['ambientes']->id]);
});

test('the fixed currency and property status seeders create their catalogs', function () {
    expect(PropertyStatus::query()->orderBy('code')->pluck('code')->all())
        ->toBe(['alquilado', 'disponible', 'reservado', 'vendido']);

    $this->assertDatabaseHas('currencies', ['code' => 'ARS', 'name' => 'Peso argentino']);
    $this->assertDatabaseHas('currencies', ['code' => 'USD', 'name' => 'Dólar estadounidense']);
    $this->assertDatabaseHas('currencies', ['code' => 'EUR', 'name' => 'Euro']);
    $this->assertDatabaseHas('property_statuses', ['code' => 'vendido', 'operation_type_code' => 'venta']);
    $this->assertDatabaseHas('property_statuses', ['code' => 'alquilado', 'operation_type_code' => 'alquiler']);
});
