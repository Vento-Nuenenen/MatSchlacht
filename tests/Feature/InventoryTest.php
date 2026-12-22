<?php

use App\Models\Item;
use App\Models\ItemStock;
use App\Models\StorageUnit;
use App\Models\User;
use App\Services\ComponentManager;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    app(ComponentManager::class)->update(['storage' => ['enabled' => true, 'settings' => []]]);

    $this->materialwart = User::factory()->create();
    $this->materialwart->assignRole('Materialwart');

    $this->leader = User::factory()->create();
    $this->leader->assignRole('Wolfsstufe');
});

test('the inventory is available when storage is disabled for material without storage stocks', function () {
    app(ComponentManager::class)->update(['storage' => ['enabled' => false, 'settings' => []]]);
    $item = Item::factory()->create(['name' => 'Zelt', 'stock' => 8]);

    $this->actingAs($this->materialwart)
        ->get(route('inventory.index'))
        ->assertSuccessful()
        ->assertSee('Zelt');

    $this->actingAs($this->materialwart)
        ->get(route('inventory.show', $item))
        ->assertSuccessful()
        ->assertSee('value="8"', false);
});

test('the inventory escapes material and storage unit names', function () {
    $itemName = 'Zelt <script>alert("xss")</script>';
    $storageUnitName = 'Kiste <script>alert("xss")</script>';
    $item = Item::factory()->create(['name' => $itemName, 'stock' => 1]);
    $bin = StorageUnit::factory()->bin()->create(['name' => $storageUnitName]);
    ItemStock::create(['storage_unit_id' => $bin->id, 'item_id' => $item->id, 'quantity' => 1]);

    $this->actingAs($this->materialwart)
        ->get(route('inventory.index'))
        ->assertSuccessful()
        ->assertSee($itemName)
        ->assertDontSee('<script>alert("xss")</script>', false);

    $this->actingAs($this->materialwart)
        ->get(route('inventory.show', $item))
        ->assertSuccessful()
        ->assertSee($itemName)
        ->assertSee($storageUnitName)
        ->assertDontSee('<script>alert("xss")</script>', false);
});

test('a material without storage stocks can be counted manually', function () {
    $item = Item::factory()->create(['stock' => 8]);

    $this->actingAs($this->materialwart)
        ->followingRedirects()
        ->post(route('inventory.store', $item), [
            'count_type' => 'manual',
            'expected_stock' => 8,
            'quantity' => 6,
        ])
        ->assertSuccessful()
        ->assertSee('Differenz: -2');

    $this->assertDatabaseHas('items', ['id' => $item->id, 'stock' => 6]);
});

test('storage inventory counts every bin and allows a bin to be counted as empty', function () {
    $item = Item::factory()->create(['stock' => 10]);
    $firstBin = StorageUnit::factory()->bin()->create();
    $secondBin = StorageUnit::factory()->bin()->create();
    $firstStock = ItemStock::create(['storage_unit_id' => $firstBin->id, 'item_id' => $item->id, 'quantity' => 4]);
    $secondStock = ItemStock::create(['storage_unit_id' => $secondBin->id, 'item_id' => $item->id, 'quantity' => 6]);

    $this->actingAs($this->materialwart)
        ->followingRedirects()
        ->post(route('inventory.store', $item), [
            'count_type' => 'storage',
            'expected_stock' => 10,
            'expected_stocks' => [$firstBin->id => 4, $secondBin->id => 6],
            'quantities' => [$firstBin->id => 0, $secondBin->id => 3],
        ])
        ->assertSuccessful()
        ->assertSee('Differenz: -7');

    $this->assertDatabaseHas('item_stocks', ['id' => $firstStock->id, 'quantity' => 0]);
    $this->assertDatabaseHas('item_stocks', ['id' => $secondStock->id, 'quantity' => 3]);
    $this->assertDatabaseHas('items', ['id' => $item->id, 'stock' => 3]);
});

test('an inventory count is rejected when a bin count is omitted', function () {
    $item = Item::factory()->create(['stock' => 10]);
    $firstBin = StorageUnit::factory()->bin()->create();
    $secondBin = StorageUnit::factory()->bin()->create();
    ItemStock::create(['storage_unit_id' => $firstBin->id, 'item_id' => $item->id, 'quantity' => 4]);
    ItemStock::create(['storage_unit_id' => $secondBin->id, 'item_id' => $item->id, 'quantity' => 6]);

    $this->actingAs($this->materialwart)
        ->post(route('inventory.store', $item), [
            'count_type' => 'storage',
            'expected_stock' => 10,
            'expected_stocks' => [$firstBin->id => 4, $secondBin->id => 6],
            'quantities' => [$firstBin->id => 2],
        ])
        ->assertRedirect(route('inventory.show', $item))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('item_stocks', ['storage_unit_id' => $firstBin->id, 'quantity' => 4]);
    $this->assertDatabaseHas('item_stocks', ['storage_unit_id' => $secondBin->id, 'quantity' => 6]);
    $this->assertDatabaseHas('items', ['id' => $item->id, 'stock' => 10]);
});

test('invalid bin quantities are rejected', function (mixed $quantity) {
    $item = Item::factory()->create(['stock' => 4]);
    $bin = StorageUnit::factory()->bin()->create();
    $stock = ItemStock::create(['storage_unit_id' => $bin->id, 'item_id' => $item->id, 'quantity' => 4]);

    $this->actingAs($this->materialwart)
        ->post(route('inventory.store', $item), [
            'count_type' => 'storage',
            'expected_stock' => 4,
            'expected_stocks' => [$bin->id => 4],
            'quantities' => [$bin->id => $quantity],
        ])
        ->assertSessionHasErrors('quantities.'.$bin->id);

    $this->assertDatabaseHas('item_stocks', ['id' => $stock->id, 'quantity' => 4]);
    $this->assertDatabaseHas('items', ['id' => $item->id, 'stock' => 4]);
})->with([
    'negative quantity' => [-1],
    'quantity above the maximum' => [1000000],
    'non-integer quantity' => ['not-a-number'],
]);

