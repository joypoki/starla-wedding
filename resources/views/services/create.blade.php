@extends('layouts.app')

@section('title', 'Tambah Layanan Wedding')

@section('content')
<div class="mb-6">
    <nav class="text-xs text-brown-light mb-1">
        <a href="{{ route('services.index') }}" class="hover:underline">Layanan</a> /
        <span class="text-brown font-medium">Tambah Layanan</span>
    </nav>
    <h1 class="page-title">Tambah Layanan Wedding</h1>
    <p class="page-subtitle">Tambahkan layanan baru yang dapat digabungkan ke paket wedding.</p>
</div>

<form method="POST" action="{{ route('services.store') }}" enctype="multipart/form-data">
    @csrf
    @include('services._form')
</form>
@endsection
