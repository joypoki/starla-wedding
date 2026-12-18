@extends('layouts.app')

@section('title', 'Edit Portofolio: ' . $portfolio->title)

@section('content')
<div class="mb-6">
    <nav class="text-xs text-brown-light mb-1">
        <a href="{{ route('portfolios.index') }}" class="hover:underline">Manajemen Portofolio</a> /
        <a href="{{ route('portfolios.show', $portfolio) }}" class="hover:underline">{{ $portfolio->title }}</a> /
        <span class="text-brown font-medium">Edit</span>
    </nav>
    <h1 class="page-title">Edit Portofolio</h1>
    <p class="page-subtitle">Perbarui deskripsi, keterkaitan vendor, status publikasi, atau gambar karya.</p>
</div>

<form method="POST" action="{{ route('portfolios.update', $portfolio) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('portfolios._form')
</form>
@endsection
