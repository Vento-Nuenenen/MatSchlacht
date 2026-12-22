@extends('layouts.app')

@section('content')
    <div class="container-fluid px-3 px-sm-4 px-xxl-5 app-container">
        <h2 class="mb-3">{{ __('Lagerplatztyp bearbeiten') }}</h2>
        <form method="POST" action="{{ route('storage-unit-types.update', $storageUnitType) }}">
            @method('PUT')
            @include('storage-unit-types.form', ['buttonText' => __('Speichern')])
        </form>
    </div>
@endsection