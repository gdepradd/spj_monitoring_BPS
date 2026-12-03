<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-purple-600">
                    Pejabat Penandatangan Surat Perintah Membayar (PPSPM)
                </p>

                <h2 class="text-2xl font-bold text-gray-900">
                    Dashboard PPSPM
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Penerbitan Surat Perintah Membayar (SPM) dan pemantauan status pencairan KPPN.
                </p>
            </div>

            <a href="{{ route('ppspm.pengajuan.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg
                       bg-purple-600 px-5 py-2.5 text-sm font-semibold text-white
                       shadow-sm transition hover:bg-purple-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5l5 5v11a2 2 0 01-2 2z" />
                </svg>
                Daftar Pengajuan PPSPM
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- ====================================================== --}}
            {{-- RINGKASAN METRIK (4 KARTU KLIKABLE) --}}
            {{-- ====================================================== --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

                {{-- Card 1: Menunggu Proses PPSPM --}}
                <a href="{{ route('ppspm.pengajuan.index', ['tab' => 'menunggu']) }}"
                   class="block rounded-xl border border-purple-200 bg-white p-5 shadow-sm transition hover:border-purple-400 hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase text-purple-700">
                                Menunggu Tindakan Anda
                            </p>
                            <p class="mt-2 text-3xl font-extrabold text-purple-600">
                                {{ $countMenunggu }}
                            </p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-purple-100 text-purple-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-500">
                        SPP disetujui PPK, menunggu keputusan PPSPM (ACC / Revisi).
                    </p>
                </a>

                {{-- Card 2: Pantau Status KPPN --}}
                <a href="{{ route('ppspm.pengajuan.index', ['tab' => 'kppn']) }}"
                   class="block rounded-xl border border-blue-200 bg-white p-5 shadow-sm transition hover:border-blue-400 hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase text-blue-700">
                                Pantau Status KPPN
                            </p>
                            <p class="mt-2 text-3xl font-extrabold text-blue-600">
                                {{ $countKppn }}
                            </p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-500">
                        SPM diajukan ke KPPN, memantau ACC / Revisi KPPN.
                    </p>
                </a>

                {{-- Card 3: Total Disetujui (ACC / Selesai) --}}
                <a href="{{ route('ppspm.pengajuan.index', ['tab' => 'selesai']) }}"
                   class="block rounded-xl border border-emerald-200 bg-white p-5 shadow-sm transition hover:border-emerald-400 hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase text-emerald-700">
                                Total Disetujui (ACC)
                            </p>
                            <p class="mt-2 text-3xl font-extrabold text-emerald-600">
                                {{ $countAcc }}
                            </p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-500">
                        Pengajuan yang telah disetujui / selesai dicairkan.
                    </p>
                </a>

                {{-- Card 4: Diminta Revisi --}}
                <a href="{{ route('ppspm.pengajuan.index', ['tab' => 'revisi']) }}"
                   class="block rounded-xl border border-amber-200 bg-white p-5 shadow-sm transition hover:border-amber-400 hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase text-amber-700">
                                Diminta Revisi
                            </p>
                            <p class="mt-2 text-3xl font-extrabold text-amber-600">
                                {{ $countRevisi }}
                            </p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-500">
                        Dikembalikan ke pengaju untuk diperbaiki (lalu ke PPK).
                    </p>
                </a>

            </div>

            {{-- ====================================================== --}}
            {{-- TABEL PENGAJUAN AKTIF (MENUNGGU & KPPN) --}}
            {{-- ====================================================== --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

                <div class="flex flex-col gap-3 border-b border-gray-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">
                            Pengajuan Aktif PPSPM
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Daftar pengajuan yang sedang menunggu tindakan PPSPM atau sedang dipantau di KPPN.
                        </p>
                    </div>

                    <span class="inline-flex w-fit rounded-full bg-purple-100 px-3 py-1 text-xs font-semibold text-purple-700">
                        {{ $pengajuan->count() }} Pengajuan
                    </span>
                </div>

                @if ($pengajuan->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        No. Pengajuan
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        Pemohon & Tim
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        Perihal
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        Nominal
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        Status
                                    </th>
                                    <th class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($pengajuan as $item)
                                    <tr class="transition hover:bg-gray-50">
                                        {{-- Nomor Pengajuan --}}
                                        <td class="whitespace-nowrap px-5 py-4 align-top">
                                            <p class="font-semibold text-gray-900">
                                                {{ $item->no_pengajuan }}
                                            </p>
                                            <p class="mt-1 text-xs text-gray-500">
                                                {{ \Carbon\Carbon::parse($item->tanggal_pengajuan)->format('d M Y') }}
                                            </p>
                                        </td>

                                        {{-- Pemohon & Tim --}}
                                        <td class="px-5 py-4 align-top">
                                            <p class="font-medium text-gray-900 text-sm">
                                                {{ $item->pemohon?->nama_lengkap ?? $item->user?->name ?? '-' }}
                                            </p>
                                            <p class="text-xs text-purple-700 font-semibold mt-0.5">
                                                {{ $item->tim_pengaju ?? '-' }}
                                            </p>
                                        </td>

                                        {{-- Perihal --}}
                                        <td class="px-5 py-4 align-top text-sm text-gray-700 max-w-xs">
                                            <p class="line-clamp-2" title="{{ $item->keterangan ?? $item->perihal }}">
                                                {{ $item->perihal }}
                                            </p>
                                        </td>

                                        {{-- Nominal --}}
                                        <td class="whitespace-nowrap px-5 py-4 align-top">
                                            <p class="font-bold text-gray-900 text-sm">
                                                Rp {{ number_format($item->total_nominal, 0, ',', '.') }}
                                            </p>
                                        </td>

                                        {{-- Status --}}
                                        <td class="whitespace-nowrap px-5 py-4 align-top">
                                            <x-status-badge :status="$item->status?->kode_status" />
                                        </td>

                                        {{-- Aksi --}}
                                        <td class="whitespace-nowrap px-5 py-4 text-center align-top">
                                            @if ($item->status?->kode_status === 'PROSES_PPSPM')
                                                <a href="{{ route('ppspm.pengajuan.show', $item->id_pengajuan) }}"
                                                   class="inline-flex items-center gap-1.5 rounded-lg bg-purple-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-purple-700 transition">
                                                    ⚡ Proses Keputusan
                                                </a>
                                            @elseif ($item->status?->kode_status === 'PROSES_KPPN')
                                                <a href="{{ route('ppspm.pengajuan.show', $item->id_pengajuan) }}"
                                                   class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                                                    👁️ Pantau KPPN
                                                </a>
                                            @else
                                                <a href="{{ route('ppspm.pengajuan.show', $item->id_pengajuan) }}"
                                                   class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition">
                                                    Lihat Detail
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-12 text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-purple-50 text-purple-600 text-2xl font-bold">
                            ✓
                        </div>
                        <h4 class="mt-3 font-bold text-gray-800 text-base">Tidak Ada Pengajuan Menunggu</h4>
                        <p class="mt-1 text-sm text-gray-500">Semua pengajuan yang membutuhkan keputusan PPSPM atau pantauan KPPN telah selesai diproses.</p>
                        <div class="mt-4">
                            <a href="{{ route('ppspm.pengajuan.index', ['tab' => 'selesai']) }}"
                               class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                                Lihat Pengajuan Selesai ↗
                            </a>
                        </div>
                    </div>
                @endif

            </div>

        </div>
    </div>
</x-app-layout>
