<?php

namespace App\Http\Controllers;

use App\Http\Requests\PropertyRequest;
use App\Models\Currency;
use App\Models\OperationType;
use App\Models\Property;
use App\Models\PropertyFeature;
use App\Models\PropertyFeaturePivot;
use App\Models\PropertyImage;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Services\PropertyImageService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PropertyController extends Controller
{
    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [10, 15, 20];

    public function __construct(
        private readonly PropertyImageService $propertyImageService,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $propertyTypeCode = trim((string) $request->query('property_type_code', ''));
        $operationTypeCode = trim((string) $request->query('operation_type_code', ''));
        $perPage = (int) $request->query('per_page', 10);

        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $properties = Property::query()
            ->with([
                'propertyType',
                'operationType',
                'status',
                'images' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id'),
            ])
            ->when($search !== '', fn ($query) => $query->where('title', 'like', '%'.$search.'%'))
            ->when($propertyTypeCode !== '', fn ($query) => $query->where('property_type_code', $propertyTypeCode))
            ->when($operationTypeCode !== '', fn ($query) => $query->where('operation_type_code', $operationTypeCode))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Property $property) => [
                'id' => $property->id,
                'title' => $property->title,
                'property_type' => $property->propertyType?->name,
                'operation_type' => $property->operationType?->name,
                'price' => (string) $property->price,
                'currency_code' => $property->currency_code,
                'status' => $property->status?->name,
                'status_code' => $property->status_code,
                'primary_image_url' => ($primaryImage = $property->images->first())
                    ? $this->imageUrl($primaryImage->path)
                    : null,
            ]);

        return Inertia::render('Property/Index', [
            'properties' => $properties,
            'filters' => [
                'search' => $search,
                'property_type_code' => $propertyTypeCode,
                'operation_type_code' => $operationTypeCode,
                'per_page' => $perPage,
            ],
            'propertyTypes' => $this->propertyTypeOptions(),
            'operationTypes' => $this->operationTypeOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Property/Create', $this->formOptions());
    }

    /**
     * Crea un inmueble junto con sus características e imágenes.
     */
    public function store(PropertyRequest $request): RedirectResponse
    {
        // Los datos ya fueron validados por PropertyRequest.
        $data = $request->validated();

        // El slug se arma solo en el backend con título + dirección + precio.
        $slug = $this->generateUniqueSlug($data['title'], $data['address'], $data['price']);

        // Guardamos la referencia al inmueble fuera de la transacción para poder
        // limpiar su carpeta de imágenes si algo falla después de crearlo.
        $property = null;

        try {
            DB::transaction(function () use ($request, $data, $slug, &$property): void {
                $property = Property::create([
                    ...Arr::only($data, Property::EDITABLE_FIELDS),
                    'slug' => $slug,
                ]);

                $this->syncFeatures($property, $data['features']);
                $this->propertyImageService->createForNewProperty($property, $request, $data);
            });
        } catch (Throwable $exception) {
            // Una transacción de base de datos no borra archivos del disco.
            // Si algo falla, eliminamos la carpeta del inmueble recién creado
            // y relanzamos el error para que Laravel lo registre y responda.
            if ($property instanceof Property) {
                $this->propertyImageService->deleteAll($property);
            }

            throw $exception;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Inmueble creado correctamente.']);

        return to_route('properties.index');
    }

    public function edit(Property $property): Response
    {
        $property->load([
            'images' => fn ($query) => $query->orderBy('id'),
        ]);

        $features = PropertyFeaturePivot::query()
            ->join('property_features', 'property_features.code', '=', 'property_property_feature.property_feature_code')
            ->where('property_property_feature.property_id', $property->id)
            ->orderBy('property_features.name')
            ->get(['property_property_feature.property_feature_code', 'property_property_feature.value'])
            ->map(fn (PropertyFeaturePivot $pivot) => [
                'property_feature_code' => $pivot->property_feature_code,
                'value' => $pivot->value,
            ])
            ->values()
            ->all();

        return Inertia::render('Property/Update', [
            ...$this->formOptions(),
            'property' => [
                'id' => $property->id,
                'title' => $property->title,
                'description' => $property->description,
                'address' => $property->address,
                'price' => (string) $property->price,
                'property_type_code' => $property->property_type_code,
                'operation_type_code' => $property->operation_type_code,
                'currency_code' => $property->currency_code,
                'status_code' => $property->status_code,
                'features' => $features,
                'images' => $property->images
                    ->map(fn (PropertyImage $image) => [
                        'id' => $image->id,
                        'url' => $this->imageUrl($image->path),
                        'alt' => $image->alt,
                        'is_primary' => $image->is_primary,
                    ])
                    ->values()
                    ->all(),
            ],
        ]);
    }

    /**
     * Actualiza un inmueble, sus características y sus imágenes.
     */
    public function update(PropertyRequest $request, Property $property): RedirectResponse
    {
        $data = $request->validated();

        // Solo tomamos las columnas editables del inmueble.
        $attributes = Arr::only($data, Property::EDITABLE_FIELDS);

        // El slug solo se regenera si cambió alguno de los campos que lo componen.
        // Si no cambia, ni siquiera lo incluimos en el update.
        if ($this->slugFieldsChanged($property, $data)) {
            $attributes['slug'] = $this->generateUniqueSlug(
                $data['title'],
                $data['address'],
                $data['price'],
                $property,
            );
        }

        // syncForExistingProperty() devuelve qué archivos nuevos se agregaron y
        // cuáles se quitaron. Los nuevos se borran si la transacción falla; los
        // quitados se eliminan del disco recién cuando la transacción confirma.
        $imageChanges = ['added' => [], 'removed' => []];

        try {
            DB::transaction(function () use ($property, $request, $data, $attributes, &$imageChanges): void {
                $property->update($attributes);
                $this->syncFeatures($property, $data['features']);
                $imageChanges = $this->propertyImageService->syncForExistingProperty($property, $request, $data);
            });
        } catch (Throwable $exception) {
            $this->propertyImageService->deleteFiles($imageChanges['added']);

            throw $exception;
        }

        $this->propertyImageService->deleteFiles($imageChanges['removed']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Inmueble actualizado correctamente.']);

        return to_route('properties.index');
    }

    /**
     * Elimina un inmueble junto con sus características e imágenes.
     */
    public function destroy(Property $property): RedirectResponse
    {
        DB::transaction(function () use ($property): void {
            $property->propertyFeatures()->detach();
            $property->images()->delete();
            $property->delete();
        });

        // La transacción no borra archivos físicos: eliminamos la carpeta del
        // disco recién después de que la baja en la base de datos se confirmó.
        $this->propertyImageService->deleteAll($property);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Inmueble eliminado correctamente.']);

        return to_route('properties.index');
    }

    /**
     * Reemplaza las características del inmueble por las recibidas del formulario.
     * El pivot guarda el código de la característica y su valor string.
     *
     * @param  array<int, array{property_feature_code: string, value: string}>  $features
     */
    private function syncFeatures(Property $property, array $features): void
    {
        $featureData = [];

        foreach ($features as $feature) {
            $featureData[$feature['property_feature_code']] = [
                'value' => $feature['value'],
            ];
        }

        // sync() inserta las nuevas, actualiza las existentes y elimina las que
        // ya no vienen en el formulario.
        $property->propertyFeatures()->sync($featureData);
    }

    /**
     * El slug se compone de título + dirección + precio.
     * Solo debe recalcularse si alguno de esos tres valores cambió.
     *
     * @param  array<string, mixed>  $data
     */
    private function slugFieldsChanged(Property $property, array $data): bool
    {
        $titleChanged = $property->title !== $data['title'];
        $addressChanged = $property->address !== $data['address'];
        $priceChanged = (float) $property->price !== (float) $data['price'];

        return $titleChanged || $addressChanged || $priceChanged;
    }

    /**
     * Genera un slug único con el formato titulo-direccion-precio.
     * Si el slug base ya existe, agrega los sufijos -2, -3, etc.
     * Al editar se pasa el inmueble actual en $ignore para que no colisione consigo mismo.
     */
    private function generateUniqueSlug(string $title, string $address, string $price, ?Property $ignore = null): string
    {
        $baseSlug = $this->slugBase($title, $address, $price);

        $slug = $baseSlug;
        $suffix = 2;

        // Si el slug ya existe, probamos con -2, -3, etc. hasta encontrar uno libre.
        while ($this->slugExists($slug, $ignore)) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * Construye la parte "legible" del slug: título + dirección + precio.
     */
    private function slugBase(string $title, string $address, string $price): string
    {
        $priceForSlug = $this->priceForSlug($price);

        // Str::slug convierte a minúsculas, quita acentos y signos, y reemplaza
        // los espacios por guiones. Ej: "Casa en venta" -> "casa-en-venta".
        $base = Str::slug($title.' '.$address.' '.$priceForSlug);

        // La columna slug admite 255 caracteres. Reservamos espacio para el
        // sufijo "-2", "-3", etc. y limpiamos guiones sobrantes en los extremos.
        $base = trim(Str::limit($base, 240, ''), '-');

        // Si el título y la dirección tenían solo símbolos, Str::slug puede
        // devolver un string vacío. En ese caso usamos un valor genérico.
        return $base === '' ? 'inmueble' : $base;
    }

    /**
     * Normaliza el precio antes de usarlo en el slug.
     *
     * ¿Por qué se usa rtrim(rtrim(number_format(...)))?
     * - number_format($price, 2, '.', '') convierte el precio a string con
     *   exactamente 2 decimales y sin separador de miles:
     *   150000   -> "150000.00"
     *   150000.5 -> "150000.50"
     * - El primer rtrim(..., '0') elimina los ceros finales de los decimales:
     *   "150000.00" -> "150000."
     *   "150000.50" -> "150000.5"
     * - El segundo rtrim(..., '.') elimina el punto que sobra cuando el precio
     *   no tenía decimales:
     *   "150000." -> "150000"
     *
     * Así el slug queda "casa-...-150000" y no "casa-...-150000-00".
     */
    private function priceForSlug(string $price): string
    {
        $priceWithTwoDecimals = number_format((float) $price, 2, '.', '');
        $withoutTrailingZeros = rtrim($priceWithTwoDecimals, '0');

        return rtrim($withoutTrailingZeros, '.');
    }

    /**
     * Consulta si un slug ya está ocupado en la base de datos.
     * Al editar se ignora el inmueble actual para poder conservar su propio slug.
     */
    private function slugExists(string $slug, ?Property $ignore = null): bool
    {
        return Property::query()
            ->where('slug', $slug)
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))
            ->exists();
    }

    private function imageUrl(string $path): string
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        return $disk->url($path);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'propertyTypes' => $this->propertyTypeOptions(),
            'operationTypes' => $this->operationTypeOptions(),
            'currencies' => Currency::query()->orderBy('code')->get(['code', 'name']),
            'propertyStatuses' => PropertyStatus::query()
                ->orderBy('name')
                ->get(['code', 'name', 'operation_type_code']),
            'propertyFeatures' => PropertyFeature::query()
                ->orderBy('name')
                ->get(['code', 'name', 'icon_code']),
        ];
    }

    /**
     * @return Collection<int, PropertyType>
     */
    private function propertyTypeOptions(): Collection
    {
        return PropertyType::query()->orderBy('name')->get(['code', 'name']);
    }

    /**
     * @return Collection<int, OperationType>
     */
    private function operationTypeOptions(): Collection
    {
        return OperationType::query()->orderBy('name')->get(['code', 'name']);
    }
}
