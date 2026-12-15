<x-app-layout title="Log Aktivitas Admin">

    @php
        $adaFilter = collect($filter)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    @endphp

    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-status-neutral">Super Admin — Audit Tindakan</p>
            <h2 class="mt-1 text-2xl font-bold">Log Aktivitas Admin</h2>
            <p class="mt-1 text-sm text-ui-muted">
                Catatan penghapusan, pemulihan, dan penghapusan permanen otomatis (&gt;30 hari) terhadap data pengajuan.
            </p>
        </div>

        <a href="{{ route('admin.monitoring.terhapus') }}"
           class="rounded-lg border border-ui-border bg-ui-card px-4 py-2 text-sm font-medium hover:bg-ui-page">
            Lihat Pengajuan Terhapus
        </a>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.monitoring.admin-log') }}" class="mb-5 rounded-xl border border-ui-border bg-ui-card p-5">
        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label for="aksi" class="block text-xs font-medium uppercase text-ui-muted">Aksi</label>
                <select id="aksi" name="aksi" class="mt-1 block w-full rounded-lg border-ui-border text-sm shadow-sm focus:border-status-neutral focus:ring-status-neutral">
                    <option value="">Semua aksi</option>
                    @foreach($daftarAksi as $kode => $label)
                        <option value="{{ $kode }}" @selected(($filter['aksi'] ?? '') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="dari" class="block text-xs font-medium uppercase text-ui-muted">Dari Tanggal</label>
                <input type="date" id="dari" name="dari" value="{{ $filter['dari'] ?? '' }}"
                       class="mt-1 block w-full rounded-lg border-ui-border text-sm shadow-sm focus:border-status-neutral focus:ring-status-neutral">
            </div>

            <div>
                <label for="sampai" class="block text-xs font-medium uppercase text-ui-muted">Sampai Tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $filter['sampai'] ?? '' }}"
                       class="mt-1 block w-full rounded-lg border-ui-border text-sm shadow-sm focus:border-status-neutral focus:ring-status-neutral">
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-lg bg-status-neutral px-4 py-2 text-sm font-semibold text-ui-card hover:opacity-90">
                Terapkan Filter
            </button>

            @if($adaFilter)
                <a href="{{ route('admin.monitoring.admin-log') }}" class="rounded-lg border border-ui-border px-4 py-2 text-sm font-medium hover:bg-ui-page">
                    Reset
                </a>
            @endif

            <p class="ml-auto text-sm text-ui-muted">
                <strong class="text-ui-text">{{ $logs->total() }}</strong> catatan aktivitas
            </p>
        </div>
    </form>

    {{-- Tabel Log --}}
    <div class="overflow-hidden rounded-xl border border-ui-border bg-ui-card">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-ui-border text-sm">
                <thead class="bg-ui-page text-left text-ui-muted">
                    <tr>
                        <th class="px-4 py-3">Tanggal & Waktu</th>
                        <th class="px-4 py-3">Admin / Pelaku</th>
                        <th class="px-4 py-3">Aksi</th>
                        <th class="px-4 py-3">No. Pengajuan</th>
                        <th class="px-4 py-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ui-border">
                    @forelse($logs as $log)
                        @php
                            $badgeClass = match ($log->aksi) {
                                'HAPUS' => 'border-status-pending/30 bg-status-pending/10 text-status-pending',
                                'PULIHKAN' => 'border-status-approved/30 bg-status-approved/10 text-status-approved',
                                'HAPUS_PERMANEN' => 'border-status-rejected/30 bg-status-rejected/10 text-status-rejected',
                                default => 'border-ui-border bg-ui-page text-ui-muted',
                            };
                        @endphp
                        <tr class="hover:bg-ui-page">
                            <td class="whitespace-nowrap px-4 py-3 text-ui-muted">
                                {{ $log->created_at ? $log->created_at->translatedFormat('d M Y, H:i') : '-' }}
                            </td>
                            <td class="px-4 py-3 font-medium">
                                {{ $log->admin->nama_lengkap ?? 'Sistem (Otomatis)' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                    {{ $log->label_aksi }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-semibold">
                                {{ $log->no_pengajuan }}
                            </td>
                            <td class="px-4 py-3 text-ui-muted">
                                {{ $log->keterangan ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-ui-muted">
                                Belum ada catatan aktivitas penghapusan atau pemulihan oleh admin.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">{{ $logs->links() }}</div>

</x-app-layout>
