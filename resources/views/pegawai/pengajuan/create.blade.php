
<x-app-layout title="Ajukan Pembayaran">
    <div class="max-w-3xl rounded-xl border border-ui-border bg-ui-card p-6">
        <h2 class="text-xl font-bold">Form Pengajuan Pembayaran</h2>
        <div class="mt-4 rounded-lg border border-status-pending/20 bg-status-pending/10 p-4 text-sm text-ui-text">
            <strong>Catatan:</strong> versi aplikasi ini tidak menggunakan upload berkas. Tuliskan ringkasan dokumen SPJ pada kolom keterangan.
        </div>
        
        <form method="POST" action="{{ route('pengajuan.store') }}" class="mt-6 space-y-5">
            
            @csrf

            {{-- Tombol Import SPJ di bagian atas form --}}
            <x-import-spj />

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">Tanggal Pengajuan</label>
                <input type="text" value="{{ \Carbon\Carbon::now()->format('d/m/y') }}" class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 shadow-sm cursor-not-allowed" disabled>
                <input type="hidden" name="tanggal_pengajuan" value="{{ \Carbon\Carbon::now()->format('Y-m-d') }}">
            </div>

            <div>
                <x-input-label for="no_form_permintaan_bos" value="No. Form Permintaan BOS *" />
                <x-text-input id="no_form_permintaan_bos" name="no_form_permintaan_bos" type="text" value="{{ old('no_form_permintaan_bos') }}" placeholder="CONTOH : 123456" required />
                @error('no_form_permintaan_bos')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
            </div>
            {{-- Tim pengaju. Semua pengajuan wajib atas nama Tim Kerja --}}
            @if($timPengaju->count() === 1)
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Tim yang mengajukan SPJ <span class="text-red-500">*</span></label>
                    <p class="mt-1 font-semibold text-ui-text">{{ $timPengaju->first()->nama_tim }}</p>
                    <input type="hidden" name="id_tim" value="{{ $timPengaju->first()->id_tim }}">
                    <p class="mt-1 text-xs text-ui-muted">Pengajuan atas nama {{ $timPengaju->first()->nama_tim }}.</p>
                </div>
            @else
                <div class="mb-4">
                    <label for="id_tim" class="block text-sm font-medium text-gray-700">Tim yang mengajukan SPJ <span class="text-red-500">*</span></label>
                    <select id="id_tim" name="id_tim" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">— Pilih Tim Pengaju —</option>
                        @foreach($timPengaju as $tim)
                            <option value="{{ $tim->id_tim }}" @selected((string) old('id_tim', '') === (string) $tim->id_tim)>{{ $tim->nama_tim }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-ui-muted">Pengajuan harus atas nama Tim Kerja.</p>
                    @error('id_tim') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>
            @endif

            <div>
                <x-input-label for="keterangan" value="Keterangan / Uraian Pengajuan SPJ (Sesuai SPJ)" />
                <textarea id="keterangan" name="keterangan" rows="5" required class="mt-1 block w-full rounded-lg border-ui-border bg-ui-card focus:border-pov-pengajuan focus:ring-pov-pengajuan">{{ old('keterangan') }}</textarea>
                @error('keterangan')<p class="mt-1 text-sm text-status-rejected">{{ $message }}</p>@enderror
            </div>

            {{-- Daftar penerima pembayaran & Total Nominal di dalamnya --}}
            <div>
                <x-penerima-pengajuan :total-nominal="old('total_nominal')" />
            </div>

            <div class="flex gap-3">
                <x-primary-button>Kirim Pengajuan</x-primary-button>
                <a href="{{ route('pengajuan.index') }}" class="rounded-lg border border-ui-border px-4 py-2 text-sm font-medium">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
