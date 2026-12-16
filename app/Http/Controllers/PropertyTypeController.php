<?php

namespace App\Http\Controllers;

use App\Http\Requests\PropertyTypeRequest;
use App\Models\PropertyType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PropertyTypeController extends Controller
{
    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [10, 15, 20];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = (int) $request->query('per_page', 10);

        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 10;
        }

        $propertyTypes = PropertyType::query()
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('PropertyType/Index', [
            'propertyTypes' => $propertyTypes,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(PropertyTypeRequest $request): RedirectResponse
    {
        $name = $request->validated('name');
        $code = Str::slug($name);

        if ($code === '' || PropertyType::query()->where('code', $code)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'El nombre ingresado genera un código que ya está en uso.',
            ]);
        }

        PropertyType::create([
            'name' => $name,
            'code' => $code,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tipo de inmueble creado correctamente.']);

        return to_route('propertyTypes.index');
    }

    public function update(PropertyTypeRequest $request, PropertyType $propertyType): RedirectResponse
    {
        $propertyType->update([
            'name' => $request->validated('name'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tipo de inmueble actualizado correctamente.']);

        return to_route('propertyTypes.index');
    }

    public function destroy(PropertyType $propertyType): RedirectResponse
    {
        if ($propertyType->isInUse()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se puede eliminar el tipo de inmueble porque está asignado a uno o más inmuebles.',
            ]);

            return to_route('propertyTypes.index');
        }

        $propertyType->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tipo de inmueble eliminado correctamente.']);

        return to_route('propertyTypes.index');
    }
}
