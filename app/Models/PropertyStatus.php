<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'operation_type_code'])]
class PropertyStatus extends Model
{
    /**
     * Status codes that hide the property from the public site.
     *
     * @var list<string>
     */
    public const HIDDEN_CODES = ['vendido', 'alquilado'];

    /**
     * @return list<string>
     */
    public static function hiddenCodes(): array
    {
        return self::HIDDEN_CODES;
    }

    /**
     * @return BelongsTo<OperationType, $this>
     */
    public function operationType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'operation_type_code', 'code');
    }

    /**
     * @return HasMany<Property, $this>
     */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'status_code', 'code');
    }
}
