@extends('layouts.app')
@section('title', 'Input Data AWS Maritim')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <a href="{{ route('app.weather.aws-maritim') }}" class="text-xs font-semibold text-sky-600 dark:text-sky-400 hover:underline">
            &larr; Kembali ke Data AWS Maritim
        </a>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white mt-1">
            Input Pengamatan AWS Maritim (WMO {{ $station['wmo_id'] }})
        </h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
            Masukkan hasil observasi sensor meteorologi dan oseanografi maritim dalam waktu UTC.
        </p>
    </div>

    <form method="POST" action="{{ route('app.weather.aws-maritim.store') }}">
        @csrf
        @include('aws-maritim.partials.form', ['isEdit' => false])
    </form>
</div>
@endsection