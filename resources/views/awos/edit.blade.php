@extends('layouts.app')
@section('title', 'Edit Data AWOS')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <a href="{{ route('app.weather.awos') }}" class="text-xs font-semibold text-sky-600 dark:text-sky-400 hover:underline">
            &larr; Kembali ke Data AWOS
        </a>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white mt-1">
            Edit Pengamatan AWOS ({{ $station['icao'] }} / WMO {{ $station['wmo_id'] }})
        </h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
            Perbarui hasil observasi sensor AWOS dalam satuan standar penerbangan (knot, hPa, °C).
        </p>
    </div>

    <form method="POST" action="{{ route('app.weather.awos.update', $awos) }}">
        @csrf
        @method('PUT')
        @include('awos.partials.form', ['isEdit' => true])
    </form>
</div>
@endsection