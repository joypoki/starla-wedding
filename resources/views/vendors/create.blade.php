@extends('layouts.app')

@section('title', 'Tambah Vendor')

@section('content')
<div class="mb-6">
    <nav class="text-xs text-brown-light mb-1">
        <a href="{{ route('vendors.index') }}" class="hover:underline">Manajemen Vendor</a> /
        <span class="text-brown font-medium">Tambah Vendor</span>
    </nav>
    <h1 class="page-title">Tambah Vendor Baru</h1>
    <p class="page-subtitle">Daftarkan partner vendor baru beserta kategori layanan dan pengaturan privasi kontak.</p>
</div>

<form method="POST" action="{{ route('vendors.store') }}" enctype="multipart/form-data">
    @csrf
    @include('vendors._form')
</form>
@endsection
