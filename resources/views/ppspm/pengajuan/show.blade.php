<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-purple-600">
                    Pejabat Penandatangan Surat Perintah Membayar (PPSPM)
                </p>
                <h2 class="text-xl font-bold text-gray-900 leading-tight">
                    PPSPM: {{ $pengajuan->no_pengajuan }}
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Penerbitan SPM dan pemantauan status proses di KPPN.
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
                                <p class="font-medium text-gray-900">{{ $pengajuan->pemohon?->nama_lengkap ?? $pengajuan->user?->name ?? '-' }}</p>
                            </div>
                            <div>
                                <span class="text-xs font-semibold uppercase text-gray-500">Email</span>
                                <p class="font-medium text-gray-900">{{ $pengajuan->user->email ?? '-' }}</p>
                            </div>
                            <div>
                                <span class="text-xs font-semibold uppercase text-gray-500">No. Form Permintaan BOS</span>
                                <p class="font-bold text-gray-900">{{ $pengajuan->no_form_permintaan_bos ?? '-' }}</p>
                            </div>
                            <div>
                                <span class="text-xs font-semibold uppercase text-gray-500">Tim Pengaju</span>
                                <p class="font-bold text-purple-700">{{ $pengajuan->tim_pengaju ?? '-' }}</p>
                            </div>
                            <div>
                                <span class="text-xs font-semibold uppercase text-gray-500">Tanggal Pengajuan</span>
                                <p class="font-medium text-gray-900">{{ \Carbon\Carbon::parse($pengajuan->tanggal_pengajuan)->format('d M Y') }}</p>
                            </div>
                            <div>
                                <span class="text-xs font-semibold uppercase text-gray-500">Metode Pembayaran</span>
                                <p class="mt-1">
                                    <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-1 text-xs font-medium text-gray-800">
                                        {{ $pengajuan->metode_label ?? $pengajuan->metode_pembayaran }}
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

                        {{-- Daftar Penerima --}}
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

                <!-- Kolom Tindakan / Form Keputusan PPSPM -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-200 p-6 flex flex-col justify-between">
                    @php
                        $spp = $pengajuan->bendahara
                            ->where('tahap', 'PENGAJUAN_SPP')
                            ->sortByDesc('id_bendahara')
                            ->first();
                        $dataPpk = $pengajuan->ppk->where('tahap', '!=', 'VERIFIKASI_DANA')->sortByDesc('id_ppk')->first()
                            ?? $pengajuan->ppk->sortByDesc('id_ppk')->first();
                        $ppspmTerakhir = $pengajuan->ppspm->sortByDesc('id_ppspm')->first();
                    @endphp

                    {{-- Informasi Dokumen SPP & PPK --}}
                    <div class="mb-5 rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-900">
                        <h4 class="font-bold mb-2 border-b border-indigo-300 pb-2">Dokumen SPP & Persetujuan PPK</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <p class="text-indigo-700 font-semibold uppercase">Nomor SPP</p>
                                <p class="font-bold text-sm text-gray-900 mt-0.5">{{ $spp?->no_spp ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-indigo-700 font-semibold uppercase">Tanggal SPP</p>
                                <p class="font-bold text-sm text-gray-900 mt-0.5">{{ $spp?->tgl_spp ? \Carbon\Carbon::parse($spp->tgl_spp)->format('d M Y') : '-' }}</p>
                            </div>
                            <div>
                                <p class="text-indigo-700 font-semibold uppercase">Disetujui PPK</p>
                                <p class="font-medium text-gray-900 mt-0.5">{{ $dataPpk?->user->nama_lengkap ?? $dataPpk?->user->name ?? 'PPK' }}</p>
                            </div>
                            <div>
                                <p class="text-indigo-700 font-semibold uppercase">Waktu Persetujuan PPK</p>
                                <p class="font-medium text-gray-900 mt-0.5">{{ $dataPpk?->tanggal_proses ? \Carbon\Carbon::parse($dataPpk->tanggal_proses)->format('d M Y H:i') : '-' }}</p>
                            </div>
                            @if ($dataPpk?->catatan)
                                <div class="sm:col-span-2 pt-2 border-t border-indigo-200">
                                    <p class="text-indigo-700 font-semibold uppercase">Catatan PPK</p>
                                    <p class="font-medium text-gray-900 mt-0.5">{{ $dataPpk->catatan }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- ======================================================= --}}
                    {{-- KASUS 1: KEPUTUSAN PPSPM (PROSES_PPSPM) --}}
                    {{-- ======================================================= --}}
                    @if ($pengajuan->status->kode_status === 'PROSES_PPSPM')
                        <div x-data="{
                            keputusan: '{{ old('keputusan', 'ACC') }}',
                            submitting: false,
                            dasarSpp: @js($spp?->no_spp ?? ''),
                            noSpm: @js(old('no_spm', $spp?->no_spp ?? ''))
                        }">
                            <div class="border-b border-gray-200 pb-3 mb-4">
                                <h3 class="font-bold text-lg text-gray-900">Keputusan PPSPM</h3>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Pilih untuk menyetujui (ACC & Terbitkan SPM) atau mengembalikan untuk direvisi.
                                </p>
                            </div>

                            <form action="{{ route('ppspm.pengajuan.keputusan', $pengajuan->id_pengajuan) }}"
                                  method="POST"
                                  onsubmit="konfirmasiKeputusan(event, this)">
                                @csrf

                                {{-- Pilihan Keputusan: ACC atau REVISI --}}
                                <div class="mb-5">
                                    <label class="block text-xs font-semibold uppercase text-gray-700 mb-2">Pilih Keputusan</label>
                                    <div class="grid grid-cols-2 gap-3">
                                        <button type="button"
                                                @click="keputusan = 'ACC'"
                                                class="flex items-center justify-center gap-2 rounded-xl border-2 p-3.5 text-sm font-bold transition"
                                                :class="keputusan === 'ACC'
                                                    ? 'border-emerald-500 bg-emerald-50 text-emerald-800 shadow-sm'
                                                    : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300'">
                                            <span class="flex h-5 w-5 items-center justify-center rounded-full text-xs"
                                                  :class="keputusan === 'ACC' ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-600'">✓</span>
                                            <span>Setujui (ACC)</span>
                                        </button>

                                        <button type="button"
                                                @click="keputusan = 'REVISI'"
                                                class="flex items-center justify-center gap-2 rounded-xl border-2 p-3.5 text-sm font-bold transition"
                                                :class="keputusan === 'REVISI'
                                                    ? 'border-amber-500 bg-amber-50 text-amber-800 shadow-sm'
                                                    : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300'">
                                            <span class="flex h-5 w-5 items-center justify-center rounded-full text-xs"
                                                  :class="keputusan === 'REVISI' ? 'bg-amber-600 text-white' : 'bg-gray-200 text-gray-600'">⚠️</span>
                                            <span>Minta Revisi</span>
                                        </button>
                                    </div>
                                    <input type="hidden" name="keputusan" :value="keputusan">
                                    @error('keputusan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                </div>

                                {{-- FORM JIKA ACC (TERBITKAN SPM) --}}
                                <div x-show="keputusan === 'ACC'" class="space-y-4">
                                    <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3.5 text-xs text-emerald-900">
                                        💡 <strong>Jika di-ACC:</strong> Nomor SPM diterbitkan dan pengajuan langsung dilanjutkan ke <strong>KPPN</strong>. Pengajuan akan dipantau di tab <em>Pantau Status KPPN</em>.
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label for="no_spm" class="block text-sm font-semibold text-gray-700">No. SPM <span class="text-rose-500">*</span></label>
                                            <input type="text" id="no_spm" name="no_spm" x-model="noSpm" :required="keputusan === 'ACC'"
                                                   class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm">

                                            <template x-if="dasarSpp">
                                                <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                                    <span class="text-gray-500">Dasar: <span class="font-medium text-gray-700" x-text="dasarSpp"></span></span>
                                                    <button type="button" @click="noSpm = dasarSpp" x-show="noSpm !== dasarSpp"
                                                            class="font-semibold text-purple-600 hover:underline">
                                                        Samakan SPP
                                                    </button>
                                                </div>
                                            </template>
                                            @error('no_spm')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                        </div>

                                        <div>
                                            <label for="tgl_spm" class="block text-sm font-semibold text-gray-700">Tanggal SPM <span class="text-rose-500">*</span></label>
                                            <input type="date" id="tgl_spm" name="tgl_spm" value="{{ old('tgl_spm', now()->toDateString()) }}" :required="keputusan === 'ACC'"
                                                   class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm">
                                            @error('tgl_spm')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700">Catatan Penerbitan SPM (Opsional)</label>
                                        <textarea name="catatan" rows="3" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm"
                                                  placeholder="Catatan tambahan untuk KPPN/Bendahara...">{{ old('catatan') }}</textarea>
                                    </div>

                                    <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row gap-3 justify-between items-center">
                                        <a href="{{ route('ppspm.pengajuan.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                                            ← Kembali
                                        </a>

                                        <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-6 shadow transition">
                                            ✓ Setujui (ACC) & Ajukan ke KPPN
                                        </button>
                                    </div>
                                </div>

                                {{-- FORM JIKA REVISI --}}
                                <div x-show="keputusan === 'REVISI'" class="space-y-4" style="display: none;">
                                    <div class="rounded-lg bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900">
                                        ⚠️ <strong>Jika diminta Revisi:</strong> Pengajuan akan dikembalikan ke pengaju. Setelah diperbaiki pengaju, berkas akan <strong>diperiksa kembali oleh PPK</strong> untuk disetujui kembali dengan data yang sama.
                                    </div>

                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700">Alasan Revisi / Catatan Perbaikan <span class="text-rose-500">*</span></label>
                                        <textarea name="catatan" rows="4" :required="keputusan === 'REVISI'"
                                                  class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 sm:text-sm"
                                                  placeholder="Jelaskan hal-hal yang perlu diperbaiki oleh pengaju...">{{ old('catatan') }}</textarea>
                                        @error('catatan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                    </div>

                                    <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row gap-3 justify-between items-center">
                                        <a href="{{ route('ppspm.pengajuan.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                                            ← Kembali
                                        </a>

                                        <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold py-2.5 px-6 shadow transition">
                                            ⚠️ Kembalikan Pengajuan (Minta Revisi)
                                        </button>
                                    </div>
                                </div>

                            </form>
                        </div>

                    {{-- ======================================================= --}}
                    {{-- KASUS 2: PANTAU STATUS KPPN (PROSES_KPPN) --}}
                    {{-- ======================================================= --}}
                    @elseif ($pengajuan->status->kode_status === 'PROSES_KPPN')
                        <div x-data="{
                            keputusanKppn: '{{ old('keputusan', 'ACC_KPPN') }}',
                            submitting: false
                        }">
                            <div class="border-b border-blue-200 pb-3 mb-4">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-100 text-blue-700 text-sm font-bold">👁️</span>
                                    <h3 class="font-bold text-lg text-blue-900">Pantau Status KPPN</h3>
                                </div>
                                <p class="text-xs text-blue-700 mt-1">
                                    Pengajuan ini telah disetujui PPSPM dan sedang dalam proses di KPPN. Tentukan hasil akhir dari KPPN di bawah.
                                </p>
                            </div>

                            {{-- Informasi SPM yang diajukan ke KPPN --}}
                            <div class="mb-4 rounded-lg bg-blue-50 border border-blue-200 p-4 text-xs text-blue-900 space-y-2">
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <p class="font-semibold text-blue-700 uppercase">No. SPM Diterbitkan</p>
                                        <p class="font-bold text-sm text-gray-900 mt-0.5">{{ $ppspmTerakhir?->no_spm ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-blue-700 uppercase">Tanggal SPM</p>
                                        <p class="font-bold text-sm text-gray-900 mt-0.5">{{ $ppspmTerakhir?->tgl_spm ? \Carbon\Carbon::parse($ppspmTerakhir->tgl_spm)->format('d M Y') : '-' }}</p>
                                    </div>
                                </div>
                            </div>

                            <form action="{{ route('ppspm.pengajuan.kppn-keputusan', $pengajuan->id_pengajuan) }}"
                                  method="POST"
                                  onsubmit="konfirmasiKeputusan(event, this)">
                                @csrf

                                {{-- Pilihan Tombol Aksi KPPN --}}
                                <div class="mb-5">
                                    <label class="block text-xs font-semibold uppercase text-gray-700 mb-2">Hasil Proses di KPPN</label>
                                    <div class="grid grid-cols-2 gap-3">
                                        <button type="button"
                                                @click="keputusanKppn = 'ACC_KPPN'"
                                                class="flex items-center justify-center gap-2 rounded-xl border-2 p-3.5 text-sm font-bold transition text-left"
                                                :class="keputusanKppn === 'ACC_KPPN'
                                                    ? 'border-emerald-500 bg-emerald-50 text-emerald-800 shadow-sm'
                                                    : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300'">
                                            <span class="flex h-5 w-5 items-center justify-center rounded-full text-xs"
                                                  :class="keputusanKppn === 'ACC_KPPN' ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-600'">✓</span>
                                            <span>{{ $pengajuan->metode_pembayaran === 'LS_PIHAK_KETIGA' ? 'ACC KPPN (Selesai)' : 'ACC KPPN (Ke Bendahara)' }}</span>
                                        </button>

                                        <button type="button"
                                                @click="keputusanKppn = 'REVISI_KPPN'"
                                                class="flex items-center justify-center gap-2 rounded-xl border-2 p-3.5 text-sm font-bold transition text-left"
                                                :class="keputusanKppn === 'REVISI_KPPN'
                                                    ? 'border-rose-500 bg-rose-50 text-rose-800 shadow-sm'
                                                    : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300'">
                                            <span class="flex h-5 w-5 items-center justify-center rounded-full text-xs"
                                                  :class="keputusanKppn === 'REVISI_KPPN' ? 'bg-rose-600 text-white' : 'bg-gray-200 text-gray-600'">✕</span>
                                            <span>Revisi oleh KPPN</span>
                                        </button>
                                    </div>
                                    <input type="hidden" name="keputusan" :value="keputusanKppn">
                                    @error('keputusan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                </div>

                                {{-- FORM ACC KPPN --}}
                                <div x-show="keputusanKppn === 'ACC_KPPN'" class="space-y-4">
                                    <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3.5 text-xs text-emerald-900">
                                        @if ($pengajuan->metode_pembayaran === 'LS_PIHAK_KETIGA')
                                            🎉 <strong>ACC KPPN (LS Pihak Ketiga):</strong> Surat Perintah Pencairan Dana (SP2D) telah terbit dari KPPN. Karena metode ini adalah LS Pihak Ketiga, status pengajuan langsung menjadi <strong>SELESAI</strong>.
                                        @else
                                            ✅ <strong>ACC KPPN (LS Bendahara):</strong> Surat Perintah Pencairan Dana (SP2D) telah terbit dari KPPN. Pengajuan akan <strong>diteruskan ke Bendahara</strong> untuk konfirmasi dan pencairan dana kepada penerima.
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label for="no_sp2d" class="block text-sm font-semibold text-gray-700">Nomor SP2D (Opsional)</label>
                                            <input type="text" id="no_sp2d" name="no_sp2d" value="{{ old('no_sp2d') }}"
                                                   placeholder="Contoh: 24019..."
                                                   class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm">
                                            @error('no_sp2d')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                        </div>

                                        <div>
                                            <label for="tgl_sp2d" class="block text-sm font-semibold text-gray-700">Tanggal SP2D (Opsional)</label>
                                            <input type="date" id="tgl_sp2d" name="tgl_sp2d" value="{{ old('tgl_sp2d', now()->toDateString()) }}"
                                                   class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm">
                                            @error('tgl_sp2d')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700">Catatan Penyelesaian (Opsional)</label>
                                        <textarea name="catatan" rows="2" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 sm:text-sm"
                                                  placeholder="Catatan SP2D atau keterangan selesai...">{{ old('catatan') }}</textarea>
                                    </div>

                                    <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row gap-3 justify-between items-center">
                                        <a href="{{ route('ppspm.pengajuan.index', ['tab' => 'kppn']) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                                            ← Kembali
                                        </a>

                                        <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-6 shadow transition">
                                            {{ $pengajuan->metode_pembayaran === 'LS_PIHAK_KETIGA' ? '✓ ACC KPPN (Pengajuan Selesai)' : '✓ ACC KPPN (Teruskan ke Bendahara)' }}
                                        </button>
                                    </div>
                                </div>

                                {{-- FORM REVISI OLEH KPPN --}}
                                <div x-show="keputusanKppn === 'REVISI_KPPN'" class="space-y-4" style="display: none;">
                                    <div class="rounded-lg bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-900">
                                        ⚠️ <strong>Revisi oleh KPPN:</strong> Pengajuan akan dikembalikan ke pengaju. Setelah diperbaiki pengaju, berkas akan <strong>diperiksa kembali oleh PPK</strong> untuk disetujui kembali dengan data yang sama.
                                    </div>

                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700">Catatan Revisi dari KPPN <span class="text-rose-500">*</span></label>
                                        <textarea name="catatan" rows="4" :required="keputusanKppn === 'REVISI_KPPN'"
                                                  class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-rose-500 focus:ring-rose-500 sm:text-sm"
                                                  placeholder="Tuliskan catatan atau alasan pengembalian/revisi dari KPPN...">{{ old('catatan') }}</textarea>
                                        @error('catatan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                    </div>

                                    <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row gap-3 justify-between items-center">
                                        <a href="{{ route('ppspm.pengajuan.index', ['tab' => 'kppn']) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                                            ← Kembali
                                        </a>

                                        <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold py-2.5 px-6 shadow transition">
                                            ✕ Kembalikan (Revisi oleh KPPN)
                                        </button>
                                    </div>
                                </div>

                            </form>
                        </div>

                    {{-- ======================================================= --}}
                    {{-- KASUS 3: STATUS SELESAI --}}
                    {{-- ======================================================= --}}
                    @elseif ($pengajuan->status->kode_status === 'SELESAI')
                        <div class="py-6 text-center space-y-4">
                            <div class="inline-flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 text-3xl font-bold">
                                ✓
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-900 text-lg">Pengajuan Telah Selesai</h4>
                                <p class="text-sm text-gray-500 mt-1">
                                    Seluruh tahapan dari verifikasi, SPP, SPM hingga pencairan KPPN telah selesai.
                                </p>
                            </div>

                            @if ($ppspmTerakhir?->no_sp2d)
                                <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-4 text-xs text-left text-emerald-900 max-w-sm mx-auto">
                                    <p><strong>No. SP2D:</strong> {{ $ppspmTerakhir->no_sp2d }}</p>
                                    <p class="mt-1"><strong>Tgl. SP2D:</strong> {{ $ppspmTerakhir->tgl_sp2d ? \Carbon\Carbon::parse($ppspmTerakhir->tgl_sp2d)->format('d M Y') : '-' }}</p>
                                    @if ($ppspmTerakhir->catatan)
                                        <p class="mt-1"><strong>Catatan:</strong> {{ $ppspmTerakhir->catatan }}</p>
                                    @endif
                                </div>
                            @endif

                            <div class="pt-2">
                                <a href="{{ route('ppspm.pengajuan.index', ['tab' => 'selesai']) }}"
                                   class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    ← Kembali ke Daftar Pengajuan
                                </a>
                            </div>
                        </div>

                    {{-- ======================================================= --}}
                    {{-- KASUS 3B: MENUNGGU PENCAIRAN OLEH BENDAHARA (LS BENDAHARA) --}}
                    {{-- ======================================================= --}}
                    @elseif ($pengajuan->status->kode_status === 'PROSES_KONFIRMASI_BENDAHARA')
                        <div class="py-6 text-center space-y-4">
                            <div class="inline-flex h-16 w-16 items-center justify-center rounded-full bg-blue-100 text-blue-600 text-3xl font-bold">
                                ✓
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-900 text-lg">Diteruskan ke Bendahara</h4>
                                <p class="text-sm text-gray-500 mt-1">
                                    KPPN telah menyetujui (SP2D terbit). Saat ini menunggu <strong>Bendahara</strong> melakukan pencairan dana kepada penerima.
                                </p>
                            </div>

                            @if ($ppspmTerakhir?->no_sp2d)
                                <div class="rounded-lg bg-blue-50 border border-blue-200 p-4 text-xs text-left text-blue-900 max-w-sm mx-auto">
                                    <p><strong>No. SP2D:</strong> {{ $ppspmTerakhir->no_sp2d }}</p>
                                    <p class="mt-1"><strong>Tgl. SP2D:</strong> {{ $ppspmTerakhir->tgl_sp2d ? \Carbon\Carbon::parse($ppspmTerakhir->tgl_sp2d)->format('d M Y') : '-' }}</p>
                                    @if ($ppspmTerakhir->catatan)
                                        <p class="mt-1"><strong>Catatan:</strong> {{ $ppspmTerakhir->catatan }}</p>
                                    @endif
                                </div>
                            @endif

                            <div class="pt-2">
                                <a href="{{ route('ppspm.pengajuan.index', ['tab' => 'selesai']) }}"
                                   class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    ← Kembali ke Daftar Pengajuan
                                </a>
                            </div>
                        </div>

                    {{-- ======================================================= --}}
                    {{-- KASUS 4: STATUS REVISI --}}
                    {{-- ======================================================= --}}
                    @elseif ($pengajuan->status->kode_status === 'REVISI')
                        <div class="py-6 text-center space-y-4">
                            <div class="inline-flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 text-amber-600 text-3xl font-bold">
                                ⏳
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-900 text-lg">Dalam Tahap Perbaikan oleh Pengaju</h4>
                                <p class="text-sm text-gray-500 mt-1">
                                    Pengajuan sedang diperbaiki oleh pihak pengaju. Setelah diperbaiki, berkas akan diteruskan ke PPK untuk diperiksa kembali.
                                </p>
                            </div>

                            @if ($ppspmTerakhir?->catatan)
                                <div class="rounded-lg bg-amber-50 border border-amber-200 p-4 text-xs text-left text-amber-900 max-w-md mx-auto">
                                    <p class="font-semibold text-amber-800 uppercase">Catatan Revisi Terakhir:</p>
                                    <p class="mt-1 italic">"{{ $ppspmTerakhir->catatan }}"</p>
                                </div>
                            @endif

                            <div class="pt-2">
                                <a href="{{ route('ppspm.pengajuan.index', ['tab' => 'revisi']) }}"
                                   class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    ← Kembali ke Daftar Pengajuan
                                </a>
                            </div>
                        </div>

                    {{-- ======================================================= --}}
                    {{-- KASUS 5: STATUS LAIN --}}
                    {{-- ======================================================= --}}
                    @else
                        <div class="py-8 text-center space-y-4">
                            <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-500 text-xl font-bold">
                                ℹ️
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-900 text-base">Tidak Memerlukan Tindakan PPSPM</h4>
                                <p class="text-sm text-gray-500 mt-1">
                                    Status pengajuan saat ini adalah <span class="font-semibold text-gray-800">{{ $pengajuan->status->nama_status }}</span>.
                                </p>
                            </div>
                            <div class="pt-4">
                                <a href="{{ route('ppspm.pengajuan.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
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
                        @if(!empty($riwayat['dokumen']))
                            <div class="mt-2 text-xs text-gray-600 bg-gray-50 p-2.5 rounded-lg border border-gray-200">
                                @foreach($riwayat['dokumen'] as $docKey => $docVal)
                                    <div><strong>{{ $docKey }}:</strong> {{ $docVal }}</div>
                                @endforeach
                            </div>
                        @endif
                        @if($riwayat['catatan'])
                            <p class="mt-2 text-xs text-gray-700 bg-amber-50 p-2.5 rounded-lg border border-amber-200">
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
