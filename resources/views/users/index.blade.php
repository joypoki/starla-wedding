@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="page-title">Manajemen Pengguna</h1>
        <p class="page-subtitle">Kelola akun pengguna dan peran akses sistem.</p>
    </div>
    @can('create', \App\Models\User::class)
        <a href="{{ route('users.create') }}" class="btn-primary">Tambah Pengguna</a>
    @endcan
</div>

@if (session('status'))
    <div class="mb-6 rounded-lg border border-champagne bg-champagne-50 px-4 py-3 text-sm text-brown">
        {{ session('status') }}
    </div>
@endif

<div class="card mb-6">
    <form method="GET" action="{{ route('users.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-4">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau email..." class="form-input">
        <select name="role" class="form-input">
            <option value="">Semua Role</option>
            @foreach ($roles as $r)
                <option value="{{ $r->slug }}" @selected($role === $r->slug)>{{ $r->name }}</option>
            @endforeach
        </select>
        <select name="status" class="form-input">
            <option value="">Semua Status</option>
            <option value="active" @selected($status === 'active')>Aktif</option>
            <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
        </select>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary flex-1">Filter</button>
            <a href="{{ route('users.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full">
        <thead>
            <tr>
                <th>Nama</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $item)
                <tr>
                    <td class="font-medium">{{ $item->name }}</td>
                    <td>{{ $item->email }}</td>
                    <td><span class="badge badge-gold">{{ $item->role?->name }}</span></td>
                    <td>
                        @if ($item->is_active)
                            <span class="badge badge-success">Aktif</span>
                        @else
                            <span class="badge badge-danger">Nonaktif</span>
                        @endif
                    </td>
                    <td class="flex items-center gap-2">
                        @can('view', $item)
                            <a href="{{ route('users.show', $item) }}" class="text-sm text-gold-dark hover:underline">Detail</a>
                        @endcan
                        @can('update', $item)
                            <a href="{{ route('users.edit', $item) }}" class="text-sm text-brown hover:underline">Edit</a>
                        @endcan
                        @can('delete', $item)
                            <form method="POST" action="{{ route('users.destroy', $item) }}" onsubmit="return confirm('Hapus pengguna ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm text-red-600 hover:underline">Hapus</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-brown-light">Belum ada data pengguna.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $users->links() }}
</div>
@endsection
