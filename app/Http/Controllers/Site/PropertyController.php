<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\OperationType;
use App\Models\Property;
use App\Models\PropertyType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    /**
     * Listado público de propiedades con filtros por operación y tipo.
     */
    public function index(Request $request): View
    {
        // Los filtros se resuelven contra la base por code: si llega un valor
        // desconocido o viejo en la query string, simplemente se ignora.
        $operationType = OperationType::where('code', $this->filter($request, 'operacion'))->first();
        $propertyType = PropertyType::where('code', $this->filter($request, 'tipo'))->first();

        $properties = Property::query()
            ->publiclyVisible()
            ->with([
                'propertyType',
                'operationType',
                'propertyFeatures',
                'images' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id'),
            ])
            ->when($operationType, fn ($query) => $query->where('operation_type_code', $operationType->code))
            ->when($propertyType, fn ($query) => $query->where('property_type_code', $propertyType->code))
            ->latest('id')
            ->paginate(9)
            ->withQueryString();

        // Los filtros reemplazan los resultados en el lugar, por lo que esas
        // requests solo necesitan el componente y no la página completa.
        if ($request->header('X-Partial') === 'listing') {
            return view('components.site.property-results', ['properties' => $properties]);
        }

        return view('site.properties.index', [
            'properties' => $properties,
            'operationTypes' => OperationType::orderBy('name')->get(['code', 'name']),
            'propertyTypes' => PropertyType::orderBy('name')->get(['code', 'name']),
            'filters' => [
                'operacion' => $operationType?->code,
                'tipo' => $propertyType?->code,
            ],
        ]);
    }

    /**
     * Detalle público de una propiedad.
     */
    public function show(Property $property): View
    {
        // Un inmueble vendido o alquilado no se muestra públicamente.
        abort_unless($property->isPubliclyVisible(), 404);

        $property->load([
            'propertyType',
            'operationType',
            'images' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id'),
            'propertyFeatures',
        ]);

        return view('site.properties.show', ['property' => $property]);
    }

    /**
     * Lee un filtro de la query string ignorando arrays y valores vacíos.
     */
    private function filter(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
