<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property int $property_id
 * @property string $property_feature_code
 * @property string $value
 */
class PropertyFeaturePivot extends Pivot
{
    protected $table = 'property_property_feature';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['property_id', 'property_feature_code', 'value'];
}
