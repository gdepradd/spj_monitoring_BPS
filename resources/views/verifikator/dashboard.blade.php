<x-app-layout :title="'Dashboard Verifikator ' . $urutan">
    @php
        $rupiah = fn ($val) => 'Rp ' . number_format((float) $val, 0, ',', '.');
    @endphp

    {{-- ============================================================== --}}
    {{-- HEADER DASHBOARD                                               --}}
    {{-- ============================================================== --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-semibold text-emerald-800">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    POV 2 — Verifikasi SPJ Tim
                </span>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-700">
                    Tahap {{ $urutan }} dari 2
                </span>
            </div>

            <h2 class="mt-2 text-2xl font-bold tracking-tight text-gray-900">
                Dashboard Verifikator {{ $urutan }}
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                @if($urutan === 1)
                    Pemeriksaan kelengkapan administrasi dan berkas SPJ Tim sebelum diteruskan ke Verifikator 2.
                @else
                    Pemeriksaan keabsahan substansi dan kroscek SPJ Tim sebelum diteruskan ke PPK (Verifikasi Ketersediaan Dana).
                @endif
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('verifikator.pengajuan.index') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5l5 5v11a2 2 0 01-2 2z" />
                </svg>
                Semua Antrean Masuk ({{ $countMenunggu }})
            </a>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- ALUR TAHAPAN & POSISI VERIFIKATOR                              --}}
    {{-- ============================================================== --}}
    <div class="mb-6 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
        <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-gray-500">
            Alur Pemeriksaan SPJ Tim & Posisi Anda
        </p>

        <div class="grid grid-cols-1 gap-2 sm:grid-cols-5">
            {{-- Tahap 1: Pengajuan Tim Pegawai --}}
            <div class="flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs">
                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-blue-100 font-bold text-blue-700">1</span>
                <div>
                    <p class="font-medium text-gray-700">Tim Kerja</p>
                    <p class="text-[10px] text-gray-500">Ajukan SPJ Kegiatan</p>
                </div>
            </div>

            {{-- Tahap 2: Verifikator 1 --}}
            <div class="flex items-center gap-2 rounded-lg border {{ $urutan === 1 ? 'border-emerald-500 bg-emerald-50/80 ring-2 ring-emerald-500/30' : 'border-gray-200 bg-gray-50' }} px-3 py-2 text-xs">
                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $urutan === 1 ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-700' }} font-bold">2</span>
                <div>
                    <div class="flex items-center gap-1.5">
                        <p class="font-bold {{ $urutan === 1 ? 'text-emerald-900' : 'text-gray-700' }}">Verifikator 1</p>
                        @if($urutan === 1)
                            <span class="rounded bg-emerald-600 px-1 text-[9px] font-bold uppercase text-white">Anda</span>
                        @endif
                    </div>
                    <p class="text-[10px] {{ $urutan === 1 ? 'text-emerald-700' : 'text-gray-500' }}">Kelengkapan Berkas</p>
                </div>
            </div>

            {{-- Tahap 3: Verifikator 2 --}}
            <div class="flex items-center gap-2 rounded-lg border {{ $urutan === 2 ? 'border-emerald-500 bg-emerald-50/80 ring-2 ring-emerald-500/30' : 'border-gray-200 bg-gray-50' }} px-3 py-2 text-xs">
                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $urutan === 2 ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-700' }} font-bold">3</span>
                <div>
                    <div class="flex items-center gap-1.5">
                        <p class="font-bold {{ $urutan === 2 ? 'text-emerald-900' : 'text-gray-700' }}">Verifikator 2</p>
                        @if($urutan === 2)
                            <span class="rounded bg-emerald-600 px-1 text-[9px] font-bold uppercase text-white">Anda</span>
                        @endif
                    </div>
                    <p class="text-[10px] {{ $urutan === 2 ? 'text-emerald-700' : 'text-gray-500' }}">Kroscek Substansi</p>
                </div>
            </div>

            {{-- Tahap 4: PPK --}}
            <div class="flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs">
                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-purple-100 font-bold text-purple-700">4</span>
                <div>
                    <p class="font-medium text-gray-700">PPK</p>
                    <p class="text-[10px] text-gray-500">Ketersediaan Dana</p>
                </div>
            </div>

            {{-- Tahap 5: Pencairan --}}
            <div class="flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs">
                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-teal-100 font-bold text-teal-700">5</span>
                <div>
                    <p class="font-medium text-gray-700">Bendahara</p>
                    <p class="text-[10px] text-gray-500">Pencairan Dana</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- STATS CARDS (KLIK UNTUK MENUJU HALAMAN DAFTAR TERKAIT)         --}}
    {{-- ============================================================== --}}
    <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        {{-- 1. Menunggu Tindakan Anda (Klik -> Daftar Antrean) --}}
        <a href="{{ route('verifikator.pengajuan.index') }}"
           title="Klik untuk melihat antrean pengajuan yang menunggu tindakan Anda"
           class="group relative block overflow-hidden rounded-xl border border-amber-300 bg-gradient-to-br from-amber-50 to-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-amber-500 hover:shadow-md cursor-pointer">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-700 group-hover:text-amber-800 flex items-center gap-1">
                        Menunggu Tindakan Anda
                        <svg class="h-3 w-3 opacity-0 transition group-hover:opacity-100 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-amber-600 group-hover:text-amber-700">
                        {{ $countMenunggu }}
                    </p>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-100 text-amber-600 transition group-hover:bg-amber-200 group-hover:text-amber-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-center justify-between border-t border-amber-200/60 pt-3 text-xs">
                <span class="font-medium text-gray-600">Total Nominal:</span>
                <span class="font-bold text-gray-900">{{ $rupiah($nominalMenunggu) }}</span>
            </div>
            <p class="mt-2 text-[11px] font-semibold text-amber-700 group-hover:underline flex items-center gap-1">
                Buka Antrean &rarr;
            </p>
        </a>

        {{-- 2. Disetujui (ACC) (Klik -> Riwayat Status ACC) --}}
        <a href="{{ route('verifikator.riwayat', ['status' => 'acc']) }}"
           title="Klik untuk melihat daftar seluruh pengajuan yang telah Anda ACC"
           class="group relative block rounded-xl border border-emerald-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-500 hover:shadow-md cursor-pointer">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700 group-hover:text-emerald-800 flex items-center gap-1">
                        Total Disetujui (ACC)
                        <svg class="h-3 w-3 opacity-0 transition group-hover:opacity-100 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-emerald-600 group-hover:text-emerald-700">
                        {{ $countAcc }}
                    </p>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 transition group-hover:bg-emerald-200 group-hover:text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <p class="mt-3 text-xs text-gray-500">
                <strong class="text-emerald-700">{{ $accBulanIni }}</strong> pengajuan di-ACC bulan ini.
            </p>
            <p class="mt-2 text-[11px] font-semibold text-emerald-700 group-hover:underline flex items-center gap-1">
                Lihat Pengajuan Disetujui &rarr;
            </p>
        </a>

        {{-- 3. Dikembalikan untuk Revisi (Klik -> Riwayat Status Revisi) --}}
        <a href="{{ route('verifikator.riwayat', ['status' => 'revisi']) }}"
           title="Klik untuk melihat daftar pengajuan yang Anda minta revisi"
           class="group relative block rounded-xl border border-orange-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-orange-500 hover:shadow-md cursor-pointer">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-orange-700 group-hover:text-orange-800 flex items-center gap-1">
                        Diminta Revisi
                        <svg class="h-3 w-3 opacity-0 transition group-hover:opacity-100 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-orange-500 group-hover:text-orange-600">
                        {{ $countRevisi }}
                    </p>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-orange-100 text-orange-600 transition group-hover:bg-orange-200 group-hover:text-orange-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            </div>
            <p class="mt-3 text-xs text-gray-500">
                Dikembalikan ke tim pengaju untuk diperbaiki.
            </p>
            <p class="mt-2 text-[11px] font-semibold text-orange-700 group-hover:underline flex items-center gap-1">
                Lihat Pengajuan Revisi &rarr;
            </p>
        </a>

        {{-- 4. Ditolak (Klik -> Riwayat Status Tolak) --}}
        <a href="{{ route('verifikator.riwayat', ['status' => 'tolak']) }}"
           title="Klik untuk melihat daftar pengajuan yang Anda tolak"
           class="group relative block rounded-xl border border-red-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-red-500 hover:shadow-md cursor-pointer">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-red-700 group-hover:text-red-800 flex items-center gap-1">
                        Pengajuan Ditolak
                        <svg class="h-3 w-3 opacity-0 transition group-hover:opacity-100 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-red-600 group-hover:text-red-700">
                        {{ $countTolak }}
                    </p>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-red-100 text-red-600 transition group-hover:bg-red-200 group-hover:text-red-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <p class="mt-3 text-xs text-gray-500">
                Pengajuan ditolak secara permanen.
            </p>
            <p class="mt-2 text-[11px] font-semibold text-red-700 group-hover:underline flex items-center gap-1">
                Lihat Pengajuan Ditolak &rarr;
            </p>
        </a>

    </div>

    {{-- ============================================================== --}}
    {{-- ANTREAN PENGAJUAN (PERLU TINDAKAN SEGERA)                       --}}
    {{-- ============================================================== --}}
    <div id="antrean-tindakan" class="mb-8 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-gray-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-base font-bold text-gray-900">
                    Antrean Menunggu Keputusan Anda
                </h3>
                <p class="text-xs text-gray-500">
                    Pengajuan SPJ Tim yang saat ini menunggu verifikasi oleh Verifikator {{ $urutan }}.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">
                    {{ $countMenunggu }} Perlu Diperiksa
                </span>
            </div>
        </div>

        {{-- Filter & Pencarian Antrean --}}
        <form method="GET" action="{{ route('verifikator.dashboard') }}#antrean-tindakan"
              class="flex flex-col gap-3 border-b border-gray-100 bg-gray-50/70 px-6 py-3.5 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <input type="text" name="q" value="{{ $q ?? '' }}"
                       placeholder="Cari berdasarkan nama pengaju, uraian / keterangan, tim, atau no. pengajuan..."
                       class="block w-full rounded-lg border-gray-300 bg-white pl-9 pr-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                <svg xmlns="http://www.w3.org/2000/svg" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            <div class="flex items-center gap-2">
                <select name="urut"
                        onchange="this.form.submit()"
                        class="rounded-lg border-gray-300 bg-white py-2 pl-3 pr-8 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="terbaru" @selected(($urut ?? 'terbaru') === 'terbaru')>Urutkan: Terbaru &rarr; Terlama</option>
                    <option value="terlama" @selected(($urut ?? 'terbaru') === 'terlama')>Urutkan: Terlama &rarr; Terbaru</option>
                </select>

                <button type="submit"
                        class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                    Cari
                </button>

                @if(!empty($q) || ($urut ?? 'terbaru') !== 'terbaru')
                    <a href="{{ route('verifikator.dashboard') }}#antrean-tindakan"
                       class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if($antreanPengajuan->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-6 py-3.5">No. Pengajuan & Tanggal</th>
                            <th class="px-6 py-3.5">Tim Pengaju</th>
                            <th class="px-6 py-3.5">Uraian / Kegiatan SPJ</th>
                            <th class="px-6 py-3.5">Total Nominal</th>
                            @if($urutan === 2)
                                <th class="px-6 py-3.5">Verifikator 1</th>
                            @endif
                            <th class="px-6 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @foreach($antreanPengajuan as $item)
                            <tr class="transition hover:bg-emerald-50/30">
                                {{-- No. Pengajuan & Tanggal --}}
                                <td class="whitespace-nowrap px-6 py-4 align-top">
                                    <p class="font-bold text-gray-900">
                                        {{ $item->no_pengajuan }}
                                    </p>
                                    @if($item->no_form_permintaan_bos)
                                        <p class="mt-0.5 text-xs font-medium text-emerald-700">
                                            BOS: {{ $item->no_form_permintaan_bos }}
                                        </p>
                                    @endif
                                    <p class="mt-0.5 text-xs text-gray-500">
                                        {{ \Carbon\Carbon::parse($item->tanggal_pengajuan)->format('d M Y') }}
                                    </p>
                                </td>

                                {{-- Tim Pengaju (Subjek Utama) --}}
                                <td class="whitespace-nowrap px-6 py-4 align-top">
                                    <span class="inline-block rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800 border border-emerald-200">
                                        Tim {{ $item->tim_pengaju ?: ($item->tim->nama_tim ?? 'Umum') }}
                                    </span>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Diajukan oleh: <span class="font-medium text-gray-800">{{ $item->pemohon->nama_lengkap ?? $item->pemohon->name ?? '-' }}</span>
                                    </p>
                                    @if($item->nama_penerima)
                                        <p class="mt-0.5 text-[11px] text-gray-500">
                                            Penerima: {{ $item->nama_penerima }}
                                        </p>
                                    @endif
                                </td>

                                {{-- Uraian --}}
                                <td class="max-w-xs px-6 py-4 align-top">
                                    <p class="line-clamp-2 text-gray-800" title="{{ $item->keterangan ?? $item->perihal }}">
                                        {{ $item->keterangan ?? $item->perihal ?? '-' }}
                                    </p>
                                </td>

                                {{-- Total Nominal --}}
                                <td class="whitespace-nowrap px-6 py-4 align-top">
                                    <p class="text-base font-bold text-gray-900">
                                        {{ $rupiah($item->total_nominal) }}
                                    </p>
                                </td>

                                {{-- Khusus Verifikator 2: Catatan/Hasil Verifikator 1 --}}
                                @if($urutan === 2)
                                    @php
                                        $v1 = $item->verifikasi->firstWhere('tahap', 1);
                                    @endphp
                                    <td class="px-6 py-4 align-top text-xs">
                                        @if($v1)
                                            <div class="flex items-center gap-1 text-emerald-700 font-semibold">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                                Lolos Verif 1
                                            </div>
                                            <p class="text-gray-500 mt-0.5">
                                                Oleh: {{ $v1->verifikator->nama_lengkap ?? 'Verifikator 1' }}
                                            </p>
                                            <p class="text-[11px] text-gray-400">
                                                {{ \Carbon\Carbon::parse($v1->tanggal_verifikasi ?? $v1->created_at)->format('d M Y H:i') }}
                                            </p>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                @endif

                                {{-- Aksi --}}
                                <td class="whitespace-nowrap px-6 py-4 text-center align-top">
                                    <a href="{{ route('verifikator.pengajuan.show', $item->id_pengajuan) }}"
                                       class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                                        <span>Periksa</span>
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            {{-- Empty State: Tidak Ada Antrean atau Pencarian Kosong --}}
            <div class="p-12 text-center">
                @if(!empty($q))
                    <h4 class="text-base font-bold text-gray-900">
                        Pengajuan Tidak Ditemukan
                    </h4>
                    <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">
                        Tidak ada antrean yang cocok dengan pencarian <strong>"{{ $q }}"</strong>.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('verifikator.dashboard') }}#antrean-tindakan"
                           class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                            Tampilkan Semua Antrean
                        </a>
                    </div>
                @else
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h4 class="mt-4 text-base font-bold text-gray-900">
                        Tidak Ada Antrean Pengajuan
                    </h4>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-gray-500">
                        Semua pengajuan SPJ Tim pada tahap Verifikator {{ $urutan }} telah selesai diproses. Anda dapat memeriksa riwayat verifikasi sebelumnya.
                    </p>
                    <div class="mt-5">
                        <a href="{{ route('verifikator.riwayat') }}"
                           class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                            Buka Riwayat Verifikasi
                        </a>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- ============================================================== --}}
    {{-- DUA KOLOM BAWAH: AKTIVITAS TERAKHIR & REKAP TIM               --}}
    {{-- ============================================================== --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- Kolom Kiri (2 Span): Riwayat 5 Keputusan Terakhir --}}
        <div class="lg:col-span-2 rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900">
                        Aktivitas Verifikasi Terakhir (Verifikator {{ $urutan }})
                    </h3>
                    <p class="text-xs text-gray-500">
                        5 keputusan terakhir pada tahap Verifikator {{ $urutan }}
                    </p>
                </div>
                <a href="{{ route('verifikator.riwayat') }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 hover:underline">
                    Lihat Semua Riwayat ({{ $totalSelesaiDiperiksa }}) &rarr;
                </a>
            </div>

            @if($aktivitasTerbaru->count() > 0)
                <div class="divide-y divide-gray-100">
                    @foreach($aktivitasTerbaru as $log)
                        @php
                            $idStatus = (int) $log->id_status_verifikasi;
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
                            $pj = $log->pengajuan;
                        @endphp
                        <div class="flex items-center justify-between p-4 hover:bg-gray-50 transition">
                            <div class="min-w-0 flex-1 pr-4">
                                <div class="flex items-center gap-2">
                                    <p class="font-bold text-gray-900 text-sm">
                                        {{ $pj->no_pengajuan ?? '-' }}
                                    </p>
                                    <span class="inline-flex rounded-md border px-2 py-0.5 text-[10px] font-bold {{ $badgeColor }}">
                                        {{ $badgeText }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-gray-600 truncate">
                                    <span class="font-bold text-emerald-800">Tim {{ $pj->tim_pengaju ?: ($pj->tim->nama_tim ?? 'Umum') }}</span>
                                    &bull; Diajukan oleh: <span class="font-medium">{{ $pj->pemohon->nama_lengkap ?? $pj->pemohon->name ?? '-' }}</span>
                                    &bull; Nominal: <span class="font-semibold">{{ $rupiah($pj->total_nominal ?? 0) }}</span>
                                </p>
                                @if($log->catatan)
                                    <p class="mt-1 text-xs italic text-gray-600 bg-gray-50 rounded p-1.5 border border-gray-100">
                                        "{{ $log->catatan }}"
                                    </p>
                                @endif
                                <p class="mt-1 text-[11px] text-gray-400">
                                    Oleh: <span class="font-medium text-gray-600">{{ $log->verifikator?->nama_lengkap ?? '-' }}</span>
                                    &bull; Diproses pada {{ \Carbon\Carbon::parse($log->tanggal_verifikasi ?? $log->created_at)->translatedFormat('d F Y, H:i') }} WIB
                                </p>
                            </div>

                            @if($pj)
                                <div class="flex shrink-0 items-center gap-2">
                                    @if($pj->dapatDiverifikasiOleh(auth()->user()))
                                        <form method="POST" action="{{ route('verifikator.pengajuan.keputusan', $pj->id_pengajuan) }}"
                                              onsubmit="konfirmasiKeputusan(event, this, 'Langsung setujui (ACC) pengajuan {{ $pj->no_pengajuan }}?')">
                                            @csrf
                                            <input type="hidden" name="id_status_verifikasi" value="{{ \App\Models\StatusVerifikasi::ACC }}">
                                            <button type="submit"
                                                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700">
                                                ACC Langsung
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('riwayat.detail', $pj->id_pengajuan) }}"
                                       class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100">
                                        Lihat Detail
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-8 text-center text-sm text-gray-500">
                    Belum ada riwayat verifikasi yang tercatat.
                </div>
            @endif
        </div>

        {{-- Kolom Kanan (1 Span): Rekap Beban Tim & Panduan SOP --}}
        <div class="space-y-6">

            {{-- Rekap Pengajuan Berdasarkan Tim --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-bold text-gray-900">
                    Beban SPJ per Tim Kerja (Antrean Saat Ini)
                </h3>
                <p class="mt-0.5 text-xs text-gray-500">
                    Sebaran berkas masuk per tim kerja
                </p>

                @if($rekapTim->count() > 0)
                    <div class="mt-4 space-y-3">
                        @foreach($rekapTim as $namaTim => $info)
                            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-gray-800">Tim {{ $namaTim }}</span>
                                    <span class="rounded bg-emerald-100 px-2 py-0.5 font-bold text-emerald-800">
                                        {{ $info['jumlah'] }} SPJ
                                    </span>
                                </div>
                                <div class="mt-1 text-right text-[11px] text-gray-500 font-medium">
                                    {{ $rupiah($info['total_nominal']) }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="mt-4 rounded-lg bg-gray-50 p-4 text-center text-xs text-gray-500">
                        Tidak ada antrean tim saat ini.
                    </div>
                @endif
            </div>

            {{-- Panduan Singkat Verifikator --}}
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-5">
                <div class="flex items-center gap-2 text-emerald-800">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <h4 class="text-sm font-bold">Panduan Verifikator {{ $urutan }}</h4>
                </div>
                <ul class="mt-3 space-y-2 text-xs text-emerald-950">
                    @if($urutan === 1)
                        <li class="flex items-start gap-1.5">
                            <span class="font-bold text-emerald-700">&bull;</span>
                            <span>Pastikan kelengkapan berkas fisik SPJ Tim (Surat Tugas, Bukti Bayar, Kuitansi).</span>
                        </li>
                        <li class="flex items-start gap-1.5">
                            <span class="font-bold text-emerald-700">&bull;</span>
                            <span>Cek keabsahan tanda tangan pengaju dan pihak terkait.</span>
                        </li>
                        <li class="flex items-start gap-1.5">
                            <span class="font-bold text-emerald-700">&bull;</span>
                            <span>Jika berkas belum lengkap, pilih tombol <strong>Revisi</strong> dan sertakan catatan perbaikan.</span>
                        </li>
                    @else
                        <li class="flex items-start gap-1.5">
                            <span class="font-bold text-emerald-700">&bull;</span>
                            <span>Kroscek rincian belanja dan nominal SPJ Tim dengan Standar Biaya Masukan (SBM).</span>
                        </li>
                        <li class="flex items-start gap-1.5">
                            <span class="font-bold text-emerald-700">&bull;</span>
                            <span>Pastikan MAK/Akun anggaran telah sesuai dengan uraian kegiatan tim.</span>
                        </li>
                        <li class="flex items-start gap-1.5">
                            <span class="font-bold text-emerald-700">&bull;</span>
                            <span>Setelah disetujui (ACC), pengajuan akan langsung diteruskan ke <strong>PPK</strong> untuk verifikasi ketersediaan dana.</span>
                        </li>
                    @endif
                </ul>
            </div>

        </div>
    </div>
</x-app-layout>
