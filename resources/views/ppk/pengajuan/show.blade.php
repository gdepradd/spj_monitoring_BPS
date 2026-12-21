<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-tight">
                    PPK: {{ $pengajuan->no_pengajuan }}
                </h2>
                <p class="text-xs text-gray-500 mt-1">
                    Verifikasi ketersediaan dana dan persetujuan SPP
                </p>
            </div>
            <div>
                <x-status-badge :status="$pengajuan->status->kode_status" />
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- Detail Pengaju & Informasi Pengajuan -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-200 p-6 space-y-6">
                    <div class="border-b border-gray-200 pb-4">
                        <h3 class="font-bold text-lg text-gray-900">Informasi Pengajuan</h3>
                        <p class="text-xs text-gray-500">Data pemohon dan rincian pengajuan SPJ</p>
                    </div>

                    <div class="space-y-4 text-sm">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <span class="text-xs font-semibold uppercase text-gray-500">Nama Pemohon</span>
                                <p class="font-medium text-gray-900">{{ $pengajuan->user->nama_lengkap ?? $pengajuan->user->name ?? '-' }}</p>
                            </div>
                            <div>
                                <span class="text-xs font-semibold uppercase text-gray-500">Email</span>
                                <p class="font-medium text-gray-900">{{ $pengajuan->user->email ?? '-' }}</p>
                            </div>
                            <div>
                                <span class="text-xs font-semibold uppercase text-gray-500">No. Form Permintaan BOS</span>
                                <p class="font-medium text-gray-900">{{ $pengajuan->no_form_permintaan_bos ?? '-' }}</p>
                            </div>
                            <div>
                                <span class="text-xs font-semibold uppercase text-gray-500">Tim Pengaju</span>
                                <p class="font-medium text-gray-900">{{ $pengajuan->tim_pengaju ?? '-' }}</p>
                            </div>
                            <div>
                                <span class="text-xs font-semibold uppercase text-gray-500">Tanggal Pengajuan</span>
                                <p class="font-medium text-gray-900">{{ \Carbon\Carbon::parse($pengajuan->tanggal_pengajuan)->format('d M Y') }}</p>
                            </div>
                            <div>
                                <span class="text-xs font-semibold uppercase text-gray-500">Metode Pembayaran</span>
                                <p class="mt-1">
                                    <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-1 text-xs font-medium text-gray-800">
                                        {{ $pengajuan->metode_pembayaran }}
                                    </span>
                                </p>
                            </div>
                        </div>

                        <div>
                            <span class="text-xs font-semibold uppercase text-gray-500">Penerima Pembayaran</span>
                            <p class="font-semibold text-gray-900 mt-0.5">{{ $pengajuan->nama_penerima ?? '-' }}</p>
                        </div>

                        <div>
                            <span class="text-xs font-semibold uppercase text-gray-500">Keterangan Pengajuan</span>
                            <p class="text-sm text-gray-800 mt-0.5 whitespace-pre-line">{{ $pengajuan->keterangan ?? '-' }}</p>
                        </div>

                        {{-- Daftar penerima --}}
                        <div class="mt-3">
                            <x-tabel-penerima :penerima="$pengajuan->penerima" :total="$pengajuan->total_nominal" ringkas />
                        </div>

                        <div class="rounded-lg bg-purple-50 border border-purple-200 p-4">
                            <span class="text-xs font-semibold uppercase text-purple-700">Total Nominal</span>
                            <p class="text-2xl font-black text-purple-700 mt-1">
                                Rp {{ number_format($pengajuan->total_nominal, 0, ',', '.') }}
                            </p>
                        </div>

                        @if ($pengajuan->catatan_pengaju)
                            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                                <span class="text-xs font-semibold uppercase text-amber-800">Catatan Pengaju</span>
                                <p class="text-sm text-amber-900 mt-1">{{ $pengajuan->catatan_pengaju }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Kolom Keputusan / Form PPK -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-200 p-6 flex flex-col justify-between">
                    
                    {{-- KASUS 1: VERIFIKASI KETERSEDIAAN DANA --}}
                    @if(in_array($pengajuan->status->kode_status, ['VERIFIKASI_PPK', 'DANA_TERTUNDA']))
                        <div x-data="{ keputusan: '{{ old('keputusan', '') }}', submitting: false }">
                            <div class="border-b border-gray-200 pb-4 mb-5">
                                <h3 class="font-bold text-lg text-gray-900">Verifikasi Ketersediaan Dana (PPK)</h3>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Pastikan alokasi anggaran/dana tersedia sebelum diteruskan ke Bendahara untuk pencairan.
                                </p>
                            </div>

                            @if($pengajuan->status->kode_status === 'DANA_TERTUNDA')
                                <div class="mb-5 rounded-lg border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900">
                                    <p class="font-bold">⚠️ Pengajuan Sedang Tertunda</p>
                                    <p class="mt-1">Pengajuan ini sebelumnya ditunda karena dana belum tersedia. Jika dana kini sudah tersedia, Anda dapat memilih <strong>ACC (Dana Tersedia)</strong> atau <strong>Tolak</strong>.</p>
                                </div>
                            @endif

                            <form action="{{ route('ppk.pengajuan.verifikasi-dana', $pengajuan->id_pengajuan) }}" 
                                  method="POST" 
                                  @submit="submitting = true">
                                @csrf

                                <div class="space-y-4">
                                    <label class="block text-sm font-bold text-gray-800">
                                        Pilih Keputusan:
                                    </label>

                                    {{-- PILIHAN 1: ACC (DANA TERSEDIA) --}}
                                    <label class="cursor-pointer rounded-xl border-2 p-4 transition block shadow-sm"
                                        :class="keputusan === 'ACC' ?
                                            'border-emerald-700 bg-emerald-600 text-white ring-2 ring-emerald-400 shadow-md' :
                                            'border-emerald-400 bg-emerald-50/80 text-emerald-950 hover:bg-emerald-100'">
                                        <input type="radio" name="keputusan" value="ACC" x-model="keputusan" class="sr-only" required>
                                        <div class="flex items-start gap-3">
                                            <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full font-bold text-base transition"
                                                 :class="keputusan === 'ACC' ? 'bg-white text-emerald-700 shadow-sm' : 'bg-emerald-200 text-emerald-800'">
                                                ✓
                                            </div>
                                            <div>
                                                <p class="font-bold text-sm" :class="keputusan === 'ACC' ? 'text-white font-black' : 'text-emerald-950'">
                                                    ACC (Dana Tersedia)
                                                </p>
                                                <p class="mt-0.5 text-xs" :class="keputusan === 'ACC' ? 'text-emerald-100 font-medium' : 'text-emerald-800'">
                                                    Dana tersedia. Lanjut ke alur pencairan (Menunggu Pencairan / Bendahara).
                                                </p>
                                            </div>
                                        </div>
                                    </label>

                                    {{-- PILIHAN 2: TERTUNDA (DANA BELUM ADA) --}}
                                    <label class="cursor-pointer rounded-xl border-2 p-4 transition block shadow-sm"
                                        :class="keputusan === 'TERTUNDA' ?
                                            'border-amber-600 bg-amber-500 text-white ring-2 ring-amber-300 shadow-md' :
                                            'border-amber-400 bg-amber-50/80 text-amber-950 hover:bg-amber-100'">
                                        <input type="radio" name="keputusan" value="TERTUNDA" x-model="keputusan" class="sr-only" required>
                                        <div class="flex items-start gap-3">
                                            <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full font-bold text-base transition"
                                                 :class="keputusan === 'TERTUNDA' ? 'bg-white text-amber-700 shadow-sm' : 'bg-amber-200 text-amber-800'">
                                                ⏳
                                            </div>
                                            <div>
                                                <p class="font-bold text-sm" :class="keputusan === 'TERTUNDA' ? 'text-white font-black' : 'text-amber-950'">
                                                    Pengajuan Tertunda (Dana Belum Ada)
                                                </p>
                                                <p class="mt-0.5 text-xs" :class="keputusan === 'TERTUNDA' ? 'text-amber-100 font-medium' : 'text-amber-800'">
                                                    Dana belum ada saat ini. Masukkan ke daftar Tertunda untuk diproses kembali nanti.
                                                </p>
                                            </div>
                                        </div>
                                    </label>

                                    {{-- PILIHAN 3: TOLAK --}}
                                    <label class="cursor-pointer rounded-xl border-2 p-4 transition block shadow-sm"
                                        :class="keputusan === 'TOLAK' ?
                                            'border-rose-700 bg-rose-600 text-white ring-2 ring-rose-300 shadow-md' :
                                            'border-rose-400 bg-rose-50/80 text-rose-950 hover:bg-rose-100'">
                                        <input type="radio" name="keputusan" value="TOLAK" x-model="keputusan" class="sr-only" required>
                                        <div class="flex items-start gap-3">
                                            <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full font-bold text-base transition"
                                                 :class="keputusan === 'TOLAK' ? 'bg-white text-rose-700 shadow-sm' : 'bg-rose-200 text-rose-800'">
                                                ✕
                                            </div>
                                            <div>
                                                <p class="font-bold text-sm" :class="keputusan === 'TOLAK' ? 'text-white font-black' : 'text-rose-950'">
                                                    Tolak Pengajuan
                                                </p>
                                                <p class="mt-0.5 text-xs" :class="keputusan === 'TOLAK' ? 'text-rose-100 font-medium' : 'text-rose-800'">
                                                    Pengajuan ditolak secara permanen dan alur dihentikan.
                                                </p>
                                            </div>
                                        </div>
                                    </label>

                                    @error('keputusan')
                                        <p class="text-xs text-rose-600 font-semibold">{{ $message }}</p>
                                    @enderror

                                    {{-- CATATAN --}}
                                    <div class="pt-2">
                                        <label class="block text-sm font-semibold text-gray-700">
                                            Catatan Keputusan:
                                            <span x-show="keputusan === 'TERTUNDA' || keputusan === 'TOLAK'" class="text-rose-600 font-bold">* (Wajib diisi)</span>
                                            <span x-show="keputusan === 'ACC'" class="text-gray-400 font-normal">(Opsional)</span>
                                        </label>
                                        <textarea name="catatan" rows="3" 
                                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm"
                                            placeholder="Masukkan alasan atau catatan penting..."></textarea>
                                        @error('catatan')
                                            <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row gap-3 justify-between items-center">
                                        <a href="{{ route('ppk.pengajuan.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                                            ← Kembali
                                        </a>

                                        <button type="submit" :disabled="!keputusan || submitting"
                                            class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg px-6 py-2.5 text-sm font-bold text-white shadow transition disabled:cursor-not-allowed disabled:bg-gray-300"
                                            :class="{
                                                'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-200': keputusan === 'ACC',
                                                'bg-amber-500 hover:bg-amber-600 shadow-amber-200': keputusan === 'TERTUNDA',
                                                'bg-rose-600 hover:bg-rose-700 shadow-rose-200': keputusan === 'TOLAK',
                                                'bg-gray-400': !keputusan
                                            }">
                                            <span x-show="!submitting">
                                                <span x-show="keputusan === 'ACC'">✓ Simpan Keputusan (ACC Dana Tersedia)</span>
                                                <span x-show="keputusan === 'TERTUNDA'">⏳ Simpan (Pengajuan Tertunda)</span>
                                                <span x-show="keputusan === 'TOLAK'">✕ Simpan Keputusan (Tolak)</span>
                                                <span x-show="!keputusan">Pilih Keputusan</span>
                                            </span>
                                            <span x-show="submitting">Memproses...</span>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                    {{-- KASUS 2: PERSETUJUAN SPP (PROSES_PPK) --}}
                    @elseif($pengajuan->status->kode_status === 'PROSES_PPK')
                        <div>
                            <div class="border-b border-gray-200 pb-4 mb-5">
                                <h3 class="font-bold text-lg text-gray-900">Persetujuan SPP (Surat Perintah Pembayaran)</h3>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Verifikasi berkas SPP dari Bendahara dan setujui SPP untuk diteruskan ke PPSPM.
                                </p>
                            </div>

                            @php
                                $spp = $pengajuan->bendahara
                                    ->where('tahap', 'PENGAJUAN_SPP')
                                    ->sortByDesc('id_bendahara')
                                    ->first();
                            @endphp

                            <div class="mb-6 rounded-lg border border-purple-200 bg-purple-50 p-4 text-sm text-purple-900">
                                <h4 class="font-bold mb-3 border-b border-purple-300 pb-2">Informasi Dokumen SPP</h4>
                                @if($spp)
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                        <div>
                                            <p class="text-purple-700 font-semibold uppercase">Nomor SPP</p>
                                            <p class="font-bold text-sm text-gray-900 mt-0.5">{{ $spp->no_spp ?? '-' }}</p>
                                        </div>
                                        <div>
                                            <p class="text-purple-700 font-semibold uppercase">Tanggal SPP</p>
                                            <p class="font-bold text-sm text-gray-900 mt-0.5">{{ $spp->tgl_spp ? \Carbon\Carbon::parse($spp->tgl_spp)->format('d M Y') : '-' }}</p>
                                        </div>
                                        <div>
                                            <p class="text-purple-700 font-semibold uppercase">Diajukan Oleh</p>
                                            <p class="font-medium text-gray-900 mt-0.5">{{ $spp->user->nama_lengkap ?? $spp->user->name ?? 'Bendahara' }}</p>
                                        </div>
                                        <div>
                                            <p class="text-purple-700 font-semibold uppercase">Tanggal Proses</p>
                                            <p class="font-medium text-gray-900 mt-0.5">{{ $spp->tanggal_proses ? \Carbon\Carbon::parse($spp->tanggal_proses)->format('d M Y H:i') : '-' }}</p>
                                        </div>
                                        @if($spp->catatan)
                                            <div class="sm:col-span-2 mt-2 pt-2 border-t border-purple-200">
                                                <p class="text-purple-700 font-semibold uppercase">Catatan Bendahara</p>
                                                <p class="font-medium text-gray-900 mt-0.5">{{ $spp->catatan }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <p class="text-purple-700 text-xs">Dokumen SPP belum tercatat oleh Bendahara.</p>
                                @endif
                            </div>

                            <form action="{{ route('ppk.pengajuan.setujui-spp', $pengajuan->id_pengajuan) }}" 
                                  method="POST" 
                                  onsubmit="konfirmasiKeputusan(event, this)">
                                @csrf
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700">Catatan Persetujuan SPP (Opsional)</label>
                                        <textarea name="catatan" rows="3" 
                                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm"
                                            placeholder="Catatan tambahan untuk PPSPM..."></textarea>
                                    </div>

                                    <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row gap-3 justify-between items-center">
                                        <a href="{{ route('ppk.pengajuan.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                                            ← Kembali
                                        </a>

                                        <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-6 shadow transition">
                                            ✓ Setujui SPP & Teruskan ke PPSPM
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                    {{-- KASUS 3: STATUS LAIN --}}
                    @else
                        <div class="py-8 text-center space-y-4">
                            <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-500 text-xl font-bold">
                                ℹ️
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-900 text-base">Tidak Memerlukan Tindakan PPK</h4>
                                <p class="text-sm text-gray-500 mt-1">
                                    Status pengajuan saat ini adalah <span class="font-semibold text-gray-800">{{ $pengajuan->status->nama_status }}</span>.
                                </p>
                            </div>
                            <div class="pt-4">
                                <a href="{{ route('ppk.pengajuan.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    ← Kembali ke Daftar Pengajuan
                                </a>
                            </div>
                        </div>
                    @endif

                </div>

            </div>

            <!-- Area Linimasa (Timeline) -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-200 p-6">
                <div class="mb-5 flex items-center justify-between border-b border-gray-200 pb-3">
                    <div>
                        <h3 class="font-bold text-lg text-gray-900">Linimasa Pengajuan</h3>
                        <p class="text-xs text-gray-500">Riwayat alur proses pengajuan dari awal hingga saat ini</p>
                    </div>
                    <a href="{{ route('riwayat.detail', $pengajuan->id_pengajuan) }}" 
                       class="rounded-lg border border-purple-300 px-3 py-1.5 text-xs font-semibold text-purple-700 hover:bg-purple-50 transition">
                        Lihat Detail Lengkap ↗
                    </a>
                </div>

                <ol class="relative border-l border-gray-200 ml-3">
                    @foreach($pengajuan->riwayat_lengkap as $riwayat)
                    <li class="mb-8 ml-6">
                        <span class="absolute flex items-center justify-center w-4 h-4 rounded-full -left-2 ring-4 ring-white
                            {{ $riwayat['status'] === 'Selesai' ? 'bg-emerald-500' : ($riwayat['status'] === 'Sedang Diproses' ? 'bg-blue-500' : ($riwayat['status'] === 'Revisi' || $riwayat['status'] === 'Ditolak' ? 'bg-rose-500' : 'bg-gray-300')) }}">
                        </span>
                        <h3 class="flex items-center mb-1 text-sm font-semibold text-gray-900">
                            {{ $riwayat['judul'] }} 
                        </h3>
                        <time class="block mb-2 text-xs font-normal leading-none text-gray-400">
                            {{ $riwayat['waktu'] ? \Carbon\Carbon::parse($riwayat['waktu'])->format('d M Y H:i') : '-' }}
                        </time>
                        <p class="text-xs text-gray-600">
                            <strong>Aktor:</strong> {{ $riwayat['aktor'] }} <br>
                            <strong>Status:</strong> 
                            <span class="{{ $riwayat['status'] === 'Selesai' ? 'text-emerald-600 font-semibold' : ($riwayat['status'] === 'Sedang Diproses' ? 'text-blue-600 font-semibold' : 'text-gray-600') }}">
                                {{ $riwayat['status'] }}
                            </span>
                        </p>
                        @if($riwayat['catatan'])
                            <p class="mt-2 text-xs text-gray-700 bg-gray-50 p-2.5 rounded-lg border border-gray-200">
                                <strong>Catatan:</strong> {{ $riwayat['catatan'] }}
                            </p>
                        @endif
                    </li>
                    @endforeach
                </ol>
            </div>

        </div>
    </div>
</x-app-layout>
