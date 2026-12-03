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
                                    @if($item->bulan_kegiatan)
                                        <p class="mt-1 text-xs text-gray-400">
                                            Bulan kegiatan: {{ $item->bulan_kegiatan }}
                                        </p>
                                    @endif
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
            </div>
        @endif
    </div>
</x-app-layout>
