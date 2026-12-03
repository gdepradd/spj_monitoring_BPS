<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-purple-600">
                    Pejabat Pembuat Komitmen (PPK)
                </p>

                <h2 class="text-2xl font-bold text-gray-900">
                    Dashboard PPK
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Verifikasi ketersediaan dana dan persetujuan Surat Perintah Pembayaran (SPP).
                </p>
            </div>

            <a href="{{ route('ppk.pengajuan.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg
                       bg-purple-600 px-5 py-2.5 text-sm font-semibold text-white
                       shadow-sm transition hover:bg-purple-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5l5 5v11a2 2 0 01-2 2z" />
                </svg>
                Daftar Pengajuan PPK
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- ====================================================== --}}
            {{-- RINGKASAN --}}
            {{-- ====================================================== --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

                {{-- Verifikasi Ketersediaan Dana --}}
                <a href="{{ route('ppk.pengajuan.index', ['tab' => 'verifikasi_dana']) }}"
                   class="block rounded-xl border border-purple-200 bg-white p-5 shadow-sm transition hover:border-purple-400 hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase text-purple-700">
                                Verifikasi Dana
                            </p>
                            <p class="mt-2 text-3xl font-extrabold text-purple-600">
                                {{ $countVerifikasiDana }}
                            </p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-purple-100 text-purple-600">
                            🔍
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-500">
                        Menunggu cek ketersediaan dana.
                    </p>
                </a>

                {{-- Pengajuan Tertunda --}}
                <a href="{{ route('ppk.pengajuan.index', ['tab' => 'tertunda']) }}"
                   class="block rounded-xl border border-amber-200 bg-white p-5 shadow-sm transition hover:border-amber-400 hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase text-amber-700">
                                Dana Tertunda
                            </p>
                            <p class="mt-2 text-3xl font-extrabold text-amber-500">
                                {{ $countDanaTertunda }}
                            </p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                            ⏳
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-500">
                        Dana belum siap, dapat di-ACC nanti.
                    </p>
                </a>

                {{-- Persetujuan SPP --}}
                <a href="{{ route('ppk.pengajuan.index', ['tab' => 'spp']) }}"
                   class="block rounded-xl border border-emerald-200 bg-white p-5 shadow-sm transition hover:border-emerald-400 hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase text-emerald-700">
                                Persetujuan SPP
                            </p>
                            <p class="mt-2 text-3xl font-extrabold text-emerald-600">
                                {{ $countMenungguSpp ?? $countMenungguSpm }}
                            </p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                            📄
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-500">
                        SPP dari Bendahara siap disetujui.
                    </p>
                </a>

                {{-- Total nominal --}}
                <a href="{{ route('ppk.pengajuan.index', ['tab' => 'semua']) }}"
                   class="block rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-gray-400 hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase text-gray-500">
                                Total Nominal
                            </p>
                            <p class="mt-2 text-xl font-extrabold text-gray-900 truncate">
                                Rp {{ number_format($pengajuan->sum('total_nominal'), 0, ',', '.') }}
                            </p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gray-100 text-gray-700 font-bold">
                            Rp
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-500">
                        Total nilai pengajuan aktif di PPK.
                    </p>
                </a>

            </div>


            {{-- ====================================================== --}}
            {{-- DATA PENGURUSAN PPK --}}
            {{-- ====================================================== --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

                <div class="flex flex-col gap-3 border-b border-gray-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">
                            Pengajuan Aktif PPK
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Daftar pengajuan yang memerlukan verifikasi dana atau persetujuan SPP oleh PPK.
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
                                        Pengaju
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        Nominal
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        Verifikator 1
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        Verifikator 2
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
                                    @php
                                        $v1 = $item->verifikasi->firstWhere('tahap', 1);
                                        $v2 = $item->verifikasi->firstWhere('tahap', 2);
                                    @endphp

                                    <tr class="transition hover:bg-gray-50">
                                        {{-- Nomor pengajuan --}}
                                        <td class="whitespace-nowrap px-5 py-4 align-top">
                                            <p class="font-semibold text-gray-900">
                                                {{ $item->no_pengajuan }}
                                            </p>
                                            <p class="mt-1 text-xs text-gray-500">
                                                {{ \Carbon\Carbon::parse($item->tanggal_pengajuan)->format('d M Y') }}
                                            </p>
                                            <p class="text-xs text-purple-700 font-medium">
                                                {{ $item->tim_pengaju ?? '-' }}
                                            </p>
                                        </td>

                                        {{-- Pengaju --}}
                                        <td class="px-5 py-4 align-top">
                                            <p class="font-medium text-gray-900 text-sm">
                                                {{ $item->pemohon?->nama_lengkap ?? $item->user?->name ?? '-' }}
                                            </p>
                                        </td>

                                        {{-- Nominal --}}
                                        <td class="whitespace-nowrap px-5 py-4 align-top">
                                            <p class="font-bold text-gray-900 text-sm">
                                                Rp {{ number_format($item->total_nominal, 0, ',', '.') }}
                                            </p>
                                        </td>

                                        {{-- VERIFIKATOR 1 --}}
                                        <td class="min-w-[170px] px-5 py-4 align-top">
                                            @if ($v1)
                                                @php
                                                    $kodeV1 = $v1->statusVerifikasi?->kode_status;
                                                    $classV1 = match ($kodeV1) {
                                                        'ACC' => 'bg-emerald-100 text-emerald-700',
                                                        'REVISI' => 'bg-amber-100 text-amber-700',
                                                        'TOLAK' => 'bg-rose-100 text-rose-700',
                                                        default => 'bg-gray-100 text-gray-600',
                                                    };
                                                @endphp

                                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $classV1 }}">
                                                    {{ $v1->statusVerifikasi?->nama_status ?? '-' }}
                                                </span>
                                                <p class="mt-1.5 text-xs font-medium text-gray-800">
                                                    {{ $v1->verifikator?->nama_lengkap ?? '-' }}
                                                </p>
                                                @if ($v1->catatan)
                                                    <p class="mt-1 text-xs text-gray-500 italic truncate max-w-[160px]" title="{{ $v1->catatan }}">
                                                        "{{ $v1->catatan }}"
                                                    </p>
                                                @endif
                                            @else
                                                <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-500">
                                                    Belum
                                                </span>
                                            @endif
                                        </td>

                                        {{-- VERIFIKATOR 2 --}}
                                        <td class="min-w-[170px] px-5 py-4 align-top">
                                            @if ($v2)
                                                @php
                                                    $kodeV2 = $v2->statusVerifikasi?->kode_status;
                                                    $classV2 = match ($kodeV2) {
                                                        'ACC' => 'bg-emerald-100 text-emerald-700',
                                                        'REVISI' => 'bg-amber-100 text-amber-700',
                                                        'TOLAK' => 'bg-rose-100 text-rose-700',
                                                        default => 'bg-gray-100 text-gray-600',
                                                    };
                                                @endphp

                                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $classV2 }}">
                                                    {{ $v2->statusVerifikasi?->nama_status ?? '-' }}
                                                </span>
                                                <p class="mt-1.5 text-xs font-medium text-gray-800">
                                                    {{ $v2->verifikator?->nama_lengkap ?? '-' }}
                                                </p>
                                                @if ($v2->catatan)
                                                    <p class="mt-1 text-xs text-gray-500 italic truncate max-w-[160px]" title="{{ $v2->catatan }}">
                                                        "{{ $v2->catatan }}"
                                                    </p>
                                                @endif
                                            @else
                                                <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-500">
                                                    Belum
                                                </span>
                                            @endif
                                        </td>

                                        {{-- STATUS SAAT INI --}}
                                        <td class="px-5 py-4 align-top whitespace-nowrap">
                                            <x-status-badge :status="$item->status?->kode_status" />
                                        </td>

                                        {{-- AKSI --}}
                                        <td class="whitespace-nowrap px-5 py-4 text-center align-top">
                                            <a href="{{ route('ppk.pengajuan.show', $item->id_pengajuan) }}"
                                                class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-purple-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-purple-700">
                                                Proses PPK →
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-16 text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-purple-100 text-purple-600 text-2xl">
                            ✓
                        </div>
                        <h4 class="mt-4 text-lg font-semibold text-gray-900">
                            Tidak Ada Pengajuan Aktif
                        </h4>
                        <p class="mx-auto mt-2 max-w-md text-sm text-gray-500">
                            Belum ada pengajuan yang membutuhkan verifikasi ketersediaan dana atau penerbitan SPM oleh PPK.
                        </p>
                    </div>
                @endif

            </div>

        </div>
    </div>
</x-app-layout>
