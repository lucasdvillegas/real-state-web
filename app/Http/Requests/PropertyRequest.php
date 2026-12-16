<?php

namespace App\Http\Requests;

use App\Models\Property;
use App\Models\PropertyStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PropertyRequest extends FormRequest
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
        $property = $this->property();

        return [
            'title' => [
                'required',
                'string',
                'max:20',
                Rule::unique('properties', 'title')->ignore($property),
            ],
            'description' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:20'],
            'price' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'property_type_code' => ['required', 'string', 'exists:property_types,code'],
            'operation_type_code' => ['required', 'string', 'exists:operation_types,code'],
            'currency_code' => ['required', 'string', 'exists:currencies,code'],
            'status_code' => ['required', 'string', 'exists:property_statuses,code'],
            'features' => ['required', 'array', 'min:1'],
            'features.*.property_feature_code' => ['required', 'string', 'distinct', 'exists:property_features,code'],
            'features.*.value' => ['required', 'string', 'max:20'],
            'images' => $property
                ? ['nullable', 'array', 'max:10']
                : ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'new_image_alts' => ['nullable', 'array'],
            'new_image_alts.*' => ['nullable', 'string', 'max:20'],
            'existing_images' => ['nullable', 'array'],
            'existing_images.*.id' => ['required', 'integer', 'distinct', 'exists:property_images,id'],
            'existing_images.*.alt' => ['nullable', 'string', 'max:20'],
            'primary_existing_id' => ['nullable', 'integer'],
            'primary_new_index' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $operationTypeCode = (string) $this->input('operation_type_code');
            $statusCode = (string) $this->input('status_code');

            $statusMatchesOperation = PropertyStatus::query()
                ->where('code', $statusCode)
                ->where(function ($query) use ($operationTypeCode): void {
                    $query->whereNull('operation_type_code')
                        ->orWhere('operation_type_code', $operationTypeCode);
                })
                ->exists();

            if (! $statusMatchesOperation) {
                $validator->errors()->add('status_code', 'El estado seleccionado no corresponde al tipo de operación.');
            }

            $property = $this->property();
            $existingImages = $this->input('existing_images', []);
            $existingCount = is_array($existingImages) ? count($existingImages) : 0;
            $newImages = $this->file('images', []);
            $newCount = is_array($newImages) ? count($newImages) : 0;

            if ($existingCount + $newCount < 1) {
                $validator->errors()->add('images', 'Seleccioná al menos una imagen.');
            }

            if ($existingCount + $newCount > 10) {
                $validator->errors()->add('images', 'El inmueble puede tener hasta 10 imágenes.');
            }

            if ($property instanceof Property && $existingCount > 0) {
                $currentImageIds = $property->images()->pluck('id')->map(fn ($id) => (int) $id)->all();

                foreach ($existingImages as $existingImage) {
                    if (! in_array((int) ($existingImage['id'] ?? 0), $currentImageIds, true)) {
                        $validator->errors()->add('existing_images', 'Una de las imágenes seleccionadas no pertenece al inmueble.');

                        break;
                    }
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'El título es obligatorio.',
            'title.string' => 'El título debe ser un texto válido.',
            'title.max' => 'El título no puede superar los 20 caracteres.',
            'title.unique' => 'Ya existe un inmueble con ese título.',
            'description.required' => 'La descripción es obligatoria.',
            'description.string' => 'La descripción debe ser un texto válido.',
            'description.max' => 'La descripción no puede superar los 255 caracteres.',
            'address.required' => 'La dirección es obligatoria.',
            'address.string' => 'La dirección debe ser un texto válido.',
            'address.max' => 'La dirección no puede superar los 20 caracteres.',
            'price.required' => 'El precio es obligatorio.',
            'price.numeric' => 'El precio debe ser un número válido.',
            'price.gt' => 'El precio debe ser mayor a 0.',
            'price.regex' => 'El precio puede tener hasta 2 decimales.',
            'property_type_code.required' => 'Seleccioná un tipo de inmueble.',
            'property_type_code.exists' => 'El tipo de inmueble seleccionado no es válido.',
            'operation_type_code.required' => 'Seleccioná un tipo de operación.',
            'operation_type_code.exists' => 'El tipo de operación seleccionado no es válido.',
            'currency_code.required' => 'Seleccioná una moneda.',
            'currency_code.exists' => 'La moneda seleccionada no es válida.',
            'status_code.required' => 'Seleccioná un estado.',
            'status_code.exists' => 'El estado seleccionado no es válido.',
            'features.required' => 'Agregá al menos una característica.',
            'features.array' => 'Las características deben ser una lista válida.',
            'features.min' => 'Agregá al menos una característica.',
            'features.*.property_feature_code.required' => 'Seleccioná una característica.',
            'features.*.property_feature_code.distinct' => 'No se puede repetir la misma característica.',
            'features.*.property_feature_code.exists' => 'Una de las características seleccionadas no es válida.',
            'features.*.value.required' => 'El valor de la característica es obligatorio.',
            'features.*.value.max' => 'El valor de la característica no puede superar los 20 caracteres.',
            'images.required' => 'Seleccioná al menos una imagen.',
            'images.array' => 'Las imágenes deben ser una lista válida.',
            'images.min' => 'Seleccioná al menos una imagen.',
            'images.max' => 'El inmueble puede tener hasta 10 imágenes.',
            'images.*.required' => 'Seleccioná al menos una imagen.',
            'images.*.file' => 'Uno de los archivos no es válido.',
            'images.*.image' => 'Uno de los archivos no es una imagen válida.',
            'images.*.mimes' => 'Las imágenes deben ser jpg, jpeg, png o webp.',
            'images.*.max' => 'Cada imagen puede pesar hasta 2 MB.',
            'new_image_alts.*.max' => 'El texto alternativo no puede superar los 20 caracteres.',
            'existing_images.*.id.required' => 'Una de las imágenes seleccionadas no es válida.',
            'existing_images.*.id.exists' => 'Una de las imágenes seleccionadas no es válida.',
            'existing_images.*.alt.max' => 'El texto alternativo no puede superar los 20 caracteres.',
        ];
    }

    private function property(): ?Property
    {
        $property = $this->route('property');

        return $property instanceof Property ? $property : null;
    }
}
