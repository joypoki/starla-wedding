@extends('layouts.app')

@section('title', 'Edit Layanan Wedding')

@section('content')
<div class="mb-6">
    <nav class="text-xs text-brown-light mb-1">
        <a href="{{ route('services.index') }}" class="hover:underline">Layanan</a> /
        <span class="text-brown font-medium">Edit: {{ $service->name }}</span>
    </nav>
    <h1 class="page-title">Edit Layanan Wedding</h1>
    <p class="page-subtitle">Perbarui rincian, harga referensi, foto, dan status layanan.</p>
</div>

<form method="POST" action="{{ route('services.update', $service) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('services._form')
</form>
@endsection
