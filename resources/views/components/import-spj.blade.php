{{--
    Komponen Import SPJ di bagian atas form pengajuan.
    Membaca file Excel (.xlsx/.xls), CSV, atau PDF langsung di browser sesuai format SPJ BPS:
    - Baris pertama non-kosong     -> Keterangan / Uraian Pengajuan SPJ
    - Kolom Nama & Jumlah Diterima -> Daftar Penerima Pembayaran (mendukung banyak halaman / Jumlah pindahan)
    - Total Jumlah Diterima        -> Total Nominal Pengajuan
    Semua hasil impor diisikan ke form dan tetap dapat diubah oleh pengaju.
--}}
<div x-data="importSpjForm()" class="rounded-xl border border-pov-pengajuan/30 bg-pov-pengajuan/5 p-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm font-bold text-ui-text">Import Data dari File SPJ (Opsional)</p>
            <p class="mt-0.5 text-xs text-ui-muted">
                Unggah file SPJ Excel (<code>.xlsx</code>, <code>.xls</code>), <code>.csv</code>, atau <code>.pdf</code> untuk mengisi
                Keterangan, Daftar Penerima, dan Total Nominal secara otomatis. Semua data tetap dapat diubah.
            </p>
        </div>

        <label class="inline-flex shrink-0 cursor-pointer items-center justify-center gap-2 rounded-lg bg-pov-pengajuan px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:opacity-90">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
            </svg>
            <span>Import SPJ</span>
            <input type="file" class="hidden" accept=".xlsx,.xls,.csv,.pdf"
                   x-ref="berkasSpj" x-on:change="impor($event)">
        </label>
    </div>

    <template x-if="pesan">
        <div class="mt-3 rounded-lg px-3 py-2 text-xs font-medium"
             :class="gagal ? 'bg-status-rejected/10 text-status-rejected border border-status-rejected/20' : 'bg-status-done/10 text-status-done border border-status-done/20'"
             x-text="pesan"></div>
    </template>
</div>

