<?php

namespace App\Http\Requests;

use App\Models\StorageUnitType;

class UpdateStorageUnitTypeRequest extends StoreStorageUnitTypeRequest
{
    protected function ignoredStorageUnitTypeId(): ?int
    {
        /** @var StorageUnitType $storageUnitType */
        $storageUnitType = $this->route('storage_unit_type');

        return $storageUnitType->id;
    }
}