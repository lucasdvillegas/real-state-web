<?php

namespace App\Http\Controllers;

use App\Http\Requests\OperationTypeRequest;
use App\Models\OperationType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OperationTypeController extends Controller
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

        $operationTypes = OperationType::query()
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('OperationType/Index', [
            'operationTypes' => $operationTypes,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(OperationTypeRequest $request): RedirectResponse
    {
        $name = $request->validated('name');
        $code = Str::slug($name);

        if ($code === '' || OperationType::query()->where('code', $code)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'El nombre ingresado genera un código que ya está en uso.',
            ]);
        }

        OperationType::create([
            'name' => $name,
            'code' => $code,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tipo de operación creado correctamente.']);

        return to_route('operationTypes.index');
    }

    public function update(OperationTypeRequest $request, OperationType $operationType): RedirectResponse
    {
        $operationType->update([
            'name' => $request->validated('name'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tipo de operación actualizado correctamente.']);

        return to_route('operationTypes.index');
    }

    public function destroy(OperationType $operationType): RedirectResponse
    {
        if ($operationType->isInUse()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se puede eliminar el tipo de operación porque está asignado a uno o más inmuebles.',
            ]);

            return to_route('operationTypes.index');
        }

        $operationType->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tipo de operación eliminado correctamente.']);

        return to_route('operationTypes.index');
    }
}