@once
    @push('skrip')
        <script>
            document.addEventListener('alpine:init', () => {
                const SUMBER_SHEETJS = 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js';
                const SUMBER_PDFJS = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
                const SUMBER_PDFJS_WORKER = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

                Alpine.data('importSpjForm', () => ({
                    pesan: '',
                    gagal: false,

                    async impor(peristiwa) {
                        const berkas = peristiwa.target.files[0];
                        if (!berkas) return;

                        this.pesan = 'Membaca file SPJ...';
                        this.gagal = false;

                        try {
                            const tabel = await this.bacaBerkas(berkas);
                            this.terapkanSpj(tabel);
                        } catch (galat) {
                            this.gagal = true;
                            this.pesan = 'File SPJ gagal dibaca: ' + (galat.message ?? galat)
                                + '. Silakan isi form secara manual atau periksa format file.';
                        } finally {
                            this.$refs.berkasSpj.value = '';
                        }
                    },

                    async bacaBerkas(berkas) {
                        const namaBerkas = String(berkas.name ?? '');
                        if (/\.pdf$/i.test(namaBerkas) || berkas.type === 'application/pdf') {
                            return await this.bacaPdf(berkas);
                        }

                        const isCsv = /\.csv$/i.test(namaBerkas);
                        if (isCsv) {
                            return this.bacaCsv(await berkas.text());
                        }

                        try {
                            await this.muatSheetJs();
                        } catch (galat) {
                            throw new Error('pembaca Excel (SheetJS) gagal dimuat karena tidak ada koneksi internet. Simpan sebagai .csv agar tetap bisa diimpor offline');
                        }

                        const data = new Uint8Array(await berkas.arrayBuffer());
                        const buku = XLSX.read(data, { type: 'array' });
                        const lembar = buku.Sheets[buku.SheetNames[0]];

                        if (!lembar) {
                            throw new Error('file Excel tidak memiliki lembar kerja');
                        }

                        return XLSX.utils.sheet_to_json(lembar, { header: 1, blankrows: false, raw: true, defval: '' });
                    },

                    muatPdfJs() {
                        if (window.pdfjsLib) {
                            window.pdfjsLib.GlobalWorkerOptions.workerSrc = SUMBER_PDFJS_WORKER;
                            return Promise.resolve();
                        }
                        if (!this._pustakaPdf) {
                            this._pustakaPdf = new Promise((selesai, tolak) => {
                                const skrip = document.createElement('script');
                                skrip.src = SUMBER_PDFJS;
                                skrip.onload = () => {
                                    if (window.pdfjsLib) {
                                        window.pdfjsLib.GlobalWorkerOptions.workerSrc = SUMBER_PDFJS_WORKER;
                                        selesai();
                                    } else {
                                        this._pustakaPdf = null;
                                        tolak(new Error('gagal menginisialisasi pembaca PDF'));
                                    }
                                };
                                skrip.onerror = () => {
                                    this._pustakaPdf = null;
                                    tolak(new Error('gagal memuat pembaca PDF'));
                                };
                                document.head.appendChild(skrip);
                            });
                        }
                        return this._pustakaPdf;
                    },

                    async bacaPdf(berkas) {
                        try {
                            await this.muatPdfJs();
                        } catch (galat) {
                            throw new Error('pembaca PDF (PDF.js) gagal dimuat karena tidak ada koneksi internet. Gunakan file .xlsx/.csv');
                        }

                        const data = new Uint8Array(await berkas.arrayBuffer());
                        const pdf = await window.pdfjsLib.getDocument({ data }).promise;

                        const semuaBaris = [];
                        let totalItem = 0;

                        for (let hal = 1; hal <= pdf.numPages; hal++) {
                            const page = await pdf.getPage(hal);
                            const konten = await page.getTextContent();
                            const barisMap = [];

                            for (const item of konten.items) {
                                const teks = String(item.str ?? '').trim();
                                if (!teks) continue;
                                totalItem++;

                                const x = item.transform?.[4] ?? 0;
                                const y = item.transform?.[5] ?? 0;
                                const w = item.width ?? 0;

                                let baris = barisMap.find((b) => Math.abs(b.y - y) <= 4);
                                if (!baris) {
                                    baris = { y, items: [] };
                                    barisMap.push(baris);
                                }
                                baris.items.push({ str: teks, x, endX: x + w });
                            }

                            barisMap.sort((a, b) => b.y - a.y);
                            for (const baris of barisMap) {
                                baris.items.sort((a, b) => a.x - b.x);
                                semuaBaris.push({ hal, items: baris.items });
                            }
                        }

                        if (totalItem === 0) {
                            throw new Error('PDF tidak berisi teks yang dapat dibaca (kemungkinan hasil scan/gambar). Gunakan file Excel/CSV atau PDF hasil ekspor langsung');
                        }

                        // Susun menjadi tabel 2D dengan mengacu pada posisi X header kolom
                        let idxHeader = -1;
                        let batasKolom = [];

                        const gabungTeksBaris = (items) => items.map((it) => it.str).join(' ');
                        const deteksiHeaderPdf = (items) => {
                            const teks = gabungTeksBaris(items).toLowerCase().replace(/\s+/g, '');
                            return teks.includes('nama') && (
                                teks.includes('diterima') || teks.includes('nominal') || teks.includes('netto') || teks.includes('dibayarkan')
                            );
                        };

                        for (let i = 0; i < Math.min(semuaBaris.length, 60); i++) {
                            if (deteksiHeaderPdf(semuaBaris[i].items)) {
                                idxHeader = i;
                                // Gabung potongan kata header yang berdekatan (mis. "N a m a" atau "Jumlah" + "Diterima")
                                const items = semuaBaris[i].items;
                                const kluster = [];
                                for (const it of items) {
                                    const akhir = kluster[kluster.length - 1];
                                    if (akhir && (it.x - akhir.endX) <= 10) {
                                        akhir.str += ' ' + it.str;
                                        akhir.endX = Math.max(akhir.endX, it.endX);
                                    } else {
                                        kluster.push({ str: it.str, x: it.x, endX: it.endX });
                                    }
                                }
                                batasKolom = kluster.map((k) => ({ x: k.x, endX: k.endX, mid: (k.x + k.endX) / 2, label: k.str }));
                                break;
                            }
                        }

                        // Jika tidak ditemukan header satu baris (mis. header terpecah), kembalikan per kluster teks
                        if (idxHeader === -1 || batasKolom.length < 2) {
                            return semuaBaris.map((b) => {
                                const kluster = [];
                                for (const it of b.items) {
                                    const akhir = kluster[kluster.length - 1];
                                    if (akhir && (it.x - akhir.endX) <= 8) {
                                        akhir.str += ' ' + it.str;
                                        akhir.endX = Math.max(akhir.endX, it.endX);
                                    } else {
                                        kluster.push({ str: it.str, x: it.x, endX: it.endX });
                                    }
                                }
                                return kluster.map((k) => k.str.trim());
                            });
                        }

                        // Petakan setiap baris ke kolom yang sama berdasarkan titik tengah posisi X
                        const cariKolom = (it) => {
                            const mid = (it.x + it.endX) / 2;
                            let terbaik = 0;
                            let jarakMin = Infinity;
                            for (let c = 0; c < batasKolom.length; c++) {
                                const d = Math.abs(mid - batasKolom[c].mid);
                                if (d < jarakMin) {
                                    jarakMin = d;
                                    terbaik = c;
                                }
                            }
                            return terbaik;
                        };

                        return semuaBaris.map((baris, idx) => {
                            if (idx === idxHeader) {
                                return batasKolom.map((k) => k.label);
                            }
                            if (idx < idxHeader) {
                                return [gabungTeksBaris(baris.items).trim()];
                            }
                            const row = Array(batasKolom.length).fill('');
                            for (const it of baris.items) {
                                const c = cariKolom(it);
                                row[c] = row[c] ? row[c] + ' ' + it.str : it.str;
                            }
                            return row;
                        });
                    },

                    muatSheetJs() {
                        if (window.XLSX) return Promise.resolve();
                        if (!this._pustaka) {
                            this._pustaka = new Promise((selesai, tolak) => {
                                const skrip = document.createElement('script');
                                skrip.src = SUMBER_SHEETJS;
                                skrip.onload = () => selesai();
                                skrip.onerror = () => {
                                    this._pustaka = null;
                                    tolak(new Error('gagal memuat pembaca Excel'));
                                };
                                document.head.appendChild(skrip);
                            });
                        }
                        return this._pustaka;
                    },

                    bacaCsv(teks) {
                        const barisPertama = teks.split(/\r?\n/)[0] ?? '';
                        const pemisah = (barisPertama.match(/;/g) ?? []).length > (barisPertama.match(/,/g) ?? []).length ? ';' : ',';

                        return teks
                            .replace(/^\uFEFF/, '')
                            .split(/\r?\n/)
                            .filter((garis) => garis.trim() !== '')
                            .map((garis) => {
                                const sel = [];
                                let kini = '';
                                let dalamKutip = false;

                                for (let i = 0; i < garis.length; i++) {
                                    const huruf = garis[i];
                                    if (huruf === '"') {
                                        if (dalamKutip && garis[i + 1] === '"') {
                                            kini += '"';
                                            i++;
                                        } else {
                                            dalamKutip = !dalamKutip;
                                        }
                                    } else if (huruf === pemisah && !dalamKutip) {
                                        sel.push(kini);
                                        kini = '';
                                    } else {
                                        kini += huruf;
                                    }
                                }
                                sel.push(kini);
                                return sel;
                            });
                    },

                    angkaDariSel(nilai) {
                        if (typeof nilai === 'number') {
                            return String(Math.round(nilai));
                        }
                        let teks = String(nilai ?? '').trim();
                        if (teks === '') return '';
                        teks = teks.replace(/[.,]00$/, '');
                        return teks.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                    },

                    terapkanSpj(tabelMentah) {
                        if (!Array.isArray(tabelMentah) || tabelMentah.length === 0) {
                            throw new Error('isi file kosong');
                        }

                        const tabel = Array.from(tabelMentah, (r) =>
                            Array.isArray(r) ? Array.from(r, (c) => c ?? '') : []
                        );

                        // 1. Cari baris header tabel penerima (kolom Nama dan Jumlah Diterima)
                        let idxHeader = -1;
                        let kolomNo = -1;
                        let kolomNama = -1;
                        let kolomDiterima = -1;

                        for (let i = 0; i < Math.min(tabel.length, 45); i++) {
                            const selMentah = tabel[i].map((v) => String(v ?? '').toLowerCase().replace(/\s+/g, ' ').trim());
                            const selTanpaSpasi = selMentah.map((v) => v.replace(/\s+/g, ''));

                            const iNama = selTanpaSpasi.findIndex((v) => v === 'nama' || v === 'namapenerima' || v.includes('nama'));
                            let iTerima = selTanpaSpasi.findIndex((v) =>
                                v.includes('jumlahditerima') || v.includes('yangditerima') || v === 'diterima' || v === 'netto'
                            );
                            if (iTerima === -1) {
                                iTerima = selTanpaSpasi.findIndex((v) =>
                                    v.includes('nominal') || v.includes('besaran') || v.includes('dibayarkan')
                                );
                            }
                            if (iTerima === -1) {
                                iTerima = selTanpaSpasi.findIndex((v) =>
                                    v.includes('jumlah') && !v.includes('o-k') && !v.includes('ok') && !v.includes('bruto')
                                );
                            }

                            if (iNama !== -1 && iTerima !== -1) {
                                idxHeader = i;
                                kolomNama = iNama;
                                kolomDiterima = iTerima;
                                kolomNo = selTanpaSpasi.findIndex((v) => v === 'no' || v === 'nomor');
                                break;
                            }
                        }

                        // 2. Ambil Nama SPJ dari baris pertama yang tidak kosong -> Keterangan
                        const barisPertama = tabel.find((r) => Array.isArray(r) && r.some((c) => String(c ?? '').trim() !== ''));
                        const namaSpj = barisPertama
                            ? String(barisPertama.find((c) => String(c ?? '').trim() !== '') ?? '').trim()
                            : '';

                        // 3. Ekstrak daftar penerima & jumlah diterima
                        if (idxHeader === -1) {
                            throw new Error('header kolom "Nama" dan "Jumlah Diterima" tidak ditemukan');
                        }

                        const penerimaHasil = [];
                        let dilewati = 0;

                        // Baris subtotal/pindahan antar halaman yang harus dilewati (jangan hentikan pembacaan!)
                        const adalahBarisPindahan = (teks) =>
                            /(jumlah\s+(yang\s+)?dipindahkan|jumlah\s+pindahan|sub\s*-?\s*jumlah|sub\s*-?\s*total|dipindahkan|pindahan)\b/i.test(teks);

                        // Baris akhir tabel yang benar-benar menghentikan pembacaan daftar penerima
                        const adalahFooterAkhir = (teks) => {
                            const t = teks.toLowerCase().replace(/\s+/g, ' ').trim();
                            if (!t) return false;
                            if (adalahBarisPindahan(t)) return false;
                            return /^(jumlah(\s+(keseluruhan|total|akhir|semua))?|total(\s+(keseluruhan|akhir|semua))?|terbilang|setuju dibayar|lunas dibayar|mengetahui|pejabat(\s+pembuat\s+komitmen)?|bendahara(\s+pengeluaran)?)\b/i.test(t);
                        };

                        // Deteksi header tabel yang berulang pada halaman berikutnya (Excel/PDF multi-halaman)
                        const adalahHeaderUlang = (garis) => {
                            const gabungan = garis.map((v) => String(v ?? '').toLowerCase().replace(/\s+/g, '')).join('|');
                            return gabungan.includes('nama') && (
                                gabungan.includes('jumlahditerima') || gabungan.includes('yangditerima') || gabungan.includes('tandatangan')
                            );
                        };

                        for (let i = idxHeader + 1; i < tabel.length; i++) {
                            const garis = tabel[i] ?? [];
                            const teksNo = (kolomNo !== -1 ? String(garis[kolomNo] ?? '') : String(garis[0] ?? '')).trim();
                            const namaRaw = String(garis[kolomNama] ?? '').trim();
                            const teksGabung = garis.map((v) => String(v ?? '').trim()).filter(Boolean).join(' ');

                            if (adalahBarisPindahan(teksNo) || adalahBarisPindahan(namaRaw) || adalahBarisPindahan(teksGabung)) {
                                continue;
                            }

                            if (adalahFooterAkhir(teksNo) || adalahFooterAkhir(namaRaw)) {
                                break;
                            }

                            if (adalahHeaderUlang(garis)) {
                                continue;
                            }

                            if (
                                namaRaw === '' ||
                                /^-?\d+$/.test(namaRaw) ||
                                /^\(\s*\d+\s*\)$/.test(namaRaw) ||
                                /^\(?\s*rp\.?\s*\)?$/i.test(namaRaw)
                            ) {
                                continue;
                            }

                            const nominal = this.angkaDariSel(garis[kolomDiterima]);
                            if (nominal === '' || Number(nominal) <= 0) {
                                dilewati++;
                                continue;
                            }

                            penerimaHasil.push({
                                nama_penerima: namaRaw.slice(0, 150),
                                nominal: nominal,
                            });
                        }

                        if (penerimaHasil.length === 0) {
                            throw new Error('tidak ditemukan baris penerima dengan nominal "Jumlah Diterima" yang valid');
                        }

                        const totalNominal = penerimaHasil.reduce((acc, item) => acc + (parseFloat(item.nominal) || 0), 0);

                        // 4. Terapkan ke form (semuanya tetap editable)
                        const form = this.$el.closest('form') ?? document;

                        if (namaSpj) {
                            const ketEl = form.querySelector('textarea[name="keterangan"]');
                            if (ketEl) {
                                ketEl.value = namaSpj;
                                ketEl.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                        }

                        window.dispatchEvent(new CustomEvent('spj-diimpor', {
                            detail: {
                                penerima: penerimaHasil,
                                total: Math.round(totalNominal),
                            }
                        }));

                        this.gagal = false;
                        this.pesan = `Berhasil mengimpor SPJ: ${penerimaHasil.length} penerima, Total Rp ${Math.round(totalNominal).toLocaleString('id-ID')}.`
                            + (dilewati > 0 ? ` (${dilewati} baris tanpa nominal dilewati).` : '')
                            + ' Semua data dapat Anda ubah sebelum dikirim.';
                    },
                }));
            });
        </script>
    @endpush
@endonce
