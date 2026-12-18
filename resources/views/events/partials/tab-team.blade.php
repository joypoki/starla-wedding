<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 card">
        <h2 class="font-display text-lg font-semibold text-brown mb-4">Tim & Wedding Planner Ditugaskan</h2>

        <div class="overflow-x-auto">
            <table class="table-luxury w-full">
                <thead>
                    <tr>
                        <th>Nama Staf</th>
                        <th>Role</th>
                        <th>Peran Penugasan</th>
                        <th>Status</th>
                        @can('manageTeam', $event)
                            <th>Aksi</th>
                        @endcan
                    </tr>
                </thead>
                <tbody>
                    @forelse ($event->eventStaff as $member)
                        <tr>
                            <td class="font-medium text-brown">{{ $member->staff?->name ?? '—' }}</td>
                            <td><span class="badge badge-gold">{{ $member->staff?->role?->name ?? '—' }}</span></td>
                            <td>{{ $member->assignment ?: 'Koordinator' }}</td>
                            <td>{{ ucfirst($member->status) }}</td>
                            @can('manageTeam', $event)
                                <td>
                                    <div class="flex items-center gap-2">
                                        <form method="POST"
                                              action="{{ route('events.staff.remove', [$event, $member]) }}"
                                              onsubmit="return confirm('Lepas penugasan {{ addslashes($member->staff?->name ?? 'staf') }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-red-600 hover:underline">Lepas</button>
                                        </form>
                                    </div>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-brown-light">Belum ada Wedding Planner atau staf yang ditugaskan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('manageTeam', $event)
        <div class="card space-y-4 h-fit">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Tugaskan Staf / Planner</h2>
            <form method="POST" action="{{ route('events.staff.assign', $event) }}" class="space-y-4">
                @csrf
                <div>
                    <label for="staff_id" class="form-label">Pilih Staf / Wedding Planner</label>
                    <select id="staff_id" name="staff_id" class="form-input" required>
                        <option value="">-- Pilih Akun Staf --</option>
                        @foreach ($staffCandidates as $candidate)
                            <option value="{{ $candidate->id }}">{{ $candidate->name }} ({{ $candidate->role?->name }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="assignment" class="form-label">Peran Penugasan</label>
                    <input id="assignment" name="assignment" type="text" placeholder="Contoh: Lead Wedding Planner" class="form-input" required>
                </div>

                <div>
                    <label for="team_status" class="form-label">Status</label>
                    <select id="team_status" name="status" class="form-input">
                        <option value="assigned">Assigned</option>
                        <option value="active">Active</option>
                    </select>
                </div>

                <button type="submit" class="btn-primary w-full">Tambahkan ke Tim Event</button>
            </form>
        </div>
    @endcan
</div>
