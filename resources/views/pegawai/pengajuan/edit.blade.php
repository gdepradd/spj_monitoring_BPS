@php
    $sedangRevisi = $pengajuan->status?->kode_status === 'REVISI';
@endphp

<x-app-layout :title="$sedangRevisi ? 'Perbaiki Pengajuan' : 'Edit Pengajuan'">
    <div class="max-w-3xl rounded-xl border border-ui-border bg-ui-card p-6">
        @if($sedangRevisi)
            <div class="mb-5 rounded-lg border border-status-revisi/20 bg-status-revisi/10 p-4 text-sm">
                Pengajuan ini berstatus <strong>REVISI</strong>. Setelah disimpan, pengajuan akan diteruskan kembali ke pemeriksa terkait.
            </div>
        @else
            <div class="mb-5 rounded-lg border border-pov-pengajuan/20 bg-pov-pengajuan/10 p-4 text-sm">
                Pengajuan ini belum diproses oleh Verifikator 1 sehingga Anda masih dapat mengubahnya.
            </div>
        @endif

        <form method="POST" action="{{ route('pengajuan.update', $pengajuan) }}" class="space-y-5">
            @csrf
            @method('PUT')

            {{-- Tombol Import SPJ di bagian atas form --}}
            <x-import-spj />

            <div>
                <x-input-label for="tanggal_pengajuan" value="Tanggal Pengajuan" />
                <x-text-input id="tanggal_pengajuan" name="tanggal_pengajuan" type="date" value="{{ old('tanggal_pengajuan', $pengajuan->tanggal_pengajuan->toDateString()) }}" required />
                @error('tanggal_pengajuan')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
            </div>

            <div>
                <x-input-label for="no_form_permintaan_bos" value="No. Form Permintaan BOS *" />
                <x-text-input id="no_form_permintaan_bos" name="no_form_permintaan_bos" type="text" value="{{ old('no_form_permintaan_bos', $pengajuan->no_form_permintaan_bos) }}" placeholder="CONTOH : 123456" required />
                @error('no_form_permintaan_bos')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
            </div>

            {{-- Tim pengaju. Satu orang bisa tergabung di beberapa tim, jadi tim
                 bisa diganti saat merevisi. Bila akun sudah tidak punya tim,
                 nilai lama pengajuan tetap dipertahankan di sisi server dan
                 ditampilkan apa adanya di sini. --}}
            @if($timPengaju->count() === 1)
                <div>
                    <x-input-label value="Tim yang mengajukan SPJ" />
                    <p class="mt-1 font-semibold text-ui-text">{{ $timPengaju->first()->nama_tim }}</p>
                    <p class="mt-1 text-xs text-ui-muted">Diambil otomatis dari tim akun Anda.</p>
                </div>
            @elseif($timPengaju->count() > 1)
                <div>
                    <x-input-label for="id_tim" value="Tim yang mengajukan SPJ" />
                    <select id="id_tim" name="id_tim" required
                            class="mt-1 block w-full rounded-lg border-ui-border bg-ui-card focus:border-pov-pengajuan focus:ring-pov-pengajuan">
                        <option value="">— Pilih tim —</option>
                        @foreach($timPengaju as $tim)
                            <option value="{{ $tim->id_tim }}" @selected((string) old('id_tim', $pengajuan->id_tim) === (string) $tim->id_tim)>{{ $tim->nama_tim }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-ui-muted">Anda tergabung di beberapa tim. Pilih tim yang mengajukan SPJ ini.</p>
                    @error('id_tim')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
                </div>
            @elseif($pengajuan->tim_pengaju)
                <div>
                    <x-input-label value="Tim yang mengajukan SPJ" />
                    <p class="mt-1 font-semibold text-ui-text">{{ $pengajuan->tim_pengaju }}</p>
                </div>
            @endif

            <div>
                <x-input-label for="keterangan" value="Keterangan / Ringkasan Dokumen SPJ" />
                <textarea id="keterangan" name="keterangan" rows="5" required class="mt-1 block w-full rounded-lg border-ui-border bg-ui-card focus:border-pov-pengajuan focus:ring-pov-pengajuan">{{ old('keterangan', $pengajuan->keterangan) }}</textarea>
                @error('keterangan')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
            </div>

            {{-- Daftar penerima & Total Nominal di dalamnya --}}
            <div>
                <x-penerima-pengajuan :penerima="$pengajuan->penerima" :total-nominal="old('total_nominal', $pengajuan->total_nominal)" />
            </div>

            @if($sedangRevisi)
                <div>
                    <x-input-label for="catatan_pengaju" value="Catatan Perbaikan dari Pegawai" />
                    <textarea id="catatan_pengaju" name="catatan_pengaju" rows="4" class="mt-1 block w-full rounded-lg border-ui-border bg-ui-card focus:border-pov-pengajuan focus:ring-pov-pengajuan">{{ old('catatan_pengaju', $pengajuan->catatan_pengaju) }}</textarea>
                    @error('catatan_pengaju')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
                </div>
            @endif

            <div class="flex gap-3">
                <x-primary-button>{{ $sedangRevisi ? 'Kirim Perbaikan' : 'Simpan Perubahan' }}</x-primary-button>
                <a href="{{ route('pengajuan.show', $pengajuan) }}" class="rounded-lg border border-ui-border px-4 py-2 text-sm font-medium">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
