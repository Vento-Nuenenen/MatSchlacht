<?php

namespace App\Models;

use Database\Factories\StorageUnitTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 */
#[Fillable(['name'])]
class StorageUnitType extends Model
{
    /** @use HasFactory<StorageUnitTypeFactory> */
    use HasFactory;

    /**
     * @return HasMany<StorageUnit, $this>
     */
    public function storageUnits(): HasMany
    {
        return $this->hasMany(StorageUnit::class);
    }
}