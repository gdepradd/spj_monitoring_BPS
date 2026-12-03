<x-app-layout title="Detail Verifikasi Pengajuan">

    @php
        /*
        |--------------------------------------------------------------------------
        | Ambil riwayat masing-masing tahap verifikasi
        |--------------------------------------------------------------------------
        */

        $verifikasi1 = $pengajuan->verifikasi->where('tahap', 1)->sortByDesc('id_verifikasi')->first();

        $verifikasi2 = $pengajuan->verifikasi->where('tahap', 2)->sortByDesc('id_verifikasi')->first();

        $verifikasiPpk = $pengajuan->ppk->where('tahap', 'VERIFIKASI_DANA')->sortByDesc('id_ppk')->first();

        $urutanVerifikator = (int) auth()->user()->urutan_verifikator;
    @endphp


    <div class="grid gap-6 xl:grid-cols-3">

        {{-- ========================================================= --}}
        {{-- KOLOM UTAMA --}}
        {{-- ========================================================= --}}
        <div class="space-y-6 xl:col-span-2">

            {{-- ===================================================== --}}
            {{-- INFORMASI PENGAJUAN --}}
            {{-- ===================================================== --}}
            <section class="overflow-hidden rounded-xl
                       border border-ui-border bg-ui-card">

                <div
                    class="flex flex-col gap-4 border-b
                           border-ui-border p-6
                           sm:flex-row sm:items-start
                           sm:justify-between">

                    <div>

                        <!-- <p class="text-sm text-ui-muted">
                            Nomor Pengajuan
                        </p> -->