test('a stale material count is not applied', function () {
    $item = Item::factory()->create(['stock' => 8]);

    $this->actingAs($this->materialwart)->get(route('inventory.show', $item))->assertSuccessful();
    $item->update(['stock' => 9]);

    $this->actingAs($this->materialwart)
        ->post(route('inventory.store', $item), [
            'count_type' => 'manual',
            'expected_stock' => 8,
            'quantity' => 6,
        ])
        ->assertRedirect(route('inventory.show', $item))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('items', ['id' => $item->id, 'stock' => 9]);
});

test('a removed bin is detected as a stale inventory snapshot', function () {
    $item = Item::factory()->create(['stock' => 4]);
    $bin = StorageUnit::factory()->bin()->create();
    $stock = ItemStock::create(['storage_unit_id' => $bin->id, 'item_id' => $item->id, 'quantity' => 4]);

    $this->actingAs($this->materialwart)->get(route('inventory.show', $item))->assertSuccessful();
    $stock->delete();

    $this->actingAs($this->materialwart)
        ->post(route('inventory.store', $item), [
            'count_type' => 'storage',
            'expected_stock' => 4,
            'expected_stocks' => [$bin->id => 4],
            'quantities' => [$bin->id => 2],
        ])
        ->assertRedirect(route('inventory.show', $item))
        ->assertSessionHas('error');

    $this->assertDatabaseMissing('item_stocks', ['id' => $stock->id]);
    $this->assertDatabaseHas('items', ['id' => $item->id, 'stock' => 0]);
});

test('a stale bin quantity prevents every inventory change', function () {
    $item = Item::factory()->create(['stock' => 10]);
    $firstBin = StorageUnit::factory()->bin()->create();
    $secondBin = StorageUnit::factory()->bin()->create();
    $firstStock = ItemStock::create(['storage_unit_id' => $firstBin->id, 'item_id' => $item->id, 'quantity' => 4]);
    $secondStock = ItemStock::create(['storage_unit_id' => $secondBin->id, 'item_id' => $item->id, 'quantity' => 6]);

    $this->actingAs($this->materialwart)->get(route('inventory.show', $item))->assertSuccessful();
    $secondStock->update(['quantity' => 7]);
    $item->update(['stock' => 10]);

    $this->actingAs($this->materialwart)
        ->post(route('inventory.store', $item), [
            'count_type' => 'storage',
            'expected_stock' => 10,
            'expected_stocks' => [$firstBin->id => 4, $secondBin->id => 6],
            'quantities' => [$firstBin->id => 2, $secondBin->id => 5],
        ])
        ->assertRedirect(route('inventory.show', $item))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('item_stocks', ['id' => $firstStock->id, 'quantity' => 4]);
    $this->assertDatabaseHas('item_stocks', ['id' => $secondStock->id, 'quantity' => 7]);
    $this->assertDatabaseHas('items', ['id' => $item->id, 'stock' => 10]);
});

test('inventory cannot change existing bin stocks while storage is disabled', function () {
    $item = Item::factory()->create(['stock' => 4]);
    $bin = StorageUnit::factory()->bin()->create();
    $stock = ItemStock::create(['storage_unit_id' => $bin->id, 'item_id' => $item->id, 'quantity' => 4]);
    app(ComponentManager::class)->update(['storage' => ['enabled' => false, 'settings' => []]]);

    $this->actingAs($this->materialwart)
        ->get(route('inventory.show', $item))
        ->assertSuccessful()
        ->assertSee('Die Inventur ist erst möglich');

    $this->actingAs($this->materialwart)
        ->post(route('inventory.store', $item), [
            'count_type' => 'storage',
            'expected_stock' => 4,
            'expected_stocks' => [$bin->id => 4],
            'quantities' => [$bin->id => 1],
        ])
        ->assertRedirect(route('inventory.show', $item))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('item_stocks', ['id' => $stock->id, 'quantity' => 4]);
    $this->assertDatabaseHas('items', ['id' => $item->id, 'stock' => 4]);
});

test('users without item or storage edit permissions cannot apply inventory counts', function () {
    $manualItem = Item::factory()->create(['stock' => 8]);
    $storedItem = Item::factory()->create(['stock' => 4]);
    $bin = StorageUnit::factory()->bin()->create();
    $stock = ItemStock::create(['storage_unit_id' => $bin->id, 'item_id' => $storedItem->id, 'quantity' => 4]);

    $this->actingAs($this->leader)
        ->post(route('inventory.store', $manualItem), [
            'count_type' => 'manual',
            'expected_stock' => 8,
            'quantity' => 6,
        ])
        ->assertForbidden();

    $this->actingAs($this->leader)
        ->post(route('inventory.store', $storedItem), [
            'count_type' => 'storage',
            'expected_stock' => 4,
            'expected_stocks' => [$bin->id => 4],
            'quantities' => [$bin->id => 2],
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('items', ['id' => $manualItem->id, 'stock' => 8]);
    $this->assertDatabaseHas('items', ['id' => $storedItem->id, 'stock' => 4]);
    $this->assertDatabaseHas('item_stocks', ['id' => $stock->id, 'quantity' => 4]);
});