<?php

namespace App\Http\Controllers;

use App\Http\Requests\InventoryCountRequest;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\StorageUnit;
use App\Services\ComponentManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function __construct(protected ComponentManager $components) { }

    public function index(): View
    {
        $this->authorize('viewAny', Item::class);

        $items = Item::query()
            ->with('itemGroup')
            ->orderBy('name')
            ->paginate(30);

        return view('inventory.index', compact('items'));
    }

    public function show(Item $item): View
    {
        $this->authorize('view', $item);

        $storageEnabled = $this->components->isEnabled('storage');
        $hasStorageStocks = $item->stocks()->exists();
        $storageInventory = $storageEnabled && $hasStorageStocks;
        $blocked = ! $storageEnabled && $hasStorageStocks;

        if ($storageInventory) {
            $item->load('stocks.storageUnit.'.StorageUnit::ANCESTORS);
        }

        $canCount = ! $blocked && auth()->user()->can($storageInventory ? 'edit storage' : 'edit items');

        return view('inventory.show', compact('item', 'storageInventory', 'blocked', 'canCount'));
    }

    public function store(InventoryCountRequest $request, Item $item): RedirectResponse
    {
        $data = $request->validated();

        /**
         * @var array{
         *     status: 'blocked'|'conflict'|'success',
         *     inventoryResult?: array{
         *         type: 'manual'|'storage',
         *         expected: int,
         *         counted: int,
         *         difference: int,
         *         locations?: array<int, array{name: string, expected: int, counted: int, difference: int}>
         *     }
         * } $result
         */
        $result = DB::transaction(function () use ($data, $item): array {
            $lockedItem = Item::query()->lockForUpdate()->findOrFail($item->id);
            $stocks = ItemStock::query()
                ->where('item_id', $lockedItem->id)
                ->with('storageUnit.'.StorageUnit::ANCESTORS)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $storageEnabled = $this->components->isEnabled('storage');

            if (! $storageEnabled && $stocks->isNotEmpty()) {
                return ['status' => 'blocked'];
            }

            if ($data['count_type'] === 'storage') {
                if ($stocks->isEmpty()) {
                    $this->authorize('edit storage');
                } else {
                    foreach ($stocks as $stock) {
                        $this->authorize('update', $stock->storageUnit);
                    }
                }
            } else {
                $this->authorize('update', $lockedItem);
            }

            $storageInventory = $storageEnabled && $stocks->isNotEmpty();

            if (($data['count_type'] === 'storage') !== $storageInventory) {
                return ['status' => 'conflict'];
            }

            $expectedStock = (int) $data['expected_stock'];

            if ($expectedStock !== (int) $lockedItem->stock) {
                return ['status' => 'conflict'];
            }

            if (! $storageInventory) {
                $countedStock = (int) $data['quantity'];
                $lockedItem->update(['stock' => $countedStock]);

                return [
                    'status' => 'success',
                    'inventoryResult' => [
                        'type' => 'manual',
                        'expected' => $expectedStock,
                        'counted' => $countedStock,
                        'difference' => $countedStock - $expectedStock,
                    ],
                ];
            }

            $expectedStocks = [];

            foreach ($data['expected_stocks'] as $storageUnitId => $quantity) {
                $expectedStocks[(int) $storageUnitId] = (int) $quantity;
            }

            $countedStocks = [];

            foreach ($data['quantities'] as $storageUnitId => $quantity) {
                $countedStocks[(int) $storageUnitId] = (int) $quantity;
            }

            $currentStorageUnitIds = $stocks
                ->pluck('storage_unit_id')
                ->map(fn (int|string $id): int => (int) $id)
                ->sort()
                ->values()
                ->all();
            $expectedStorageUnitIds = array_keys($expectedStocks);
            $countedStorageUnitIds = array_keys($countedStocks);
            sort($expectedStorageUnitIds, SORT_NUMERIC);
            sort($countedStorageUnitIds, SORT_NUMERIC);

            if (
                count($expectedStocks) !== $stocks->count()
                || count($countedStocks) !== $stocks->count()
                || $expectedStorageUnitIds !== $currentStorageUnitIds
                || $countedStorageUnitIds !== $currentStorageUnitIds
            ) {
                return ['status' => 'conflict'];
            }

            foreach ($stocks as $stock) {
                $storageUnitId = (int) $stock->storage_unit_id;

                if ($expectedStocks[$storageUnitId] !== (int) $stock->quantity) {
                    return ['status' => 'conflict'];
                }
            }

            $locations = [];

            foreach ($stocks as $stock) {
                $storageUnitId = (int) $stock->storage_unit_id;

                $countedQuantity = $countedStocks[$storageUnitId];
                $locations[] = [
                    'name' => $stock->storageUnit->path(),
                    'expected' => (int) $stock->quantity,
                    'counted' => $countedQuantity,
                    'difference' => $countedQuantity - (int) $stock->quantity,
                ];

                if ($countedQuantity !== (int) $stock->quantity) {
                    $stock->update(['quantity' => $countedQuantity]);
                }
            }

            $countedStock = array_sum($countedStocks);

            return [
                'status' => 'success',
                'inventoryResult' => [
                    'type' => 'storage',
                    'expected' => $expectedStock,
                    'counted' => $countedStock,
                    'difference' => $countedStock - $expectedStock,
                    'locations' => $locations,
                ],
            ];
        });

        if ($result['status'] === 'blocked') {
            return redirect()->route('inventory.show', $item)
                ->with('error', __('Die Inventur ist nicht möglich, solange Lagerbestände vorhanden sind und die Lagerhaltung deaktiviert ist.'));
        }

        if ($result['status'] === 'conflict') {
            return redirect()->route('inventory.show', $item)
                ->with('error', __('Der Bestand oder die Lagerplätze wurden inzwischen geändert. Bitte prüfe die aktuellen Werte und starte die Inventur erneut.'));
        }

        return redirect()->route('inventory.show', $item)
            ->with('success', __('Die Inventur wurde übernommen.'))
            ->with('inventoryResult', $result['inventoryResult']);
    }
}