<?php

namespace App\Http\Controllers;

use App\Http\Requests\PropertyFeatureRequest;
use App\Models\PropertyFeature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PropertyFeatureController extends Controller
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

        $propertyFeatures = PropertyFeature::query()
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('PropertyFeature/Index', [
            'propertyFeatures' => $propertyFeatures,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
            'icons' => $this->iconOptions(),
        ]);
    }

    public function store(PropertyFeatureRequest $request): RedirectResponse
    {
        $name = $request->validated('name');
        $code = Str::slug($name);

        if ($code === '' || PropertyFeature::query()->where('code', $code)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'El nombre ingresado genera un código que ya está en uso.',
            ]);
        }

        PropertyFeature::create([
            'name' => $name,
            'code' => $code,
            'icon_code' => $request->validated('icon_code'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Característica creada correctamente.']);

        return to_route('propertyFeatures.index');
    }

    public function update(PropertyFeatureRequest $request, PropertyFeature $propertyFeature): RedirectResponse
    {
        $propertyFeature->update([
            'name' => $request->validated('name'),
            'icon_code' => $request->validated('icon_code'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Característica actualizada correctamente.']);

        return to_route('propertyFeatures.index');
    }

    public function destroy(PropertyFeature $propertyFeature): RedirectResponse
    {
        if ($propertyFeature->isInUse()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se puede eliminar la característica porque está asignada a uno o más inmuebles.',
            ]);

            return to_route('propertyFeatures.index');
        }

        $propertyFeature->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Característica eliminada correctamente.']);

        return to_route('propertyFeatures.index');
    }

    /**
     * Icons offered by the panel picker.
     *
     * @return list<array{name: string, label: string}>
     */
    private function iconOptions(): array
    {
        $options = [];

        foreach (config('feature-icons') as $name => $label) {
            $options[] = ['name' => $name, 'label' => $label];
        }

        return $options;
    }
}
