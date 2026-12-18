@extends('layouts.app')

@section('title', 'Detail Pengguna')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="page-title">Detail Pengguna</h1>
        <p class="page-subtitle">Informasi akun {{ $user->name }}.</p>
    </div>
    <a href="{{ route('users.index') }}" class="btn-secondary">Kembali</a>
</div>

<div class="card max-w-2xl space-y-3 text-sm">
    <div><span class="font-semibold">Nama:</span> {{ $user->name }}</div>
    <div><span class="font-semibold">Email:</span> {{ $user->email }}</div>
    <div><span class="font-semibold">Telepon:</span> {{ $user->phone ?? '—' }}</div>
    <div><span class="font-semibold">Role:</span> {{ $user->role?->name ?? '—' }}</div>
    <div><span class="font-semibold">Status:</span> {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</div>
</div>
@endsection
