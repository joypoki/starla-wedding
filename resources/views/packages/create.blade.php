@extends('layouts.app')

@section('title', 'Tambah Paket Wedding')

@section('content')
<div class="mb-6">
    <nav class="text-xs text-brown-light mb-1">
        <a href="{{ route('packages.index') }}" class="hover:underline">Paket Wedding</a> /
        <span class="text-brown font-medium">Tambah Paket</span>
    </nav>
    <h1 class="page-title">Tambah Paket Wedding</h1>
    <p class="page-subtitle">Buat paket wedding baru dan tentukan layanan yang disertakan.</p>
</div>

<form method="POST" action="{{ route('packages.store') }}" enctype="multipart/form-data">
    @csrf
    @include('packages._form')
</form>
@endsection
