<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'slug',
    'description',
    'address',
    'price',
    'property_type_code',
    'operation_type_code',
    'currency_code',
    'status_code',
])]
class Property extends Model
{
    /**
     * Campos de properties que se completan desde el formulario.
     * El slug se calcula aparte en GeneratePropertySlug.
     *
     * @var list<string>
     */
    public const EDITABLE_FIELDS = [
        'title',
        'description',
        'address',
        'price',
        'property_type_code',
        'operation_type_code',
        'currency_code',
        'status_code',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    /**
     * Solo se muestran públicamente los inmuebles que no están vendidos ni alquilados.
     *
     * @param  Builder<Property>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->whereNotIn('status_code', PropertyStatus::hiddenCodes());
    }

    public function isPubliclyVisible(): bool
    {
        return ! in_array($this->status_code, PropertyStatus::hiddenCodes(), true);
    }

    /**
     * Precio formateado para mostrar en el sitio público: moneda + separador de miles.
     * Si el precio es entero no muestra decimales; si tiene centavos muestra 2.
     */
    public function formattedPrice(): string
    {
        $price = (float) $this->price;
        $decimals = floor($price) === $price ? 0 : 2;

        return $this->currency_code.' '.number_format($price, $decimals, ',', '.');
    }

    /**
     * @return BelongsTo<PropertyType, $this>
     */
    public function propertyType(): BelongsTo
    {
        return $this->belongsTo(PropertyType::class, 'property_type_code', 'code');
    }

    /**
     * @return BelongsTo<OperationType, $this>
     */
    public function operationType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'operation_type_code', 'code');
    }

    /**
     * @return BelongsTo<Currency, $this>
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    /**
     * @return BelongsTo<PropertyStatus, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(PropertyStatus::class, 'status_code', 'code');
    }

    /**
     * @return BelongsToMany<PropertyFeature, $this, PropertyFeaturePivot, 'pivot'>
     */
    public function propertyFeatures(): BelongsToMany
    {
        return $this->belongsToMany(
            PropertyFeature::class,
            'property_property_feature',
            'property_id',
            'property_feature_code',
            'id',
            'code',
        )->using(PropertyFeaturePivot::class)->withPivot('value');
    }

    /**
     * @return HasMany<PropertyImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class);
    }
}
