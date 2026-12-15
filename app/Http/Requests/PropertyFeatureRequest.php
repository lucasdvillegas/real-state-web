<?php

namespace App\Http\Requests;

use App\Models\PropertyFeature;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyFeatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        /** @var PropertyFeature|null $propertyFeature */
        $propertyFeature = $this->route('propertyFeature');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('property_features', 'name')->ignore($propertyFeature),
            ],
            'icon_code' => [
                'nullable',
                'string',
                Rule::in(array_keys(config('feature-icons'))),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'name.string' => 'El nombre debe ser un texto válido.',
            'name.max' => 'El nombre no puede superar los 255 caracteres.',
            'name.unique' => 'Ya existe una característica con ese nombre.',
            'icon_code.string' => 'El ícono debe ser un texto válido.',
            'icon_code.in' => 'Seleccioná un ícono válido.',
        ];
    }
}
