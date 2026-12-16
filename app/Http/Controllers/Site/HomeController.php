<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyType;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Página de inicio pública: hero, secciones editoriales y últimas propiedades.
     */
    public function __invoke(): View
    {
        $properties = Property::query()
            ->publiclyVisible()
            ->with([
                'propertyType',
                'operationType',
                'propertyFeatures',
                'images' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id'),
            ])
            ->latest('id')
            ->take(6)
            ->get();

        return view('site.home', [
            'properties' => $properties,
            'propertiesCount' => Property::query()->publiclyVisible()->count(),
            'propertyTypesCount' => PropertyType::query()->count(),
        ]);
    }
}
