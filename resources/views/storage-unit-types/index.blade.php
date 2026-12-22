@extends('layouts.app')

@section('content')
    <div class="container-fluid px-3 px-sm-4 px-xxl-5 app-container">
        <div class="row justify-content-center">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="h5 mb-0">{{ __('Lagerplatztypen') }}</span>
                        <div class="d-flex gap-2">
                            <a href="{{ route('storage-units.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Zurück zum Lager') }}</a>
                            @can('create', \App\Models\StorageUnitType::class)
                                <a href="{{ route('storage-unit-types.create') }}" class="btn btn-info btn-sm">
                                    <i class="fa fa-plus me-1"></i> {{ __('Neuer Typ') }}
                                </a>
                            @endcan
                        </div>
                    </div>
                    <div class="card-body p-0 p-sm-3">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered table-striped align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Bezeichnung') }}</th>
                                        <th class="text-nowrap" style="width: 180px;">{{ __('Optionen') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($storageUnitTypes as $storageUnitType)
                                        <tr>
                                            <td class="fw-semibold">{{ $storageUnitType->name }}</td>
                                            <td class="text-nowrap">
                                                <div class="d-flex gap-1 flex-wrap align-items-center">
                                                    @can('update', $storageUnitType)
                                                        <a href="{{ route('storage-unit-types.edit', $storageUnitType) }}" class="btn btn-warning btn-sm">{{ __('Bearbeiten') }}</a>
                                                    @endcan
                                                    @can('delete', $storageUnitType)
                                                        @include('components.delete', ['route' => 'storage-unit-types.destroy', 'id' => $storageUnitType->id])
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="text-center py-4 text-muted">{{ __('Noch keine Lagerplatztypen erfasst.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection