<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-purple-600">
                Pejabat Pembuat Komitmen (PPK)
            </p>
            <h2 class="text-xl font-bold text-gray-900 leading-tight">
                Daftar Pengajuan PPK
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Kelola verifikasi ketersediaan dana dan persetujuan Surat Perintah Pembayaran (SPP).
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Tabs Navigasi Filter & Pencarian --}}
            <div class="flex flex-col gap-3 border-b border-gray-200 pb-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('ppk.pengajuan.index', array_filter(['tab' => 'semua', 'q' => $q ?? null])) }}"
                        class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'semua' ? 'bg-purple-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200' }}">
                        <span>Semua Menunggu</span>
                        <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $tab === 'semua' ? 'bg-purple-800 text-white' : 'bg-gray-100 text-gray-700' }}">
                            {{ $countVerifikasiDana + $countDanaTertunda + ($countMenungguSpp ?? $countMenungguSpm) }}
                        </span>
                    </a>

                    <a href="{{ route('ppk.pengajuan.index', array_filter(['tab' => 'verifikasi_dana', 'q' => $q ?? null])) }}"
                        class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'verifikasi_dana' ? 'bg-purple-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200' }}">
                        <span>Verifikasi Ketersediaan Dana</span>
                        <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $tab === 'verifikasi_dana' ? 'bg-purple-800 text-white' : 'bg-purple-100 text-purple-700' }}">
                            {{ $countVerifikasiDana }}
                        </span>
                    </a>

                    <a href="{{ route('ppk.pengajuan.index', array_filter(['tab' => 'tertunda', 'q' => $q ?? null])) }}"
                        class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'tertunda' ? 'bg-purple-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200' }}">
                        <span>Pengajuan Tertunda</span>
                        <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $tab === 'tertunda' ? 'bg-purple-800 text-white' : 'bg-amber-100 text-amber-700' }}">
                            {{ $countDanaTertunda }}
                        </span>
                    </a>

                    <a href="{{ route('ppk.pengajuan.index', array_filter(['tab' => 'spp', 'q' => $q ?? null])) }}"
                        class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ in_array($tab, ['spp', 'spm']) ? 'bg-purple-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200' }}">
                        <span>Persetujuan SPP</span>
                        <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ in_array($tab, ['spp', 'spm']) ? 'bg-purple-800 text-white' : 'bg-blue-100 text-blue-700' }}">
                            {{ $countMenungguSpp ?? $countMenungguSpm }}
                        </span>
                    </a>
                </div>

                <form method="GET" action="{{ route('ppk.pengajuan.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Cari no. pengajuan, BOS, pemohon..." class="w-64 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-800 focus:border-purple-500 focus:outline-none focus:ring-1 focus:ring-purple-500">
                    <button type="submit" class="rounded-lg bg-purple-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-purple-700">Cari</button>
                    @if(!empty($q))
                        <a href="{{ route('ppk.pengajuan.index', ['tab' => $tab]) }}" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50">Reset</a>
                    @endif
                </form>
            </div>

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                @if ($pengajuan->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                        No. Pengajuan
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                        Pengaju
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                        Tanggal
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                        Nominal
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                        Status
                                    </th>
                                    <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-gray-500">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($pengajuan as $item)
                                    <tr class="hover:bg-gray-50">
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <p class="font-semibold text-gray-900">
                                                {{ $item->no_pengajuan }}
                                            </p>
                                            @if($item->no_form_permintaan_bos)
                                                <p class="text-xs font-medium text-emerald-700">
                                                    BOS: {{ $item->no_form_permintaan_bos }}
                                                </p>
                                            @endif
                                            <p class="text-xs text-gray-500">
                                                {{ $item->tim_pengaju ?? '-' }}
                                            </p>
                                        </td>

                                        <td class="px-5 py-4 text-sm text-gray-800">
                                            {{ $item->pemohon?->nama_lengkap ?? $item->user?->name ?? '-' }}
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                            {{ \Carbon\Carbon::parse($item->tanggal_pengajuan)->format('d M Y') }}
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 font-bold text-gray-900">
                                            Rp {{ number_format($item->total_nominal, 0, ',', '.') }}
                                        </td>

                                        <td class="px-5 py-4 whitespace-nowrap">
                                            <x-status-badge :status="$item->status?->kode_status" />
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-center">
                                            <a href="{{ route('ppk.pengajuan.show', $item->id_pengajuan) }}"
                                                class="inline-flex items-center rounded-lg bg-purple-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-purple-700">
                                                Proses / Detail →
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-14 text-center space-y-2">
                        <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400 text-xl">
                            📭
                        </div>
                        <h4 class="font-bold text-gray-900 text-base">
                            Tidak Ada Pengajuan
                        </h4>
                        <p class="text-sm text-gray-500 max-w-sm mx-auto">
                            Tidak ada pengajuan yang membutuhkan tindakan PPK pada kategori ini saat ini.
                        </p>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
