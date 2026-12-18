@extends('layouts.app')

@section('title', 'Tambah Portofolio')

@section('content')
<div class="mb-6">
    <nav class="text-xs text-brown-light mb-1">
        <a href="{{ route('portfolios.index') }}" class="hover:underline">Manajemen Portofolio</a> /
        <span class="text-brown font-medium">Tambah Portofolio</span>
    </nav>
    <h1 class="page-title">Tambah Portofolio Baru</h1>
    <p class="page-subtitle">Unggah karya pernikahan STARLA untuk dikurasi dan ditampilkan pada galeri pelanggan.</p>
</div>

<form method="POST" action="{{ route('portfolios.store') }}" enctype="multipart/form-data">
    @csrf
    @include('portfolios._form')
</form>
@endsection
