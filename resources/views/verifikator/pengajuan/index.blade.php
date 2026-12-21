<x-app-layout title="Daftar Pengajuan Masuk">
    @php
        $rupiah = fn ($val) => 'Rp ' . number_format((float) $val, 0, ',', '.');
        $urutan = (int) (auth()->user()->urutan_verifikator ?? 1);
    @endphp

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                    Verifikator {{ $urutan }}
                </span>
                <span class="text-xs text-gray-500">Antrean Aktif</span>
            </div>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-gray-900">
                Daftar Pengajuan Masuk (Menunggu Verifikasi)
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Seluruh berkas pengajuan SPJ Tim yang saat ini menunggu tindakan verifikasi dari Anda.
            </p>
        </div>

        <a href="{{ route('verifikator.dashboard') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
            &larr; Ke Dashboard
        </a>
    </div>

    {{-- Tabel Pengajuan --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
            <span class="text-sm font-bold text-gray-900">
                Daftar Antrean ({{ $pengajuan->count() }})
            </span>
            <span class="text-xs text-gray-500">
                Total Nilai: <strong class="text-gray-900 font-bold">{{ $rupiah($pengajuan->sum('total_nominal')) }}</strong>
            </span>
        </div>

        {{-- Filter & Pencarian Antrean --}}
        <form method="GET" action="{{ route('verifikator.pengajuan.index') }}"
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
                    <a href="{{ route('verifikator.pengajuan.index') }}"
                       class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if($pengajuan->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-6 py-3.5">No. Pengajuan & Tanggal</th>
                            <th class="px-6 py-3.5">Tim Pengaju</th>
                            <th class="px-6 py-3.5">Uraian Kegiatan SPJ</th>
                            <th class="px-6 py-3.5">Total Nominal</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @foreach($pengajuan as $item)
                            <tr class="transition hover:bg-emerald-50/30">
                                {{-- No Pengajuan --}}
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

                                {{-- Tim Pengaju --}}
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

                                {{-- Status --}}
                                <td class="whitespace-nowrap px-6 py-4 align-top">
                                    <span class="inline-block rounded-md bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                        {{ $item->status->nama_status ?? 'Menunggu Verifikasi' }}
                                    </span>
                                </td>

                                {{-- Aksi --}}
                                <td class="whitespace-nowrap px-6 py-4 text-center align-top">
                                    <a href="{{ route('verifikator.pengajuan.show', $item->id_pengajuan) }}"
                                       class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                                        <span>Periksa & Putuskan</span>
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
            <div class="p-12 text-center">
                @if(!empty($q))
                    <h4 class="text-base font-bold text-gray-900">
                        Pengajuan Tidak Ditemukan
                    </h4>
                    <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">
                        Tidak ada antrean yang cocok dengan pencarian <strong>"{{ $q }}"</strong>.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('verifikator.pengajuan.index') }}"
                           class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                            Tampilkan Semua Antrean
                        </a>
                    </div>
                @else
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h4 class="mt-4 text-base font-bold text-gray-900">
                        Tidak Ada Pengajuan Menunggu
                    </h4>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-gray-500">
                        Semua berkas SPJ pada tahap Anda telah selesai diverifikasi.
                    </p>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
