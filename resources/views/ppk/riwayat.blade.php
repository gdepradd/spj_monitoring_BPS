<x-app-layout title="Riwayat Proses PPK">

    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Riwayat Proses PPK</h2>
            <p class="mt-1 text-sm text-ui-muted">Seluruh pengajuan yang pernah Anda proses. Klik Detail untuk melihat riwayat lengkap dari verifikasi hingga pencairan.</p>
        </div>

        <form method="GET" action="{{ route('ppk.riwayat') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Cari no. pengajuan, BOS, pemohon..." class="w-64 rounded-lg border border-ui-border bg-ui-card px-3 py-1.5 text-sm text-ui-text focus:border-purple-500 focus:outline-none focus:ring-1 focus:ring-purple-500">
            <button type="submit" class="rounded-lg bg-purple-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-purple-700">Cari</button>
            @if(!empty($q))
                <a href="{{ route('ppk.riwayat') }}" class="rounded-lg border border-ui-border bg-ui-card px-3 py-1.5 text-xs font-semibold text-ui-muted hover:text-ui-text">Reset</a>
            @endif
        </form>
    </div>

    <div class="rounded-xl border border-ui-border bg-ui-card p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="border py-2 px-4">No. Pengajuan</th>
                        <th class="border py-2 px-4">Pemohon</th>
                        <th class="border py-2 px-4">No. SPP</th>
                        <th class="border py-2 px-4">Tanggal Diproses</th>
                        <th class="border py-2 px-4">Aksi / Status</th>
                        <th class="border py-2 px-4">Catatan</th>
                        <th class="border py-2 px-4">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayat as $item)
                        <tr>
                            <td class="border py-2 px-4">{{ $item->pengajuan->no_pengajuan ?? '-' }}</td>
                            <td class="border py-2 px-4">{{ $item->pengajuan->user->nama_lengkap ?? $item->pengajuan->user->name ?? '-' }}</td>
                            <td class="border py-2 px-4 text-sm">
                                {{ $item->pengajuan->no_spp ?? '-' }}
                                @if($item->pengajuan->tgl_spp)
                                    <span class="text-gray-500">({{ \Carbon\Carbon::parse($item->pengajuan->tgl_spp)->format('d M Y') }})</span>
                                @endif
                            </td>
                            <td class="border py-2 px-4">{{ $item->tanggal_proses ? \Carbon\Carbon::parse($item->tanggal_proses)->format('d M Y H:i') : '-' }}</td>
                            <td class="border py-2 px-4">
                                @if($item->id_status == 1)
                                    <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-bold">ACC</span>
                                @elseif($item->id_status == 2)
                                    <span class="bg-orange-100 text-orange-800 px-2 py-1 rounded text-xs font-bold">REVISI</span>
                                @else
                                    <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-xs font-bold">DITOLAK</span>
                                @endif
                            </td>
                            <td class="border py-2 px-4 text-sm">{{ $item->catatan ?? '-' }}</td>
                            <td class="border py-2 px-4">
                                @if($item->pengajuan)
                                    <a href="{{ route('riwayat.detail', $item->pengajuan->id_pengajuan) }}"
                                       class="inline-flex rounded-lg bg-purple-600 px-3 py-1 text-xs font-semibold text-white hover:bg-purple-700">
                                        Detail
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="border py-4 text-center text-gray-500">Belum ada riwayat proses.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $riwayat->links() }}
        </div>
    </div>
</x-app-layout>
