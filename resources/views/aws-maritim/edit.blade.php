@extends('layouts.app')
@section('title', 'Edit Data AWS Maritim')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <a href="{{ route('app.weather.aws-maritim') }}" class="text-xs font-semibold text-sky-600 dark:text-sky-400 hover:underline">
            &larr; Kembali ke Data AWS Maritim
        </a>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white mt-1">
            Edit Pengamatan AWS Maritim — {{ $maritim->waktu?->copy()->timezone('UTC')->format('Y-m-d H:i') }} UTC
        </h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
            Perbarui parameter sensor AWS Maritim (ID {{ $maritim->idaws }}).
        </p>
    </div>

    <form method="POST" action="{{ route('app.weather.aws-maritim.update', $maritim) }}">
        @csrf
        @method('PUT')
        @include('aws-maritim.partials.form', ['isEdit' => true])
    </form>
</div>
@endsection
