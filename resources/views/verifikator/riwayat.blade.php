<x-app-layout title="Riwayat Verifikasi">
    @php
        $rupiah = fn ($val) => 'Rp ' . number_format((float) $val, 0, ',', '.');
    @endphp

    {{-- Header --}}
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-gray-900">
                Riwayat Keputusan Verifikasi
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Daftar pengajuan SPJ Tim yang pernah Anda periksa dan berikan keputusan (ACC, Revisi, atau Tolak).
            </p>
        </div>

        <a href="{{ route('verifikator.dashboard') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
            &larr; Kembali ke Dashboard
        </a>
    </div>

    {{-- Filter Tabs & Search --}}
    <div class="mb-6 flex flex-col gap-3 border-b border-gray-200 pb-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-2">
        {{-- Tab Semua --}}
        <a href="{{ route('verifikator.riwayat', array_filter(['q' => $q ?? null])) }}"
           class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ empty($status) ? 'bg-gray-900 text-white shadow-sm' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            <span>Semua Riwayat</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ empty($status) ? 'bg-gray-700 text-gray-200' : 'bg-gray-100 text-gray-600' }}">
                {{ $countSemua }}
            </span>
        </a>

        {{-- Tab ACC --}}
        <a href="{{ route('verifikator.riwayat', array_filter(['status' => 'acc', 'q' => $q ?? null])) }}"
           class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $status === 'acc' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white text-emerald-800 border border-emerald-200 hover:bg-emerald-50' }}">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>Disetujui (ACC)</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $status === 'acc' ? 'bg-emerald-700 text-emerald-100' : 'bg-emerald-100 text-emerald-800' }}">
                {{ $countAcc }}
            </span>
        </a>

        {{-- Tab Revisi --}}
        <a href="{{ route('verifikator.riwayat', array_filter(['status' => 'revisi', 'q' => $q ?? null])) }}"
           class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $status === 'revisi' ? 'bg-amber-500 text-white shadow-sm' : 'bg-white text-amber-800 border border-amber-200 hover:bg-amber-50' }}">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span>Diminta Revisi</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $status === 'revisi' ? 'bg-amber-600 text-amber-100' : 'bg-amber-100 text-amber-800' }}">
                {{ $countRevisi }}
            </span>
        </a>

        {{-- Tab Tolak --}}
        <a href="{{ route('verifikator.riwayat', array_filter(['status' => 'tolak', 'q' => $q ?? null])) }}"
           class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $status === 'tolak' ? 'bg-red-600 text-white shadow-sm' : 'bg-white text-red-800 border border-red-200 hover:bg-red-50' }}">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
            <span>Pengajuan Ditolak</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $status === 'tolak' ? 'bg-red-700 text-red-100' : 'bg-red-100 text-red-800' }}">
                {{ $countTolak }}
            </span>
        </a>
        </div>

        <form method="GET" action="{{ route('verifikator.riwayat') }}" class="flex flex-wrap items-center gap-2">
            @if(!empty($status))
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Cari no. pengajuan, BOS, tim, pemohon..."
                   class="w-64 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
            <button type="submit" class="rounded-lg bg-gray-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-gray-800">
                Cari
            </button>
            @if(!empty($q))
                <a href="{{ route('verifikator.riwayat', array_filter(['status' => $status ?: null])) }}"
                   class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Banner Informasi Tab Aktif --}}
    @if($status === 'revisi')
        <div class="mb-5 flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <svg class="h-5 w-5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <p class="font-bold">Menampilkan Pengajuan yang Diminta Revisi</p>
                <p class="text-xs text-amber-800 mt-0.5">Daftar berkas SPJ yang Anda kembalikan ke tim pengaju untuk dilengkapi/diperbaiki beserta catatan perbaikannya.</p>
            </div>
        </div>
    @elseif($status === 'acc')
        <div class="mb-5 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
            <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <div>
                <p class="font-bold">Menampilkan Pengajuan yang Disetujui (ACC)</p>
                <p class="text-xs text-emerald-800 mt-0.5">Pengajuan yang telah lolos verifikasi dari Anda dan diteruskan ke tahap berikutnya.</p>
            </div>
        </div>
    @elseif($status === 'tolak')
        <div class="mb-5 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
            <svg class="h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div>
                <p class="font-bold">Menampilkan Pengajuan yang Ditolak</p>
                <p class="text-xs text-red-800 mt-0.5">Pengajuan yang ditolak secara permanen dan alur prosesnya dihentikan.</p>
            </div>
        </div>
    @endif

    {{-- Main Card / Table --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-5 py-3.5">No. Pengajuan & Tanggal</th>
                        <th class="px-5 py-3.5">Tim Pengaju</th>
                        <th class="px-5 py-3.5">Uraian Kegiatan SPJ</th>
                        <th class="px-5 py-3.5">Total Nominal</th>
                        <th class="px-5 py-3.5">Keputusan Anda</th>
                        <th class="px-5 py-3.5">Catatan Verifikasi</th>
                        <th class="px-5 py-3.5">Status Saat Ini</th>
                        <th class="px-5 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($riwayat as $item)
                        @php
                            $idStatus = (int) $item->id_status_verifikasi;
                            $badgeColor = match($idStatus) {
                                2 => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                3 => 'bg-amber-100 text-amber-800 border-amber-200',
                                4 => 'bg-red-100 text-red-800 border-red-200',
                                default => 'bg-gray-100 text-gray-800 border-gray-200',
                            };
                            $badgeText = match($idStatus) {
                                2 => 'ACC (Disetujui)',
                                3 => 'Revisi',
                                4 => 'Ditolak',
                                default => 'Menunggu',
                            };
                            $pengajuan = $item->pengajuan;
                        @endphp
                        <tr class="transition hover:bg-gray-50/80">
                            {{-- No. Pengajuan & Tanggal --}}
                            <td class="whitespace-nowrap px-5 py-4 align-top">
                                <p class="font-bold text-gray-900">
                                    {{ $pengajuan->no_pengajuan ?? '-' }}
                                </p>
                                @if($pengajuan && $pengajuan->no_form_permintaan_bos)
                                    <p class="mt-0.5 text-xs font-medium text-emerald-700">
                                        BOS: {{ $pengajuan->no_form_permintaan_bos }}
                                    </p>
                                @endif
                                <p class="mt-0.5 text-xs text-gray-500">
                                    {{ $pengajuan && $pengajuan->tanggal_pengajuan ? \Carbon\Carbon::parse($pengajuan->tanggal_pengajuan)->format('d M Y') : '-' }}
                                </p>
                            </td>

                            {{-- Tim Pengaju --}}
                            <td class="whitespace-nowrap px-5 py-4 align-top">
                                <span class="inline-block rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800 border border-emerald-200">
                                    Tim {{ $pengajuan->tim_pengaju ?? $pengajuan->tim->nama_tim ?? 'Umum' }}
                                </span>
                                <p class="mt-1 text-xs text-gray-500">
                                    Diajukan oleh: <span class="font-medium text-gray-800">{{ $pengajuan->pemohon->nama_lengkap ?? $pengajuan->pemohon->name ?? '-' }}</span>
                                </p>
                                @if($pengajuan && $pengajuan->nama_penerima)
                                    <p class="mt-0.5 text-[11px] text-gray-500">
                                        Penerima: {{ $pengajuan->nama_penerima }}
                                    </p>
                                @endif
                            </td>

                            {{-- Uraian --}}
                            <td class="max-w-xs px-5 py-4 align-top">
                                <p class="line-clamp-2 text-gray-800" title="{{ $pengajuan->keterangan ?? $pengajuan->perihal }}">
                                    {{ $pengajuan->keterangan ?? $pengajuan->perihal ?? '-' }}
                                </p>
                            </td>

                            {{-- Total Nominal --}}
                            <td class="whitespace-nowrap px-5 py-4 align-top">
                                <p class="font-bold text-gray-900">
                                    {{ $rupiah($pengajuan->total_nominal ?? 0) }}
                                </p>
                            </td>

                            {{-- Keputusan --}}
                            <td class="whitespace-nowrap px-5 py-4 align-top">
                                <span class="inline-flex rounded-md border px-2.5 py-1 text-xs font-bold {{ $badgeColor }}">
                                    {{ $badgeText }}
                                </span>
                                <p class="mt-1 text-xs text-gray-600">
                                    Oleh: <span class="font-semibold">{{ $item->verifikator?->nama_lengkap ?? '-' }}</span>
                                </p>
                                <p class="mt-0.5 text-[11px] text-gray-400">
                                    {{ \Carbon\Carbon::parse($item->tanggal_verifikasi ?? $item->created_at)->translatedFormat('d M Y, H:i') }}
                                </p>
                            </td>

                            {{-- Catatan Verifikasi --}}
                            <td class="max-w-xs px-5 py-4 align-top text-xs">
                                @if($item->catatan)
                                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-2 text-gray-700 italic">
                                        "{{ $item->catatan }}"
                                    </div>
                                @else
                                    <span class="text-gray-400 italic">Tidak ada catatan</span>
                                @endif
                            </td>

                            {{-- Status Pengajuan Saat Ini --}}
                            <td class="whitespace-nowrap px-5 py-4 align-top">
                                <span class="inline-block rounded-md bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">
                                    {{ $pengajuan->status->nama_status ?? '-' }}
                                </span>
                                @if($pengajuan && $pengajuan->dapatDiverifikasiOleh(auth()->user()))
                                    <p class="mt-1">
                                        <span class="inline-block rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                                            Siap Diproses Kembali
                                        </span>
                                    </p>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td class="whitespace-nowrap px-5 py-4 text-center align-top">
                                @if($pengajuan)
                                    <div class="inline-flex items-center gap-2">
                                        @if($pengajuan->dapatDiverifikasiOleh(auth()->user()))
                                            <form method="POST" action="{{ route('verifikator.pengajuan.keputusan', $pengajuan->id_pengajuan) }}"
                                                  onsubmit="konfirmasiKeputusan(event, this, 'Langsung setujui (ACC) pengajuan {{ $pengajuan->no_pengajuan }}?')">
                                                @csrf
                                                <input type="hidden" name="id_status_verifikasi" value="{{ \App\Models\StatusVerifikasi::ACC }}">
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                                                    <span>ACC Langsung</span>
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('riwayat.detail', $pengajuan->id_pengajuan) }}"
                                           class="inline-flex items-center gap-1 rounded-lg border border-emerald-600 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-50">
                                            <span>Detail</span>
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </a>
                                    </div>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5l5 5v11a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <p class="mt-3 text-sm font-semibold text-gray-700">Tidak ada pengajuan pada kategori ini.</p>
                                <p class="mt-1 text-xs text-gray-400">Belum ada catatan verifikasi dengan filter yang dipilih.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($riwayat->hasPages())
            <div class="border-t border-gray-100 px-6 py-4">
                {{ $riwayat->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
