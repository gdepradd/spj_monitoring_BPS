<x-app-layout title="Pengajuan Terhapus">

    @php
        $rupiah = fn ($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
    @endphp

    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-status-neutral">Super Admin — Pemulihan Data</p>
            <h2 class="mt-1 text-2xl font-bold">Pengajuan Terhapus</h2>
            <p class="mt-1 text-sm text-ui-muted">
                Pengajuan yang dihapus dapat dipulihkan dalam <strong>30 hari</strong>. Jika melewati 30 hari tidak dipulihkan, data akan dihapus permanen secara otomatis.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.monitoring.admin-log') }}"
               class="rounded-lg border border-ui-border bg-ui-card px-4 py-2 text-sm font-medium hover:bg-ui-page">
                Log Aktivitas Admin
            </a>
            <a href="{{ route('admin.monitoring.pengajuan') }}"
               class="rounded-lg border border-ui-border bg-ui-card px-4 py-2 text-sm font-medium hover:bg-ui-page">
                &larr; Semua Pengajuan
            </a>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-ui-border bg-ui-card">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-ui-border text-sm">
                <thead class="bg-ui-page text-left text-ui-muted">
                    <tr>
                        <th class="px-4 py-3">No. Pengajuan</th>
                        <th class="px-4 py-3">Pemohon</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                        <th class="px-4 py-3">Dihapus Pada</th>
                        <th class="px-4 py-3">Batas Pemulihan</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ui-border">
                    @forelse($pengajuanTerhapus as $item)
                        @php
                            $batas = $item->deleted_at->copy()->addDays(30);
                            $sisaHari = max(0, now()->diffInDays($batas, false));
                        @endphp
                        <tr class="hover:bg-ui-page">
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $item->no_pengajuan }}</p>
                                <p class="mt-1 text-xs text-ui-muted">{{ $item->tim_pengaju ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p>{{ $item->user->nama_lengkap ?? '-' }}</p>
                                <p class="mt-1 text-xs text-ui-muted line-clamp-1">{{ $item->perihal ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3 text-right font-medium">{{ $rupiah($item->total_nominal) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-ui-muted">
                                {{ $item->deleted_at->translatedFormat('d M Y, H:i') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="inline-flex rounded-full border border-status-pending/30 bg-status-pending/10 px-2.5 py-0.5 text-xs font-semibold text-status-pending">
                                    Sisa {{ $sisaHari }} hari ({{ $batas->translatedFormat('d M Y') }})
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('admin.monitoring.restore', $item->id_pengajuan) }}"
                                      onsubmit="return confirm('Pulihkan pengajuan {{ $item->no_pengajuan }} kembali ke daftar aktif?');">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex rounded-lg border border-status-approved/30 bg-status-approved/10 px-3 py-1.5 text-xs font-semibold text-status-approved hover:bg-status-approved hover:text-white transition">
                                        Pulihkan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-ui-muted">
                                Tidak ada pengajuan di daftar terhapus.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">{{ $pengajuanTerhapus->links() }}</div>

</x-app-layout>
