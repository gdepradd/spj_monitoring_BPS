{{--
    Daftar penerima pembayaran beserta Total Nominal pengajuan.
    - Apabila ada baris pada daftar penerima, Total Nominal otomatis mengikuti
      jumlah total seluruh penerima pada daftar tersebut.
    - Apabila daftar penerima kosong (mis. 1 penerima langsung pada kolom di atas),
      Total Nominal dapat diisi secara manual.
--}}
@props(['penerima' => [], 'totalNominal' => null])

@php
    $lama = old('penerima');

    $awal = is_array($lama)
        ? collect($lama)
            ->filter(fn ($baris) => is_array($baris))
            ->map(fn ($baris) => [
                'nama_penerima' => (string) ($baris['nama_penerima'] ?? ''),
                'nominal' => (string) ($baris['nominal'] ?? ''),
            ])
            ->values()
            ->all()
        : collect($penerima)
            ->map(fn ($baris) => [
                'nama_penerima' => (string) (is_array($baris) ? $baris['nama_penerima'] : $baris->nama_penerima),
                'nominal' => (string) (int) round((float) (is_array($baris) ? $baris['nominal'] : $baris->nominal)),
            ])
            ->values()
            ->all();

    $nilaiTotalAwal = old('total_nominal', $totalNominal);
    $totalAwalAngka = ($nilaiTotalAwal === null || $nilaiTotalAwal === '')
        ? ''
        : (string) (int) round((float) preg_replace('/\D/', '', (string) $nilaiTotalAwal));
@endphp

<div x-data="daftarPenerimaPengajuan(@js($awal), @js($totalAwalAngka))" class="rounded-lg border border-ui-border bg-ui-card p-4 space-y-4">

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-ui-text">Daftar Penerima Pembayaran <span class="text-red-500">*</span></p>
            <p class="mt-1 text-xs text-ui-muted">
                Tambahkan penerima pembayaran (manual atau melalui Import SPJ di atas); Total Nominal otomatis menyesuaikan jumlah penerima.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <button type="button" x-on:click="tambah()"
                    class="rounded-lg border border-ui-border px-3 py-1.5 text-xs font-semibold text-pov-pengajuan hover:bg-ui-page">
                + Tambah Penerima
            </button>
        </div>
    </div>

    <template x-if="baris.length === 0">
        <p class="rounded-lg border border-dashed border-ui-border px-3 py-6 text-center text-xs text-ui-muted">
            Belum ada daftar penerima. Klik "+ Tambah Penerima" untuk menambahkan secara manual,
            atau gunakan tombol Import SPJ di bagian atas form.
        </p>
    </template>

    <template x-if="baris.length > 0">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-ui-border text-xs font-semibold uppercase text-ui-muted">
                        <th class="w-12 py-2 pr-2">No</th>
                        <th class="py-2 pr-2">Nama Penerima</th>
                        <th class="w-56 py-2 pr-2">Besaran Uang</th>
                        <th class="w-16 py-2"></th>
                    </tr>
                </thead>

                <tbody>
                    <template x-for="(item, i) in baris" x-bind:key="i">
                        <tr class="border-b border-ui-border last:border-0">
                            <td class="py-2 pr-2 text-ui-muted" x-text="i + 1"></td>

                            <td class="py-2 pr-2">
                                <input type="text" x-model="item.nama_penerima"
                                       x-bind:name="'penerima[' + i + '][nama_penerima]'"
                                       maxlength="150" autocomplete="off"
                                       class="block w-full rounded-lg border-ui-border bg-ui-card text-sm focus:border-pov-pengajuan focus:ring-pov-pengajuan">
                            </td>

                            <td class="py-2 pr-2">
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-ui-muted">Rp</span>
                                    <input type="text" inputmode="numeric" autocomplete="off"
                                           x-bind:value="format(item.nominal)"
                                           x-on:input="ketikNominal(item, $event)"
                                           class="block w-full rounded-lg border-ui-border bg-ui-card pl-10 text-sm focus:border-pov-pengajuan focus:ring-pov-pengajuan">
                                </div>

                                <input type="hidden" x-bind:name="'penerima[' + i + '][nominal]'" x-bind:value="item.nominal">
                            </td>

                            <td class="py-2">
                                <button type="button" x-on:click="hapus(i)"
                                        class="text-xs font-semibold text-status-rejected hover:underline">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </template>

    {{-- Total Nominal berada di dalam bagian Daftar Penerima Pembayaran --}}
    <div class="rounded-lg border border-ui-border bg-ui-page p-4 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label for="total_nominal" class="text-sm font-semibold text-ui-text">
                Total Nominal Pengajuan <span class="text-red-500">*</span>
            </label>

            <div class="flex items-center gap-3 text-xs">
                <template x-if="baris.length > 0">
                    <span class="rounded-full bg-status-done/10 px-2.5 py-0.5 font-semibold text-status-done">
                        Otomatis sesuai total daftar (<span x-text="baris.length"></span> penerima)
                    </span>
                </template>
                <template x-if="baris.length > 0">
                    <button type="button" x-on:click="kosongkan()"
                            class="font-semibold text-ui-muted hover:underline">
                        Kosongkan Daftar
                    </button>
                </template>
            </div>
        </div>

        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm font-semibold text-ui-muted">
                Rp
            </span>
            <input
                type="text"
                inputmode="numeric"
                autocomplete="off"
                id="total_nominal"
                data-rupiah-tampil="total_nominal"
                x-bind:value="format(totalNominalTampil)"
                x-on:input="ketikTotalManual($event)"
                x-bind:readonly="baris.length > 0"
                required
                class="block w-full rounded-lg border-ui-border pl-10 text-base font-bold text-ui-text shadow-sm focus:border-pov-pengajuan focus:ring-pov-pengajuan"
                :class="baris.length > 0 ? 'bg-gray-100 cursor-not-allowed' : 'bg-ui-card'"
            >
        </div>

        <input type="hidden" name="total_nominal" x-bind:value="totalNominalAngka">

        <p x-show="baris.length === 0" class="text-xs text-ui-muted">
            Isi manual jika tidak menambahkan daftar penerima di atas.
        </p>

        @error('total_nominal')<p class="text-sm text-status-rejected">{{ $message }}</p>@enderror
    </div>

    @error('penerima')<p class="mt-2 text-sm text-status-rejected">{{ $message }}</p>@enderror
    @foreach($errors->get('penerima.*') as $pesanBaris)
        <p class="mt-1 text-sm text-status-rejected">{{ $pesanBaris[0] }}</p>
    @endforeach
