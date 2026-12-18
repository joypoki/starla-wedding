@extends('layouts.app')

@section('title', 'Laporan Aktivitas Sistem')

@section('content')
<div class="mb-6">
    <h1 class="page-title">{{ $isPlanner ? 'Riwayat Aktivitas Event Saya' : 'Laporan Aktivitas Sistem' }}</h1>
    <p class="page-subtitle">
        {{ $isPlanner
            ? 'Catatan aktivitas operasional pada event yang menjadi tanggung jawab Anda.'
            : 'Gabungan audit log sistem, histori perubahan booking, dan aktivitas operasional event.' }}
    </p>
</div>

<x-reports.nav />

<x-period-filter-bar
    :action="route('reports.activities')"
    :period="$period"
    :exportRoute="route('reports.export', array_merge(['type' => 'activities'], request()->query()))"
    :printRoute="route('reports.print', array_merge(['type' => 'activities'], request()->query()))">
    @if (! $isPlanner)
        <div>
            <label class="form-label text-xs">Pengguna (Aktor)</label>
            <select name="user_id" class="form-input text-sm">
                <option value="">Semua Pengguna</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="form-label text-xs">Role</label>
            <select name="role_id" class="form-input text-sm">
                <option value="">Semua Role</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->id }}" @selected((string) ($filters['role_id'] ?? '') === (string) $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="form-label text-xs">Modul / Sumber Aktivitas</label>
            <select name="module" class="form-input text-sm">
                <option value="">Semua Aktivitas</option>
                @foreach ($modules as $mod)
                    <option value="{{ $mod }}" @selected(($filters['module'] ?? '') === $mod)>{{ ucfirst(str_replace('_', ' ', $mod)) }}</option>
                @endforeach
            </select>
        </div>
    @endif
</x-period-filter-bar>

<div class="card overflow-x-auto p-0">
    <table class="table-luxury w-full min-w-[860px]">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Aktor</th>
                <th>Role</th>
                <th>Sumber Log</th>
                <th>Entitas</th>
                <th>Aktivitas</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($entries as $entry)
                <tr>
                    <td class="whitespace-nowrap text-xs">{{ $entry['timestamp']?->translatedFormat('d M Y H:i:s') }}</td>
                    <td class="font-medium text-brown text-xs">{{ $entry['actor'] }}</td>
                    <td class="text-xs text-brown-light">{{ $entry['role'] }}</td>
                    <td><span class="badge badge-gold">{{ $entry['source'] }}</span></td>
                    <td class="text-xs">{{ $entry['entity_type'] }}</td>
                    <td class="font-mono text-xs text-brown">{{ $entry['action'] }}</td>
                    <td class="text-xs text-brown-light">{{ $entry['description'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-brown-light">Belum ada log aktivitas yang sesuai filter.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
