<x-app-layout title="Perbaiki Pengajuan">
    <div class="max-w-3xl rounded-xl border border-ui-border bg-ui-card p-6">
        <div class="mb-5 rounded-lg border border-status-revisi/20 bg-status-revisi/10 p-4 text-sm">
            Pengajuan ini berstatus <strong>REVISI</strong>. Setelah disimpan, status kembali ke <strong>VERIFIKASI_1</strong> sesuai keputusan default pada issue.
        </div>

        <form method="POST" action="{{ route('pengajuan.update', $pengajuan) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <x-input-label for="tanggal_pengajuan" value="Tanggal Pengajuan" />
                <x-text-input id="tanggal_pengajuan" name="tanggal_pengajuan" type="date" value="{{ old('tanggal_pengajuan', $pengajuan->tanggal_pengajuan->toDateString()) }}" required />
                @error('tanggal_pengajuan')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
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
                <x-input-label for="bulan_kegiatan" value="Tanggal Kegiatan" />
                <x-text-input id="bulan_kegiatan" name="bulan_kegiatan" type="date" value="{{ old('bulan_kegiatan', $pengajuan->bulan_kegiatan ? \Carbon\Carbon::parse($pengajuan->bulan_kegiatan)->toDateString() : '') }}" required />
                @error('bulan_kegiatan')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
            </div>

            <div>
                <x-input-label for="nama_penerima" value="Penerima Pembayaran (Opsional jika mengisi Daftar Penerima)" />
                <x-text-input id="nama_penerima" name="nama_penerima" value="{{ old('nama_penerima', $pengajuan->nama_penerima) }}" placeholder="Kosongkan jika ada daftar penerima di bawah" />
                @error('nama_penerima')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
            </div>

            <div>
                <x-input-label for="keterangan" value="Keterangan / Ringkasan Dokumen SPJ" />
                <textarea id="keterangan" name="keterangan" rows="5" required class="mt-1 block w-full rounded-lg border-ui-border bg-ui-card focus:border-pov-pengajuan focus:ring-pov-pengajuan">{{ old('keterangan', $pengajuan->keterangan) }}</textarea>
                @error('keterangan')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
            </div>

            <div>
                <x-input-label for="total_nominal" value="Total Nominal" />
                <x-input-rupiah id="total_nominal" name="total_nominal" :value="old('total_nominal', $pengajuan->total_nominal)" required />
                @error('total_nominal')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
            </div>

            {{-- Daftar penerima ikut bisa diperbaiki saat revisi, termasuk diimpor
                 ulang dari berkas lain. Daftar lama ditulis ulang, bukan ditambah. --}}
            <div>
                <x-penerima-pengajuan :penerima="$pengajuan->penerima" />
            </div>

            <div>
                <x-input-label for="catatan_pengaju" value="Catatan Perbaikan dari Pegawai" />
                <textarea id="catatan_pengaju" name="catatan_pengaju" rows="4" class="mt-1 block w-full rounded-lg border-ui-border bg-ui-card focus:border-pov-pengajuan focus:ring-pov-pengajuan">{{ old('catatan_pengaju', $pengajuan->catatan_pengaju) }}</textarea>
                @error('catatan_pengaju')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
            </div>

            <div class="flex gap-3">
                <x-primary-button>Kirim Perbaikan</x-primary-button>
                <a href="{{ route('pengajuan.show', $pengajuan) }}" class="rounded-lg border border-ui-border px-4 py-2 text-sm font-medium">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