<!-- 
                        <h2 class="mt-1 text-xl font-bold text-gray-900">
                            {{ $pengajuan->no_pengajuan }}
                        </h2> -->

                        <p class="mt-2 text-sm text-ui-muted">
                            Verifikasi Tahap {{ $urutanVerifikator }}
                        </p>

                    </div>


                    @if ($pengajuan->status)
                        <span
                            class="inline-flex w-fit rounded-full
                                   border border-amber-200
                                   bg-amber-50 px-3 py-1
                                   text-xs font-semibold text-amber-700">
                            {{ $pengajuan->status->nama_status }}
                        </span>
                    @endif

                </div>


                <div class="p-6">

                    <dl class="grid gap-6 sm:grid-cols-2">

                        <div>
                            <dt
                                class="text-xs font-semibold uppercase
                                       tracking-wide text-ui-muted">
                                Tanggal Pengajuan
                            </dt>

                            <dd class="mt-1.5 text-sm font-medium text-gray-900">
                                {{ \Carbon\Carbon::parse($pengajuan->tanggal_pengajuan)->format('d M Y') }}
                            </dd>
                        </div>


                        <div>
                            <dt
                                class="text-xs font-semibold uppercase
                                       tracking-wide text-ui-muted">
                                Total Nominal
                            </dt>

                            <dd class="mt-1.5 text-lg font-bold text-gray-900">
                                Rp
                                {{ number_format((float) $pengajuan->total_nominal, 0, ',', '.') }}
                            </dd>
                        </div>


                        <!-- <div class="sm:col-span-2">
                            <dt
                                class="text-xs font-semibold uppercase
                                       tracking-wide text-ui-muted">
                                Perihal
                            </dt>

                            <dd class="mt-1.5 text-sm text-gray-900">
                                {{ $pengajuan->perihal ?? '-' }}
                            </dd>
                        </div> -->
                        <div>
                        <dt class="text-xs font-medium uppercase text-ui-muted">
                            Tim Pengaju
                        </dt>

                        <dd class="mt-1">
                            {{ $pengajuan->tim_pengaju ?? '-' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase text-ui-muted">
                            Bulan Kegiatan
                        </dt>

                        <dd class="mt-1">
                            {{ $pengajuan->bulan_kegiatan ? \Carbon\Carbon::parse($pengajuan->bulan_kegiatan)->translatedFormat('F Y') : '-' }}
                        </dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium uppercase text-ui-muted">
                            Penerima Pembayaran
                        </dt>

                        <dd class="mt-1 font-semibold">
                            {{ $pengajuan->nama_penerima ?? '-' }}
                        </dd>
                    </div>    

                    {{-- Daftar penerima dari pengaju, bila SPJ ini dibayarkan ke
                         beberapa orang. Tidak dirender bila daftarnya kosong. --}}
                    <div class="sm:col-span-2">
                        <x-tabel-penerima :penerima="$pengajuan->penerima" :total="$pengajuan->total_nominal" />
                    </div>

                        <div class="sm:col-span-2">

                            <dt
                                class="text-xs font-semibold uppercase
                                       tracking-wide text-ui-muted">
                                Keterangan
                            </dt>

                            <dd
                                class="mt-2 rounded-lg bg-gray-50
                                       p-4 text-sm leading-relaxed
                                       text-gray-700">
                                {{ $pengajuan->keterangan ?? '-' }}
                            </dd>

                        </div>


                        @if ($pengajuan->catatan_pengaju)
                            <div class="sm:col-span-2">

                                <dt
                                    class="text-xs font-semibold uppercase
                                           tracking-wide text-ui-muted">
                                    Catatan Pengaju
                                </dt>

                                <dd
                                    class="mt-2 rounded-lg
                                           border border-orange-200
                                           bg-orange-50 p-4
                                           text-sm text-orange-800">
                                    {{ $pengajuan->catatan_pengaju }}
                                </dd>

                            </div>
                        @endif

                    </dl>

                </div>

            </section>



            {{-- ===================================================== --}}
            {{-- INFORMASI PENGAJU --}}
            {{-- ===================================================== --}}
            <section class="overflow-hidden rounded-xl
                       border border-ui-border bg-ui-card">

                <div class="border-b border-ui-border p-6">

                    <h3 class="font-semibold text-gray-900">
                        Informasi Pengaju
                    </h3>

                    <p class="mt-1 text-sm text-ui-muted">
                        Data pegawai yang mengajukan pembayaran.
                    </p>

                </div>


                <div class="p-6">

                    <div class="grid gap-5 sm:grid-cols-2">

                        <div>
                            <p
                                class="text-xs font-semibold uppercase
                                       tracking-wide text-ui-muted">
                                Nama Lengkap
                            </p>

                            <p class="mt-1.5 font-semibold text-gray-900">
                                {{ $pengajuan->pemohon?->nama_lengkap ?? '-' }}
                            </p>
                        </div>


                        <div>
                            <p
                                class="text-xs font-semibold uppercase
                                       tracking-wide text-ui-muted">
                                Email
                            </p>

                            <p class="mt-1.5 text-sm text-gray-700">
                                {{ $pengajuan->pemohon?->email ?? '-' }}
                            </p>
                        </div>

                    </div>

                </div>

            </section>



            {{-- ===================================================== --}}
            {{-- FORM KEPUTUSAN --}}
            {{-- ===================================================== --}}
            <section class="overflow-hidden rounded-xl
                       border border-ui-border bg-ui-card"
                x-data="{
                    keputusan: '{{ old('id_status_verifikasi', '') }}',
                    submitting: false
                }">

                <div class="border-b border-ui-border p-6">

                    <div
                        class="flex flex-col gap-2
                               sm:flex-row sm:items-center
                               sm:justify-between">

                        <div>

                            <h3 class="font-semibold text-gray-900">
                                Keputusan Verifikasi
                            </h3>

                            <p class="mt-1 text-sm text-ui-muted">
                                Berikan keputusan untuk Verifikasi Tahap
                                {{ $urutanVerifikator }}.
                            </p>

                        </div>


                        <span
                            class="inline-flex w-fit rounded-full
                                   bg-green-50 px-3 py-1
                                   text-xs font-semibold text-green-700">
                            Verifikator {{ $urutanVerifikator }}
                        </span>

                    </div>

                </div>


                <form action="{{ route('verifikator.pengajuan.keputusan', $pengajuan->id_pengajuan) }}" method="POST" onsubmit="konfirmasiKeputusan(event, this)">

                    @csrf


                    {{-- ============================================= --}}
                    {{-- PILIHAN KEPUTUSAN --}}
                    {{-- ============================================= --}}
                    <div>

                        <label class="text-sm font-semibold text-gray-700">
                            Pilih Keputusan
                            <span class="text-red-500">*</span>
                        </label>


                        <div class="mt-4 grid gap-4 md:grid-cols-3">

                            {{-- ===================================== --}}
                            {{-- ACC = ID 2 --}}
                            {{-- ===================================== --}}
                            <label
                                class="cursor-pointer rounded-xl border-2 p-5 transition shadow-sm"
                                :class="keputusan == '2' ?
                                    'border-emerald-700 bg-emerald-600 text-white ring-2 ring-emerald-400 shadow-md' :
                                    'border-emerald-400 bg-emerald-50/80 text-emerald-950 hover:bg-emerald-100'">

                                <input type="radio" name="id_status_verifikasi" value="2" x-model="keputusan"
                                    class="sr-only" required>

                                <div class="flex items-start gap-3">
                                    <div
                                        class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full font-bold transition text-base"
                                        :class="keputusan == '2' ? 'bg-white text-emerald-700 shadow-sm' : 'bg-emerald-200 text-emerald-800'">
                                        ✓
                                    </div>

                                    <div>
                                        <p class="text-base font-bold"
                                           :class="keputusan == '2' ? 'text-white font-black' : 'text-emerald-950'">
                                            ACC
                                        </p>
                                        <p class="mt-1 text-xs"
                                           :class="keputusan == '2' ? 'text-emerald-100 font-medium' : 'text-emerald-800'">
                                            @if ($urutanVerifikator === 2)
                                                Lolos verifikasi dan diteruskan ke PPK untuk verifikasi ketersediaan dana.
                                            @else
                                                Lolos verifikasi dan lanjut ke Verifikator 2.
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </label>

                            {{-- ===================================== --}}
                            {{-- REVISI = ID 3 --}}
                            {{-- ===================================== --}}
                            <label
                                class="cursor-pointer rounded-xl border-2 p-5 transition shadow-sm"
                                :class="keputusan == '3' ?
                                    'border-amber-600 bg-amber-500 text-white ring-2 ring-amber-300 shadow-md' :
                                    'border-amber-400 bg-amber-50/80 text-amber-950 hover:bg-amber-100'">

                                <input type="radio" name="id_status_verifikasi" value="3" x-model="keputusan"
                                    class="sr-only" required>

                                <div class="flex items-start gap-3">
                                    <div
                                        class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full font-bold transition text-base"
                                        :class="keputusan == '3' ? 'bg-white text-amber-700 shadow-sm' : 'bg-amber-200 text-amber-800'">
                                        !
                                    </div>

                                    <div>
                                        <p class="text-base font-bold"
                                           :class="keputusan == '3' ? 'text-white font-black' : 'text-amber-950'">
                                            Revisi
                                        </p>
                                        <p class="mt-1 text-xs"
                                           :class="keputusan == '3' ? 'text-amber-100 font-medium' : 'text-amber-800'">
                                            Kembalikan pengajuan kepada pegawai untuk diperbaiki.
                                        </p>
                                    </div>
                                </div>
                            </label>

                            {{-- ===================================== --}}
                            {{-- TOLAK = ID 4 --}}
                            {{-- ===================================== --}}
                            <label
                                class="cursor-pointer rounded-xl border-2 p-5 transition shadow-sm"
                                :class="keputusan == '4' ?
                                    'border-rose-700 bg-rose-600 text-white ring-2 ring-rose-300 shadow-md' :
                                    'border-rose-400 bg-rose-50/80 text-rose-950 hover:bg-rose-100'">

                                <input type="radio" name="id_status_verifikasi" value="4" x-model="keputusan"
                                    class="sr-only" required>

                                <div class="flex items-start gap-3">
                                    <div
                                        class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full font-bold transition text-base"
                                        :class="keputusan == '4' ? 'bg-white text-rose-700 shadow-sm' : 'bg-rose-200 text-rose-800'">
                                        ✕
                                    </div>

                                    <div>
                                        <p class="text-base font-bold"
                                           :class="keputusan == '4' ? 'text-white font-black' : 'text-rose-950'">
                                            Tolak
                                        </p>
                                        <p class="mt-1 text-xs"
                                           :class="keputusan == '4' ? 'text-rose-100 font-medium' : 'text-rose-800'">
                                            Pengajuan ditolak secara permanen dan proses dihentikan.
                                        </p>
                                    </div>
                                </div>
                            </label>

                        </div>


                        @error('id_status_verifikasi')
                            <p class="mt-3 text-sm text-red-600">
                                {{ $message }}
                            </p>
                        @enderror

                    </div>



                    {{-- ============================================= --}}
                    {{-- CATATAN --}}
                    {{-- ============================================= --}}
                    <div class="mt-7">

                        <label for="catatan" class="text-sm font-semibold text-gray-700">
                            Catatan

                            <span
                                x-show="
                                    keputusan == '3'
                                    || keputusan == '4'
                                "
                                class="text-red-500">
                                *
                            </span>
                        </label>


                        <p class="mt-1 text-xs text-ui-muted">

                            Catatan wajib diisi apabila keputusan
                            <strong>Revisi</strong> atau
                            <strong>Tolak</strong>.

                        </p>


                        <textarea id="catatan" name="catatan" rows="5"
                            :required="keputusan == '3' ||
                                keputusan == '4'"
                            class="mt-3 block w-full
                                   rounded-lg border-gray-300
                                   shadow-sm
                                   focus:border-green-500
                                   focus:ring-green-500"
                            placeholder="Tuliskan catatan verifikasi...">{{ old('catatan') }}</textarea>


                        @error('catatan')
                            <p class="mt-2 text-sm text-red-600">
                                {{ $message }}
                            </p>
                        @enderror

                    </div>



                    {{-- ============================================= --}}
                    {{-- INFORMASI ALUR --}}
                    {{-- ============================================= --}}
                    <div x-show="keputusan" class="mt-6 rounded-lg border p-4"
                        :class="{
                            'border-emerald-300 bg-emerald-50': keputusan == '2',
                            'border-amber-300 bg-amber-50': keputusan == '3',
                            'border-rose-300 bg-rose-50': keputusan == '4'
                        }">

                        <template x-if="keputusan == '2'">
                            <p class="text-sm text-emerald-800">
                                @if ($urutanVerifikator === 1)
                                    Setelah disetujui, pengajuan akan diteruskan ke <strong>Verifikator 2</strong>.
                                @else
                                    Setelah disetujui, pengajuan akan diteruskan ke <strong>Pejabat Pembuat Komitmen (PPK)</strong> untuk verifikasi ketersediaan dana.
                                @endif
                            </p>
                        </template>

                        <template x-if="keputusan == '3'">
                            <p class="text-sm text-amber-800">
                                Pengajuan akan dikembalikan kepada pegawai untuk diperbaiki sesuai catatan verifikator.
                            </p>
                        </template>

                        <template x-if="keputusan == '4'">
                            <p class="text-sm text-rose-800">
                                Pengajuan akan berstatus <strong>Ditolak</strong> dan proses dihentikan.
                            </p>
                        </template>
                    </div>

                    {{-- ============================================= --}}
                    {{-- TOMBOL --}}
                    {{-- ============================================= --}}
                    <div
                        class="mt-7 flex flex-col gap-4
                               border-t border-ui-border pt-6
                               sm:flex-row sm:items-center
                               sm:justify-between">

                        <a href="{{ route('verifikator.pengajuan.index') }}"
                            class="inline-flex items-center
                                   justify-center rounded-lg
                                   border border-gray-300
                                   bg-white px-4 py-2.5
                                   text-sm font-semibold
                                   text-gray-700 transition
                                   hover:bg-gray-50">
                            ← Kembali
                        </a>

                        <button type="submit" :disabled="!keputusan || submitting"
                            class="inline-flex items-center justify-center rounded-lg px-6 py-2.5 text-sm font-bold text-white shadow transition disabled:cursor-not-allowed disabled:bg-gray-300"
                            :class="{
                                'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-200': keputusan == '2',
                                'bg-amber-500 hover:bg-amber-600 shadow-amber-200': keputusan == '3',
                                'bg-rose-600 hover:bg-rose-700 shadow-rose-200': keputusan == '4',
                                'bg-gray-400': !keputusan
                            }">

                            <span x-show="!submitting" class="flex items-center gap-2">
                                <span x-show="keputusan == '2'">✓ Simpan Keputusan (ACC)</span>
                                <span x-show="keputusan == '3'">! Simpan Keputusan (Revisi)</span>
                                <span x-show="keputusan == '4'">✕ Simpan Keputusan (Tolak)</span>
                                <span x-show="!keputusan">Simpan Keputusan</span>
                            </span>

                            <span x-show="submitting">
                                Menyimpan...
                            </span>
                        </button>
                    </div>

                </form>

            </section>

        </div>



        {{-- ========================================================= --}}
        {{-- TIMELINE --}}
        {{-- ========================================================= --}}
        <aside>

            <div class="rounded-xl border border-ui-border
                       bg-ui-card p-6">

                <div>

                    <h3 class="font-semibold text-gray-900">
                        Timeline Verifikasi
                    </h3>

                    <p class="mt-1 text-xs text-ui-muted">
                        Riwayat proses verifikasi pengajuan.
                    </p>

                </div>


                <div class="mt-6">

                    {{-- ============================================= --}}
                    {{-- PENGAJUAN DIBUAT --}}
                    {{-- ============================================= --}}
                    <x-timeline-item label="Pengajuan Dibuat" status="SELESAI" :aktif="false" :waktu="$pengajuan->created_at"
                        :catatan="$pengajuan->catatan_pengaju" />


                    {{-- ============================================= --}}
                    {{-- VERIFIKATOR 1 --}}
                    {{-- ============================================= --}}
                    <x-timeline-item :label="'Verifikator 1' .
                        ($verifikasi1?->verifikator ? ' (' . $verifikasi1->verifikator->nama_lengkap . ')' : '')" :status="$verifikasi1?->statusVerifikasi" :aktif="$pengajuan->isTahapAktif('VERIFIKASI_1') ||
                        ($pengajuan->isTahapAktif('DIAJUKAN') && !$verifikasi1)" :waktu="$verifikasi1?->tanggal_verifikasi"
                        :catatan="$verifikasi1?->catatan" />


                    {{-- ============================================= --}}
                    {{-- VERIFIKATOR 2 --}}
                    {{-- ============================================= --}}
                    <x-timeline-item :label="'Verifikator 2' .
                        ($verifikasi2?->verifikator ? ' (' . $verifikasi2->verifikator->nama_lengkap . ')' : '')" :status="$verifikasi2?->statusVerifikasi" :aktif="$pengajuan->isTahapAktif('VERIFIKASI_2')" :waktu="$verifikasi2?->tanggal_verifikasi"
                        :catatan="$verifikasi2?->catatan" />


                    {{-- ============================================= --}}
                    {{-- VERIFIKASI PPK (KETERSEDIAAN DANA) --}}
                    {{-- ============================================= --}}
                    <x-timeline-item :label="'Verifikasi PPK' .
                        ($verifikasiPpk?->user ? ' (' . $verifikasiPpk->user->nama_lengkap . ')' : '')" 
                        :status="$verifikasiPpk ? ((int)$verifikasiPpk->id_status === \App\Models\StatusPencairan::ACC ? 'ACC' : ((int)$verifikasiPpk->id_status === \App\Models\StatusPencairan::TERTUNDA ? 'TERTUNDA' : 'DITOLAK')) : null" 
                        :aktif="$pengajuan->isTahapAktif('VERIFIKASI_PPK')" 
                        :waktu="$verifikasiPpk?->tanggal_proses ?? $verifikasiPpk?->created_at"
                        :catatan="$verifikasiPpk?->catatan" />

                </div>

            </div>

        </aside>

    </div>

</x-app-layout>
