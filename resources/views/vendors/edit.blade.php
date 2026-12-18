@extends('layouts.app')

@section('title', 'Edit Vendor: ' . $vendor->name)

@section('content')
<div class="mb-6">
    <nav class="text-xs text-brown-light mb-1">
        <a href="{{ route('vendors.index') }}" class="hover:underline">Manajemen Vendor</a> /
        <a href="{{ route('vendors.show', $vendor) }}" class="hover:underline">{{ $vendor->name }}</a> /
        <span class="text-brown font-medium">Edit</span>
    </nav>
    <h1 class="page-title">Edit Vendor: {{ $vendor->name }}</h1>
    <p class="page-subtitle">Perbarui data partner vendor tanpa merusak catatan snapshot event historis.</p>
</div>

<form method="POST" action="{{ route('vendors.update', $vendor) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('vendors._form')
</form>
@endsection
