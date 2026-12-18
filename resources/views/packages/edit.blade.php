@extends('layouts.app')

@section('title', 'Edit Paket Wedding')

@section('content')
<div class="mb-6">
    <nav class="text-xs text-brown-light mb-1">
        <a href="{{ route('packages.index') }}" class="hover:underline">Paket Wedding</a> /
        <span class="text-brown font-medium">Edit: {{ $package->name }}</span>
    </nav>
    <h1 class="page-title">Edit Paket Wedding</h1>
    <p class="page-subtitle">Perbarui informasi paket, harga, status, dan layanan terkait.</p>
</div>

<form method="POST" action="{{ route('packages.update', $package) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('packages._form')
</form>
@endsection
