@extends('layouts.app')

@section('content')
    <div class="container-fluid px-3 px-sm-4 px-xxl-5 app-container">
        <div class="row justify-content-center">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="h5 mb-0">{{ __('Inventur') }}</span>
                        <a href="{{ route('items.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Zurück zum Material') }}</a>
                    </div>
                    <div class="card-body p-2 p-sm-3">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered table-striped align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Bezeichnung') }}</th>
                                        <th>{{ __('Materialgruppe') }}</th>
                                        <th class="text-center">{{ __('Sollbestand') }}</th>
                                        <th class="text-nowrap" style="width: 150px;">{{ __('Optionen') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($items as $item)
                                        <tr>
                                            <td class="fw-semibold">{{ $item->name }}</td>
                                            <td>{{ $item->itemGroup->name }}</td>
                                            <td class="text-center">{{ $item->stock }}</td>
                                            <td>
                                                <a href="{{ route('inventory.show', $item) }}" class="btn btn-primary btn-sm">{{ __('Zählen') }}</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">{{ __('Keine Materialien vorhanden.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $items->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection