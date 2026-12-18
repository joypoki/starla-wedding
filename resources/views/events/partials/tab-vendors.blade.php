<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 card">
        <h2 class="font-display text-lg font-semibold text-brown mb-4">Vendor yang Ditugaskan</h2>

        <div class="overflow-x-auto">
            <table class="table-luxury w-full">
                <thead>
                    <tr>
                        <th>Vendor</th>
                        <th>Kategori</th>
                        <th>Cakupan Layanan</th>
                        <th>Status</th>
                        @can('manageVendors', $event)
                            <th>Aksi</th>
                        @endcan
                    </tr>
                </thead>
                <tbody>
                    @forelse ($event->eventVendors as $ev)
                        <tr>
                            <td class="font-medium text-brown">{{ $ev->displayVendorName() }}</td>
                            <td>{{ $ev->displayVendorCategory() ?: '—' }}</td>
                            <td class="text-xs text-brown-light">{{ $ev->service_description ?: '—' }}</td>
                            <td><span class="badge badge-gold">{{ ucfirst($ev->status) }}</span></td>
                            @can('manageVendors', $event)
                                <td>
                                    <form method="POST" action="{{ route('events.vendors.remove', [$event, $ev]) }}" onsubmit="return confirm('Hapus penugasan vendor ini dari event?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-red-600 hover:underline">Lepas</button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-brown-light py-6">Belum ada vendor ditugaskan ke event ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('manageVendors', $event)
        <div class="card space-y-4 h-fit">
            <h2 class="font-display text-lg font-semibold text-brown border-b border-champagne/40 pb-2">Tugaskan Vendor</h2>
            @if ($vendorCandidates->isEmpty())
                <p class="text-sm text-brown-light">Belum ada data master vendor aktif.</p>
            @else
                <form method="POST" action="{{ route('events.vendors.assign', $event) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="vendor_id" class="form-label">Pilih Vendor</label>
                        <select id="vendor_id" name="vendor_id" class="form-input" required>
                            <option value="">-- Pilih Vendor --</option>
                            @foreach ($vendorCandidates as $v)
                                <option value="{{ $v->id }}">{{ $v->name }} @if($v->category)({{ $v->category }})@endif</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="service_description" class="form-label">Cakupan Layanan & Catatan</label>
                        <textarea id="service_description" name="service_description" rows="2" class="form-input"></textarea>
                    </div>
                    <div>
                        <label for="vendor_status" class="form-label">Status</label>
                        <select id="vendor_status" name="status" class="form-input">
                            <option value="assigned">Assigned</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary w-full">Tugaskan Vendor</button>
                </form>
            @endif
        </div>
    @endcan
</div>
