<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-purple-600">
                    Pejabat Penandatangan Surat Perintah Membayar (PPSPM)
                </p>

                <h2 class="text-xl font-bold text-gray-900 leading-tight">
                    Daftar Pengajuan PPSPM
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Kelola persetujuan/revisi SPM dan pemantauan status proses di KPPN.
                </p>
            </div>

            <a href="{{ route('ppspm.dashboard') }}"
                class="inline-flex items-center justify-center gap-2
                       rounded-lg border border-gray-300 bg-white
                       px-4 py-2.5 text-sm font-semibold text-gray-700
                       shadow-sm transition hover:bg-gray-50">
                ← Dashboard PPSPM
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Tabs Navigasi Filter & Pencarian --}}
            <div class="flex flex-col gap-3 border-b border-gray-200 pb-3">
                <div class="flex flex-wrap items-center gap-2">
                {{-- Tab Menunggu Tindakan PPSPM --}}
                <a href="{{ route('ppspm.pengajuan.index', array_filter(['tab' => 'menunggu', 'q' => $q ?? null])) }}"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'menunggu' ? 'bg-purple-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200' }}">
                    <span>Menunggu Tindakan PPSPM</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $tab === 'menunggu' ? 'bg-purple-800 text-white' : 'bg-purple-100 text-purple-700' }}">
                        {{ $countMenunggu }}
                    </span>
                </a>

                {{-- Tab Pantau Status KPPN --}}
                <a href="{{ route('ppspm.pengajuan.index', array_filter(['tab' => 'kppn', 'q' => $q ?? null])) }}"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'kppn' ? 'bg-blue-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200' }}">
                    <span class="flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        Pantau Status KPPN
                    </span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $tab === 'kppn' ? 'bg-blue-800 text-white' : 'bg-blue-100 text-blue-700' }}">
                        {{ $countKppn }}
                    </span>
                </a>

                {{-- Tab Diminta Revisi --}}
                <a href="{{ route('ppspm.pengajuan.index', array_filter(['tab' => 'revisi', 'q' => $q ?? null])) }}"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'revisi' ? 'bg-amber-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200' }}">
                    <span>Diminta Revisi</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $tab === 'revisi' ? 'bg-amber-800 text-white' : 'bg-amber-100 text-amber-700' }}">
                        {{ $countRevisi }}
                    </span>
                </a>

                {{-- Tab Disetujui / Selesai --}}
                <a href="{{ route('ppspm.pengajuan.index', array_filter(['tab' => 'selesai', 'q' => $q ?? null])) }}"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'selesai' ? 'bg-emerald-600 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200' }}">
                    <span>Disetujui / Selesai</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $tab === 'selesai' ? 'bg-emerald-800 text-white' : 'bg-emerald-100 text-emerald-700' }}">
                        {{ $countAcc }}
                    </span>
                </a>

                {{-- Tab Semua --}}
                <a href="{{ route('ppspm.pengajuan.index', array_filter(['tab' => 'semua', 'q' => $q ?? null])) }}"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'semua' ? 'bg-gray-800 text-white shadow' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200' }}">
                    <span>Semua Pengajuan</span>
                </a>
                </div>

                <form method="GET" action="{{ route('ppspm.pengajuan.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Cari no. pengajuan, BOS, pemohon, tim..." class="w-72 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-800 focus:border-purple-500 focus:outline-none focus:ring-1 focus:ring-purple-500">
                    <button type="submit" class="rounded-lg bg-purple-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-purple-700">Cari</button>
                    @if(!empty($q))
                        <a href="{{ route('ppspm.pengajuan.index', ['tab' => $tab]) }}" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50">Reset</a>
                    @endif
                </form>
            </div>

            {{-- Ringkasan Tab Aktif --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-gray-500">
                        Jumlah Pengajuan ({{ strtoupper($tab) }})
                    </p>
                    <p class="mt-2 text-3xl font-extrabold text-purple-600">
                        {{ $pengajuan->count() }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        Pengajuan terdaftar pada kategori filter ini.
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase text-gray-500">
                        Total Nominal
                    </p>
                    <p class="mt-2 text-2xl font-extrabold text-gray-900">
                        Rp {{ number_format($pengajuan->sum('total_nominal'), 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        Akumulasi nilai uang pengajuan pada tab ini.
                    </p>
                </div>
            </div>

            {{-- Tabel Pengajuan --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex flex-col gap-2 border-b border-gray-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">
                            @if ($tab === 'kppn')
                                Pengajuan Dalam Proses di KPPN
                            @elseif ($tab === 'revisi')
                                Pengajuan Dikembalikan untuk Direvisi
                            @elseif ($tab === 'selesai')
                                Pengajuan Selesai / Disetujui
                            @elseif ($tab === 'semua')
                                Seluruh Riwayat Pengajuan PPSPM
                            @else
                                Pengajuan Menunggu Tindakan PPSPM
                            @endif
                        </h3>
                        <p class="mt-0.5 text-xs text-gray-500">
                            @if ($tab === 'kppn')
                                Pantau dan tentukan hasil akhir (ACC SP2D atau Revisi KPPN).
                            @elseif ($tab === 'revisi')
                                Berkas yang sedang diperbaiki oleh pengaju, setelah selesai akan kembali diperiksa oleh PPK.
                            @else
                                Tentukan keputusan ACC (terbitkan SPM ke KPPN) atau minta revisi.
                            @endif
                        </p>
                    </div>

                    <span class="inline-flex w-fit rounded-full bg-purple-100 px-3 py-1 text-xs font-semibold text-purple-700">
                        {{ $pengajuan->count() }} Data
                    </span>
                </div>

                @if ($pengajuan->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                        No. Pengajuan
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                        Pemohon & Tim
                                    </th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                        Perihal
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
                                    <tr class="transition hover:bg-gray-50">
                                        <td class="whitespace-nowrap px-5 py-4 align-top">
                                            <p class="font-semibold text-gray-900">
                                                {{ $item->no_pengajuan }}
                                            </p>
                                            @if($item->no_form_permintaan_bos)
                                                <p class="text-xs font-medium text-emerald-700 mt-0.5">
                                                    BOS: {{ $item->no_form_permintaan_bos }}
                                                </p>
                                            @endif
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                {{ \Carbon\Carbon::parse($item->tanggal_pengajuan)->format('d M Y') }}
                                            </p>
                                        </td>

                                        <td class="px-5 py-4 align-top">
                                            <p class="font-medium text-gray-900 text-sm">
                                                {{ $item->pemohon?->nama_lengkap ?? $item->user?->name ?? '-' }}
                                            </p>
                                            <p class="text-xs text-purple-700 font-semibold mt-0.5">
                                                {{ $item->tim_pengaju ?? '-' }}
                                            </p>
                                        </td>

                                        <td class="px-5 py-4 align-top text-sm text-gray-700 max-w-xs">
                                            <p class="line-clamp-2" title="{{ $item->keterangan ?? $item->perihal }}">
                                                {{ $item->perihal }}
                                            </p>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 align-top">
                                            <p class="font-bold text-gray-900 text-sm">
                                                Rp {{ number_format($item->total_nominal, 0, ',', '.') }}
                                            </p>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 align-top">
                                            <x-status-badge :status="$item->status?->kode_status" />
                                        </td>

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
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 text-gray-400 text-2xl font-bold">
                            📂
                        </div>
                        <h4 class="mt-3 font-bold text-gray-800 text-base">Tidak Ada Pengajuan</h4>
                        <p class="mt-1 text-sm text-gray-500">Tidak ada pengajuan pada kategori tab ini.</p>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
