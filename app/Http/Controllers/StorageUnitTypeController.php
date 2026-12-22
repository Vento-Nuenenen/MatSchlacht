<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStorageUnitTypeRequest;
use App\Http\Requests\UpdateStorageUnitTypeRequest;
use App\Models\StorageUnitType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StorageUnitTypeController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(StorageUnitType::class, 'storage_unit_type');
    }

    public function index(): View
    {
        $storageUnitTypes = StorageUnitType::query()->orderBy('name')->get();

        return view('storage-unit-types.index', compact('storageUnitTypes'));
    }

    public function create(): View
    {
        return view('storage-unit-types.create', ['storageUnitType' => new StorageUnitType]);
    }

    public function store(StoreStorageUnitTypeRequest $request): RedirectResponse
    {
        StorageUnitType::create($request->validated());

        return redirect()->route('storage-unit-types.index')->with('success', __('Der Lagerplatztyp wurde erstellt.'));
    }

    public function edit(StorageUnitType $storageUnitType): View
    {
        return view('storage-unit-types.edit', compact('storageUnitType'));
    }

    public function update(UpdateStorageUnitTypeRequest $request, StorageUnitType $storageUnitType): RedirectResponse
    {
        $storageUnitType->update($request->validated());

        return redirect()->route('storage-unit-types.index')->with('success', __('Der Lagerplatztyp wurde aktualisiert.'));
    }

    public function destroy(StorageUnitType $storageUnitType): RedirectResponse
    {
        if ($storageUnitType->storageUnits()->exists()) {
            return back()->with('error', __('Der Lagerplatztyp «:name» wird noch verwendet und kann nicht gelöscht werden.', ['name' => $storageUnitType->name]));
        }

        $storageUnitType->delete();

        return redirect()->route('storage-unit-types.index')->with('success', __('Der Lagerplatztyp wurde gelöscht.'));
    }
}