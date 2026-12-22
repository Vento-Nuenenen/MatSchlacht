<?php

namespace App\Policies;

use App\Models\StorageUnitType;
use App\Models\User;

class StorageUnitTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view storage');
    }

    public function create(User $user): bool
    {
        return $user->can('create storage');
    }

    public function update(User $user, StorageUnitType $storageUnitType): bool
    {
        return $user->can('edit storage');
    }

    public function delete(User $user, StorageUnitType $storageUnitType): bool
    {
        return $user->can('delete storage');
    }
}