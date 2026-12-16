<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'code', 'icon_code'])]
class PropertyFeature extends Model
{
    /**
     * @return BelongsToMany<Property, $this, PropertyFeaturePivot, 'pivot'>
     */
    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(
            Property::class,
            'property_property_feature',
            'property_feature_code',
            'property_id',
            'code',
            'id',
        )->using(PropertyFeaturePivot::class)->withPivot('value');
    }

    public function isInUse(): bool
    {
        return $this->properties()->exists();
    }
}
