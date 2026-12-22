<?php

namespace App\Services;

use App\Models\Pengajuan;
use App\Models\Ppk;
use App\Models\Bendahara;
use App\Models\Ppspm;
use App\Models\StatusPencairan;
use App\Models\StatusPengajuan;
use App\Services\FonnteService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PencairanService
{
    public function pilihMetodePembayaran(Pengajuan $pengajuan, string $metode)
    {
        return DB::transaction(function () use ($pengajuan, $metode) {
            $pengajuan->update(['metode_pembayaran' => $metode]);
            return $pengajuan;
        });
    }

    public function tolakAtauRevisiBendahara(Pengajuan $pengajuan, array $data, string $tahap)
    {
        $kodeGlobal = (int) $data['id_status_pencairan'] === StatusPencairan::REVISI ? 'REVISI' : 'DITOLAK';

        $pengajuan = DB::transaction(function () use ($pengajuan, $data, $tahap, $kodeGlobal) {
            Bendahara::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'id_user' => auth()->id(),
                'tahap' => $tahap,
                'tanggal_proses' => now(),
                'id_status' => $data['id_status_pencairan'],
                'catatan' => $data['catatan'] ?? null,
            ]);

            $statusGlobal = StatusPengajuan::where('kode_status', $kodeGlobal)->firstOrFail();
            $pengajuan->update(['id_status' => $statusGlobal->id_status]);

            return $pengajuan;
        });

        $catatan = $data['catatan'] ?? '-';
        FonnteService::notifyPengaju(
            $pengajuan,
            FonnteService::formatDetail(
                $pengajuan,
                "PENGAJUAN {$kodeGlobal} (BENDAHARA)",
                "Dikembalikan/ditolak oleh Bendahara pada tahap {$tahap}.",
                $catatan
            )
        );

        return $pengajuan;
    }

    public function bendaharaAjukanSpp(Pengajuan $pengajuan, array $data)
    {
        $pengajuan = DB::transaction(function () use ($pengajuan, $data) {
            Bendahara::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'id_user' => auth()->id(),
                'tahap' => 'PENGAJUAN_SPP',
                'tanggal_proses' => now(),
                'id_status' => StatusPencairan::ACC,
                'no_spp' => $data['no_spp'] ?? null,
                'tgl_spp' => $data['tgl_spp'] ?? null,
                'catatan' => $data['catatan'] ?? null,
            ]);

            $statusPpk = StatusPengajuan::where('kode_status', 'PROSES_PPK')->firstOrFail();
            $pengajuan->update(['id_status' => $statusPpk->id_status]);

            return $pengajuan;
        });

        FonnteService::notifyRole(
            'ppk',
            FonnteService::formatDetail(
                $pengajuan,
                'PENGAJUAN SPP BARU',
                "SPP telah diajukan oleh Bendahara. Menunggu proses PPK.",
                null,
                array_filter(['No. SPP' => $data['no_spp'] ?? null, 'Tgl. SPP' => $data['tgl_spp'] ?? null])
            )
        );

        // Pengaju dikabari setiap kali pengajuannya berpindah tangan.
        FonnteService::notifyPengaju(
            $pengajuan,
            FonnteService::formatDetail(
                $pengajuan,
                'PENGAJUAN ANDA MAJU',
                "SPP sudah diterbitkan Bendahara. Kini menunggu proses PPK.",
                null,
                array_filter(['No. SPP' => $data['no_spp'] ?? null])
            )
        );

        return $pengajuan;
    }

    /**
     * UP/TUP: uang dibayarkan langsung oleh Bendahara, bisa penuh atau bertahap.
     */
    public function bendaharaBayarLangsung(Pengajuan $pengajuan, array $data)
    {
        $tercatat = collect();

        $pengajuan = DB::transaction(function () use ($pengajuan, $data, &$tercatat) {
            $tercatat = $this->catatPembayaran($pengajuan, $data, 'PEMBAYARAN_LANGSUNG');
            $this->perbaruiStatusPencairan($pengajuan);

            return $pengajuan;
        });

        $nominalCair = $tercatat->sum('nominal');
        $fmtCair = 'Rp ' . number_format($nominalCair, 0, ',', '.');
        FonnteService::notifyPengaju(
            $pengajuan,
            FonnteService::formatDetail(
                $pengajuan,
                'DANA TELAH DICAIRKAN',
                "Pembayaran langsung (UP/TUP) berhasil dicairkan.",
                null,
                ['Nominal Cair' => $fmtCair, 'Metode' => 'UP / TUP']
            )
        );

        return $pengajuan;
    }

    /**
     * Pembayaran lanjutan untuk pengajuan yang dicairkan bertahap.
     * Tahapnya mengikuti metode: UP/TUP tetap PEMBAYARAN_LANGSUNG, LS memakai KONFIRMASI.
     */
    public function bendaharaBayarLanjutan(Pengajuan $pengajuan, array $data)
    {
        $tercatat = collect();

        $pengajuan = DB::transaction(function () use ($pengajuan, $data, &$tercatat) {
            $tahap = $pengajuan->metode_pembayaran === 'UP_TUP'
                ? 'PEMBAYARAN_LANGSUNG'
                : 'KONFIRMASI';

            // Nomor SP2D pada jalur LS diwarisi dari catatan konfirmasi pertama.
            $tambahan = [];

            if ($tahap === 'KONFIRMASI') {
                $konfirmasiPertama = $pengajuan->pembayaran()
                    ->where('tahap', 'KONFIRMASI')
                    ->orderBy('id_bendahara')
                    ->first();

                $tambahan = [
                    'no_spm' => $konfirmasiPertama?->no_spm,
                    'no_sp2d' => $konfirmasiPertama?->no_sp2d,
                    'tgl_sp2d' => $konfirmasiPertama?->tgl_sp2d,
                ];
            }

            $tercatat = $this->catatPembayaran($pengajuan, $data, $tahap, $tambahan);
            $this->perbaruiStatusPencairan($pengajuan);

            return $pengajuan;
        });

        $nominalCair = $tercatat->sum('nominal');
        $fmtCair = 'Rp ' . number_format($nominalCair, 0, ',', '.');
        FonnteService::notifyPengaju(
            $pengajuan,
            FonnteService::formatDetail(
                $pengajuan,
                'DANA LANJUTAN DICAIRKAN',
                "Pembayaran bertahap berhasil dicairkan.",
                null,
                ['Nominal Cair (termin ini)' => $fmtCair]
            )
        );

        return $pengajuan;
    }

    public function ppkSetujuiSpp(Pengajuan $pengajuan, array $data)
    {
        $pengajuan = DB::transaction(function () use ($pengajuan, $data) {
            Ppk::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'id_user' => auth()->id(),
                'tahap' => 'PERSETUJUAN_SPP',
                'tanggal_proses' => now(),
                'id_status' => StatusPencairan::ACC,
                'catatan' => $data['catatan'] ?? null,
            ]);

            $statusPpspm = StatusPengajuan::where('kode_status', 'PROSES_PPSPM')->firstOrFail();
            $pengajuan->update(['id_status' => $statusPpspm->id_status]);

            return $pengajuan;
        });

        $namaPpk = auth()->user()->nama_lengkap ?? auth()->user()->name ?? 'PPK';

        FonnteService::notifyRole(
            ['ppspm', 'bendahara'],
            FonnteService::formatDetail(
                $pengajuan,
                'PERSETUJUAN SPP OLEH PPK',
                "Dokumen SPP telah disetujui oleh PPK ({$namaPpk}). Menunggu proses verifikasi dan penerbitan SPM oleh PPSPM.",
                $data['catatan'] ?? null
            )
        );

        FonnteService::notifyPengaju(
            $pengajuan,
            FonnteService::formatDetail(
                $pengajuan,
                'PENGAJUAN ANDA MAJU',
                "SPP telah disetujui oleh PPK ({$namaPpk}). Kini menunggu keputusan dari PPSPM.",
                $data['catatan'] ?? null
            )
        );

        return $pengajuan;
    }

    public function ppkTerbitkanSpm(Pengajuan $pengajuan, array $data)
    {
        return $this->ppkSetujuiSpp($pengajuan, $data);
    }

    public function ppspmKeputusan(Pengajuan $pengajuan, array $data)
    {
        $keputusan = $data['keputusan'] ?? 'ACC';
        $namaPpspm = auth()->user()->nama_lengkap ?? auth()->user()->name ?? 'PPSPM';

        if ($keputusan === 'ACC') {
            $pengajuan = DB::transaction(function () use ($pengajuan, $data) {
                Ppspm::create([
                    'id_pengajuan' => $pengajuan->id_pengajuan,
                    'id_user' => auth()->id(),
                    'tanggal_proses' => now(),
                    'id_status' => StatusPencairan::ACC,
                    'tgl_ajukan_kemenkeu' => now(),
                    'catatan' => $data['catatan'] ?? null,
                    'no_spm' => $data['no_spm'] ?? null,
                    'tgl_spm' => $data['tgl_spm'] ?? null,
                ]);

                $statusKppn = StatusPengajuan::where('kode_status', 'PROSES_KPPN')->firstOrFail();
                $pengajuan->update(['id_status' => $statusKppn->id_status]);

                return $pengajuan;
            });

            FonnteService::notifyPengaju(
                $pengajuan,
                FonnteService::formatDetail(
                    $pengajuan,
                    'SPM DITERBITKAN (PROSES KPPN)',
                    "SPM telah disetujui dan diterbitkan oleh PPSPM ({$namaPpspm}), serta diajukan ke KPPN.",
                    $data['catatan'] ?? null,
                    array_filter(['No. SPM' => $data['no_spm'] ?? null, 'Tgl. SPM' => $data['tgl_spm'] ?? null])
                )
            );

            FonnteService::notifyRole(
                'bendahara',
                FonnteService::formatDetail(
                    $pengajuan,
                    'SPM DIAJUKAN KE KPPN',
                    "SPM telah diterbitkan oleh PPSPM ({$namaPpspm}) dan diajukan ke KPPN. Menunggu proses KPPN.",
                    $data['catatan'] ?? null,
                    array_filter(['No. SPM' => $data['no_spm'] ?? null, 'Tgl. SPM' => $data['tgl_spm'] ?? null])
                )
            );
        } else {
            $pengajuan = DB::transaction(function () use ($pengajuan, $data) {
                Ppspm::create([
                    'id_pengajuan' => $pengajuan->id_pengajuan,
                    'id_user' => auth()->id(),
                    'tanggal_proses' => now(),
                    'id_status' => StatusPencairan::REVISI,
                    'catatan' => $data['catatan'] ?? null,
                ]);

                $statusRevisi = StatusPengajuan::where('kode_status', 'REVISI')->firstOrFail();
                $pengajuan->update(['id_status' => $statusRevisi->id_status]);

                return $pengajuan;
            });

            FonnteService::notifyPengaju(
                $pengajuan,
                FonnteService::formatDetail(
                    $pengajuan,
                    'PENGAJUAN DIMINTA REVISI (PPSPM)',
                    "Pengajuan diminta revisi oleh PPSPM ({$namaPpspm}). Setelah diperbaiki, pengajuan akan diperiksa kembali oleh PPK.",
                    $data['catatan'] ?? '-'
                )
            );
        }

        return $pengajuan;
    }

    public function ppspmKppnKeputusan(Pengajuan $pengajuan, array $data)
    {
        $keputusan = $data['keputusan'] ?? 'ACC_KPPN';
        $namaPpspm = auth()->user()->nama_lengkap ?? auth()->user()->name ?? 'PPSPM';

        if ($keputusan === 'ACC_KPPN') {
            $isLsPihakKetiga = $pengajuan->metode_pembayaran === 'LS_PIHAK_KETIGA';

            $pengajuan = DB::transaction(function () use ($pengajuan, $data, $isLsPihakKetiga) {
                $ppspm = $pengajuan->ppspm()->where('id_status', StatusPencairan::ACC)->latest('id_ppspm')->first();
                $noSp2d = $data['no_sp2d'] ?? null;
                $tglSp2d = $data['tgl_sp2d'] ?? now()->toDateString();

                if ($ppspm) {
                    $ppspm->update([
                        'no_sp2d' => $noSp2d ?: $ppspm->no_sp2d,
                        'tgl_sp2d' => $tglSp2d ?: $ppspm->tgl_sp2d,
                    ]);
                }

                // Hanya LS Pihak Ketiga yang selesai langsung di PPSPM/KPPN.
                // LS Bendahara (dan metode selain LS Pihak Ketiga) harus diteruskan
                // ke Bendahara (PROSES_KONFIRMASI_BENDAHARA) untuk pencairan ke penerima.
                if ($isLsPihakKetiga) {
                    if ($pengajuan->sisa_pembayaran > 0) {
                        $bendaharaUser = \App\Models\User::whereHas('role', fn ($q) => $q->where('nama_role', 'bendahara'))->first();
                        $this->catatPembayaran($pengajuan, [
                            'jenis_pencairan' => 'PENUH',
                            'nominal' => $pengajuan->sisa_pembayaran,
                            'tgl_transfer' => $tglSp2d,
                            'catatan' => $data['catatan'] ?? 'Pencairan selesai via KPPN (SP2D diterbitkan)',
                        ], 'KONFIRMASI', [
                            'no_spm' => $ppspm?->no_spm,
                            'no_sp2d' => $noSp2d,
                            'tgl_sp2d' => $tglSp2d,
                            'id_user' => $bendaharaUser?->id_user ?? auth()->id(),
                        ]);
                    }

                    $statusTujuan = StatusPengajuan::where('kode_status', 'SELESAI')->firstOrFail();
                    $pengajuan->update(['id_status' => $statusTujuan->id_status]);
                } else {
                    $statusTujuan = StatusPengajuan::where('kode_status', 'PROSES_KONFIRMASI_BENDAHARA')->firstOrFail();
                    $pengajuan->update(['id_status' => $statusTujuan->id_status]);
                }

                return $pengajuan;
            });

            $metaSp2d = array_filter(['No. SP2D' => $data['no_sp2d'] ?? null, 'Tgl. SP2D' => $data['tgl_sp2d'] ?? null]);

            if ($isLsPihakKetiga) {
                FonnteService::notifyPengaju(
                    $pengajuan,
                    FonnteService::formatDetail(
                        $pengajuan,
                        'PENGAJUAN SELESAI (ACC KPPN)',
                        "Pengajuan telah disetujui oleh KPPN dan dinyatakan SELESAI. Dana telah dicairkan.",
                        $data['catatan'] ?? null,
                        $metaSp2d
                    )
                );

                FonnteService::notifyRole(
                    'bendahara',
                    FonnteService::formatDetail(
                        $pengajuan,
                        'PENGAJUAN SELESAI DI KPPN',
                        "KPPN telah menyetujui pengajuan LS Pihak Ketiga (SP2D terbit). Status pengajuan SELESAI.",
                        $data['catatan'] ?? null,
                        $metaSp2d
                    )
                );
            } else {
                FonnteService::notifyPengaju(
                    $pengajuan,
                    FonnteService::formatDetail(
                        $pengajuan,
                        'SP2D TERBIT (MENUNGGU PENCAIRAN BENDAHARA)',
                        "Pengajuan telah disetujui oleh KPPN ({$namaPpspm}). Selanjutnya menunggu Bendahara mencairkan dana ke penerima.",
                        $data['catatan'] ?? null,
                        $metaSp2d
                    )
                );

                FonnteService::notifyRole(
                    'bendahara',
                    FonnteService::formatDetail(
                        $pengajuan,
                        'SP2D TERBIT — SIAP DICAIRKAN',
                        "KPPN telah menyetujui pengajuan LS Bendahara (SP2D terbit). Silakan lakukan konfirmasi dan pencairan dana ke penerima.",
                        $data['catatan'] ?? null,
                        $metaSp2d
                    )
                );
            }
        } else {
            // REVISI OLEH KPPN
            $pengajuan = DB::transaction(function () use ($pengajuan, $data) {
                Ppspm::create([
                    'id_pengajuan' => $pengajuan->id_pengajuan,
                    'id_user' => auth()->id(),
                    'tanggal_proses' => now(),
                    'id_status' => StatusPencairan::REVISI,
                    'catatan' => 'Catatan Revisi KPPN: ' . ($data['catatan'] ?? '-'),
                ]);

                $statusRevisi = StatusPengajuan::where('kode_status', 'REVISI')->firstOrFail();
                $pengajuan->update(['id_status' => $statusRevisi->id_status]);

                return $pengajuan;
            });

            FonnteService::notifyPengaju(
                $pengajuan,
                FonnteService::formatDetail(
                    $pengajuan,
                    'PENGAJUAN DIREVISI OLEH KPPN',
                    "KPPN mengembalikan berkas pengajuan untuk direvisi. Setelah Anda memperbaiki pengajuan, berkas akan diperiksa kembali oleh PPK.",
                    $data['catatan'] ?? '-'
                )
            );
        }

        return $pengajuan;
    }

    public function ppspmAjukanKemenkeu(Pengajuan $pengajuan, array $data)
    {
        return $this->ppspmKeputusan($pengajuan, array_merge($data, ['keputusan' => 'ACC']));
    }

    public function bendaharaKonfirmasi(Pengajuan $pengajuan, array $data)
    {
        $tercatat = collect();

        $pengajuan = DB::transaction(function () use ($pengajuan, $data, &$tercatat) {
            // Nomor SPM diterbitkan PPSPM; SP2D bisa sudah diisi PPSPM saat ACC KPPN
            // atau dilengkapi/diinput ulang oleh Bendahara pada tahap ini.
            $ppspm = $pengajuan->ppspm()
                ->where('id_status', StatusPencairan::ACC)
                ->orderByDesc('id_ppspm')
                ->first() ?? $pengajuan->ppspm()->orderByDesc('id_ppspm')->first();

            $noSp2d = $data['no_sp2d'] ?? $ppspm?->no_sp2d;
            $tglSp2d = $data['tgl_sp2d'] ?? $ppspm?->tgl_sp2d;

            if ($ppspm && ($noSp2d || $tglSp2d)) {
                $ppspm->update([
                    'no_sp2d' => $noSp2d ?: $ppspm->no_sp2d,
                    'tgl_sp2d' => $tglSp2d ?: $ppspm->tgl_sp2d,
                ]);
            }

            $tercatat = $this->catatPembayaran($pengajuan, $data, 'KONFIRMASI', [
                'no_spm' => $data['no_spm'] ?? $ppspm?->no_spm,
                'no_sp2d' => $noSp2d,
                'tgl_sp2d' => $tglSp2d,
            ]);

            $this->perbaruiStatusPencairan($pengajuan);

            return $pengajuan;
        });

        $nominalCair = $tercatat->sum('nominal');
        $fmtCair = 'Rp ' . number_format($nominalCair, 0, ',', '.');
        FonnteService::notifyPengaju(
            $pengajuan,
            FonnteService::formatDetail(
                $pengajuan,
                'DANA TELAH DICAIRKAN',
                "Konfirmasi pencairan LS berhasil.",
                null,
                array_filter([
                    'Nominal Cair' => $fmtCair,
                    'No. SP2D' => $data['no_sp2d'] ?? null,
                    'Tgl. SP2D' => $data['tgl_sp2d'] ?? null,
                ])
            )
        );

        return $pengajuan;
    }

    /**
     * Catat pembayaran ke penerima.
     *
     * Pencairan parsial boleh dibagi ke beberapa penerima sekaligus: tiap
     * penerima disimpan sebagai satu baris tersendiri dengan nominalnya sendiri.
     * Cara bayar, tanggal, dan nomor kwitansi berlaku sama untuk seluruh baris
     * pada satu pembayaran. Total seluruh baris tidak pernah melebihi sisa tagihan.
     *
     * @return \Illuminate\Support\Collection<int, Bendahara>
     */
    private function catatPembayaran(Pengajuan $pengajuan, array $data, string $tahap, array $tambahan = []): Collection
    {
        // Dihitung ulang lewat query agar tidak memakai relasi yang mungkin sudah basi.
        $dibayar = (float) $pengajuan->pembayaran()->sum('nominal');
        $sisa = max(0, (float) $pengajuan->total_nominal - $dibayar);

        $parsial = ($data['jenis_pencairan'] ?? 'PENUH') === 'PARSIAL';

        // Satu pengajuan memakai satu nomor kwitansi. Bila pembayaran tunai
        // sebelumnya sudah mencatat nomor, termin berikutnya memakai nomor itu
        // dan isian dari form diabaikan.
        $data['no_kwitansi'] = $pengajuan->no_kwitansi ?? ($data['no_kwitansi'] ?? null);

        // Jenis pencairan ditetapkan sekali, saat pembayaran pertama dicatat.
        if (! $pengajuan->jenis_pencairan) {
            $pengajuan->update(['jenis_pencairan' => $parsial ? 'PARSIAL' : 'PENUH']);
        }

        $daftar = $this->susunPenerima($pengajuan, $data, $sisa, $parsial);

        $tercatat = collect();

        foreach ($daftar as $penerima) {
            $tercatat->push(Bendahara::create(array_merge([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'id_user' => auth()->id(),
                'tahap' => $tahap,
                'tanggal_proses' => now(),
                'id_status' => StatusPencairan::ACC,
                'cara_bayar' => $penerima['cara_bayar'],
                'nominal' => $penerima['nominal'],
                'nama_penerima' => $penerima['nama_penerima'],
                // tgl_transfer menampung tanggal uang keluar untuk semua cara bayar.
                'tgl_transfer' => $data['tgl_transfer'] ?? null,
                'no_kwitansi' => $penerima['cara_bayar'] === 'TUNAI' ? ($penerima['no_kwitansi'] ?? null) : null,
                'catatan' => $data['catatan'] ?? null,
            ], $tambahan)));
        }

        return $tercatat;
    }

    /**
     * Susun daftar penerima beserta nominalnya.
     *
     * Pencairan penuh selalu menghasilkan satu baris sebesar sisa tagihan.
     * Pencairan parsial memakai baris-baris dari input "penerima", dipotong
     * bila akumulasinya melampaui sisa, dan baris bernominal nol dibuang.
     * Cara bayar dan nomor kwitansi seragam untuk seluruh baris.
     */
    private function susunPenerima(Pengajuan $pengajuan, array $data, float $sisa, bool $parsial): array
    {
        $caraBayarTunggal = ($data['cara_bayar'] ?? 'TRANSFER') === 'TUNAI' ? 'TUNAI' : 'TRANSFER';

        if (! $parsial) {
            return [[
                'nama_penerima' => $data['nama_penerima'] ?? $pengajuan->nama_penerima,
                'nominal' => $sisa,
                'cara_bayar' => $caraBayarTunggal,
                'no_kwitansi' => $data['no_kwitansi'] ?? null,
            ]];
        }

        $baris = array_values(array_filter(
            $data['penerima'] ?? [],
            fn ($item) => is_array($item) && (float) ($item['nominal'] ?? 0) > 0
        ));

        // Tanpa rincian penerima, pembayaran parsial jatuh ke satu penerima.
        if (empty($baris)) {
            return [[
                'nama_penerima' => $data['nama_penerima'] ?? $pengajuan->nama_penerima,
                'nominal' => min((float) ($data['nominal'] ?? 0), $sisa),
                'cara_bayar' => $caraBayarTunggal,
                'no_kwitansi' => $data['no_kwitansi'] ?? null,
            ]];
        }

        $hasil = [];
        $tersisa = $sisa;

        foreach ($baris as $item) {
            if ($tersisa <= 0) {
                break;
            }

            $nominal = min((float) $item['nominal'], $tersisa);
            $tersisa -= $nominal;

            $hasil[] = [
                'nama_penerima' => $item['nama_penerima'] ?? $pengajuan->nama_penerima,
                'nominal' => $nominal,
                // Cara bayar dan kwitansi diambil dari pembayaran, bukan per penerima:
                // satu pembayaran memakai satu cara bayar dan satu nomor kwitansi.
                'cara_bayar' => $caraBayarTunggal,
                'no_kwitansi' => $data['no_kwitansi'] ?? null,
            ];
        }

        return $hasil;
    }

    /**
     * Setelah pembayaran dicatat, status pengajuan mengikuti sisa tagihan:
     * lunas menjadi SELESAI, masih bersisa menjadi PENCAIRAN_PARSIAL.
     */
    private function perbaruiStatusPencairan(Pengajuan $pengajuan): void
    {
        $dibayar = (float) $pengajuan->pembayaran()->sum('nominal');
        $lunas = $dibayar >= (float) $pengajuan->total_nominal;

        $status = StatusPengajuan::where('kode_status', $lunas ? 'SELESAI' : 'PENCAIRAN_PARSIAL')->firstOrFail();

        $pengajuan->update(['id_status' => $status->id_status]);
    }
}