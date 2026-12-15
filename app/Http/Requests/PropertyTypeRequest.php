<?php

namespace App\Http\Requests;

use App\Models\PropertyType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyTypeRequest extends FormRequest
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
        /** @var PropertyType|null $propertyType */
        $propertyType = $this->route('propertyType');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('property_types', 'name')->ignore($propertyType),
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
            'name.unique' => 'Ya existe un tipo de inmueble con ese nombre.',
        ];
    }
}
