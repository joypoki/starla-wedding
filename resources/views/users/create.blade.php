@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
<div class="mb-6">
    <h1 class="page-title">Tambah Pengguna</h1>
    <p class="page-subtitle">Buat akun pengguna baru sesuai hak akses.</p>
</div>

<div class="card max-w-2xl">
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="form-label">Nama Lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" class="form-input" required>
        </div>

        <div>
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-input" required>
        </div>

        <div>
            <label for="phone" class="form-label">Nomor Telepon</label>
            <input id="phone" name="phone" type="text" value="{{ old('phone') }}" class="form-input">
        </div>

        <div>
            <label for="role_id" class="form-label">Role</label>
            <select id="role_id" name="role_id" class="form-input" required>
                <option value="">Pilih Role</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->id }}" @selected((int) old('role_id') === $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="password" class="form-label">Password</label>
            <input id="password" name="password" type="password" class="form-input" required>
        </div>

        <div>
            <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="form-input" required>
        </div>

        <div class="flex items-center gap-2">
            <input type="hidden" name="is_active" value="0">
            <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', true))>
            <label for="is_active" class="text-sm text-brown">Akun Aktif</label>
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn-primary">Simpan</button>
            <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