</div>

@once
    @push('skrip')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('daftarPenerimaPengajuan', (awal, totalAwal) => ({
                    baris: awal,
                    totalManual: totalAwal ?? '',

                    init() {
                        window.addEventListener('spj-diimpor', (e) => {
                            const daftar = e.detail?.penerima;
                            if (Array.isArray(daftar)) {
                                this.baris = daftar.map((item) => ({
                                    nama_penerima: String(item.nama_penerima ?? ''),
                                    nominal: String(item.nominal ?? ''),
                                }));
                            }
                        });
                    },

                    get total() {
                        return this.baris.reduce((jumlah, item) => jumlah + (parseFloat(item.nominal) || 0), 0);
                    },

                    get totalNominalAngka() {
                        if (this.baris.length > 0) {
                            return String(Math.round(this.total));
                        }
                        return this.totalManual;
                    },

                    get totalNominalTampil() {
                        return this.totalNominalAngka;
                    },

                    tambah() {
                        this.baris.push({ nama_penerima: '', nominal: '' });
                    },

                    hapus(i) {
                        this.baris.splice(i, 1);
                    },

                    kosongkan() {
                        if (this.baris.length > 0 && ! confirm('Kosongkan seluruh daftar penerima?')) {
                            return;
                        }

                        this.baris = [];
                    },

                    rupiah(angka) {
                        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
                    },

                    bersihkan(teks) {
                        return String(teks ?? '').replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                    },

                    format(angka) {
                        return angka === '' || angka === null || angka === undefined
                            ? ''
                            : Number(angka).toLocaleString('id-ID');
                    },

                    ketikNominal(item, peristiwa) {
                        item.nominal = this.bersihkan(peristiwa.target.value);
                        peristiwa.target.value = this.format(item.nominal);
                    },

                    ketikTotalManual(peristiwa) {
                        if (this.baris.length > 0) return;
                        this.totalManual = this.bersihkan(peristiwa.target.value);
                        peristiwa.target.value = this.format(this.totalManual);
                    },
                }));
            });
        </script>
    @endpush
@endonce
