@extends('layouts.app')

@section('content')
    <div class="container-fluid px-3 px-sm-4 px-xxl-5 app-container">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-9">
                <div class="card shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="h5 mb-0">{{ __('Inventur: :name', ['name' => $item->name]) }}</span>
                        <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Zur Materialauswahl') }}</a>
                    </div>
                    <div class="card-body">
                        @if(session('inventoryResult'))
                            @php($inventoryResult = session('inventoryResult'))
                            <div class="alert alert-info" role="status">
                                <strong>{{ __('Gesamtbestand: :expected → :counted (Differenz: :difference)', [
                                    'expected' => $inventoryResult['expected'],
                                    'counted' => $inventoryResult['counted'],
                                    'difference' => ($inventoryResult['difference'] > 0 ? '+' : '').$inventoryResult['difference'],
                                ]) }}</strong>
                                @if($inventoryResult['type'] === 'storage')
                                    <ul class="mb-0 mt-2">
                                        @foreach($inventoryResult['locations'] as $location)
                                            <li>{{ $location['name'] }}: {{ $location['expected'] }} → {{ $location['counted'] }} ({{ $location['difference'] > 0 ? '+' : '' }}{{ $location['difference'] }})</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endif

                        @if($blocked)
                            <div class="alert alert-warning mb-0" role="alert">
                                {{ __('Für dieses Material bestehen Lagerplatzbestände. Die Inventur ist erst möglich, wenn die Lagerhaltung wieder aktiviert ist.') }}
                            </div>
                        @elseif($storageInventory)
                            <p class="mb-3">{{ __('Sollbestand: :stock', ['stock' => $item->stock]) }}</p>
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>{{ __('Lagerplatz') }}</th>
                                            <th class="text-center">{{ __('Sollmenge') }}</th>
                                            @if($canCount)
                                                <th>{{ __('Gezählte Menge') }}</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($item->stocks as $stock)
                                            <tr>
                                                <td>{{ $stock->storageUnit->path() }}</td>
                                                <td class="text-center">{{ $stock->quantity }}</td>
                                                @if($canCount)
                                                    <td>
                                                        <input form="inventory-form" type="number" class="form-control" name="quantities[{{ $stock->storage_unit_id }}]" value="{{ old('quantities.'.$stock->storage_unit_id, $stock->quantity) }}" min="0" max="999999" step="1" required>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="mb-3">{{ __('Sollbestand: :stock', ['stock' => $item->stock]) }}</p>
                            @if($canCount)
                                <div class="mb-3">
                                    <label for="quantity" class="form-label fw-semibold">{{ __('Gezählter Bestand') }}</label>
                                    <input form="inventory-form" type="number" class="form-control" id="quantity" name="quantity" value="{{ old('quantity', $item->stock) }}" min="0" step="1" required>
                                </div>
                            @endif
                        @endif

                        @if($canCount && ! $blocked)
                            <form id="inventory-form" method="POST" action="{{ route('inventory.store', $item) }}">
                                @csrf
                                <input type="hidden" name="count_type" value="{{ $storageInventory ? 'storage' : 'manual' }}">
                                <input type="hidden" name="expected_stock" value="{{ $item->stock }}">
                                @if($storageInventory)
                                    @foreach($item->stocks as $stock)
                                        <input type="hidden" name="expected_stocks[{{ $stock->storage_unit_id }}]" value="{{ $stock->quantity }}">
                                    @endforeach
                                @endif
                                <button type="submit" class="btn btn-primary">{{ __('Inventur übernehmen') }}</button>
                            </form>
                        @elseif(! $blocked)
                            <div class="alert alert-warning mb-0" role="alert">
                                {{ __('Du hast keine Berechtigung, diesen Bestand zu ändern.') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection