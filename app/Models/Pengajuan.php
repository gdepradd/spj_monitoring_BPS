<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Pengajuan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pengajuan';
    protected $primaryKey = 'id_pengajuan';
    
    protected $fillable = [
        'no_pengajuan',
        'no_form_permintaan_bos',
        'id_user',
        // Tim yang mengajukan. Dipilih pengaju bila ia tergabung di beberapa tim.
        'id_tim',
        'tanggal_pengajuan',
        // Diturunkan otomatis dari keterangan oleh Pegawai\PengajuanController.
        'perihal',
        'keterangan',
        'total_nominal',
        'id_status',
        'metode_pembayaran',
        'catatan_pengaju',
        'tim_pengaju',
        'nama_penerima',
        // PENUH atau PARSIAL, ditentukan Bendahara saat mulai mencairkan.
        'jenis_pencairan',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'date',
        'total_nominal'     => 'decimal:2',
        'deleted_at'        => 'datetime',
    ];

    /**
     * Hapus permanen pengajuan di daftar terhapus yang sudah melewati 30 hari
     * tanpa dipulihkan, sekaligus mencatat ke Log Aktivitas Admin.
     */
    public static function bersihkanKadaluarsa(): int
    {
        $kadaluarsa = self::onlyTrashed()
            ->where('deleted_at', '<', now()->subDays(30))
            ->get();

        $jumlah = 0;

        foreach ($kadaluarsa as $pengajuan) {
            DB::transaction(function () use ($pengajuan) {
                $id = $pengajuan->id_pengajuan;
                $no = $pengajuan->no_pengajuan;
                $nominal = 'Rp ' . number_format((float) $pengajuan->total_nominal, 0, ',', '.');

                $pengajuan->penerima()->delete();
                $pengajuan->verifikasi()->delete();
                $pengajuan->ppk()->delete();
                $pengajuan->bendahara()->delete();
                $pengajuan->ppspm()->delete();
                $pengajuan->forceDelete();

                AdminLog::create([
                    'id_admin' => null,
                    'aksi' => 'HAPUS_PERMANEN',
                    'id_pengajuan' => $id,
                    'no_pengajuan' => $no,
                    'keterangan' => "Dihapus permanen otomatis karena tidak dipulihkan lebih dari 30 hari ({$nominal}).",
                ]);
            });

            $jumlah++;
        }

        return $jumlah;
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Tim yang mengajukan SPJ ini. Kolom tim_pengaju menyimpan namanya saat
     * pengajuan dibuat, jadi riwayat lama tetap terbaca walau tim dihapus.
     */
    public function tim(): BelongsTo
    {
        return $this->belongsTo(Tim::class, 'id_tim', 'id_tim');
    }

    /**
     * Daftar penerima yang diusulkan pengaju, urut sesuai nomor di daftarnya.
     * Dipakai Bendahara sebagai isian awal form pencairan.
     */
    public function penerima(): HasMany
    {
        return $this->hasMany(PenerimaPengajuan::class, 'id_pengajuan', 'id_pengajuan')
            ->orderBy('urutan')
            ->orderBy('id_penerima_pengajuan');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(StatusPengajuan::class, 'id_status', 'id_status');
    }

    public function verifikasi()
    {
        return $this->hasMany(Verifikasi::class, 'id_pengajuan', 'id_pengajuan');    
    }

    public function ppk()
    {
        return $this->hasMany(Ppk::class, 'id_pengajuan', 'id_pengajuan');    
    }

    public function bendahara()
    {
        return $this->hasMany(Bendahara::class, 'id_pengajuan', 'id_pengajuan');   
    }

    public function ppspm()
    {
        return $this->hasMany(Ppspm::class, 'id_pengajuan', 'id_pengajuan');    
    }
    
    /**
     * Catatan pembayaran ke penerima (UP/TUP maupun konfirmasi LS).
     * Satu pengajuan bisa punya banyak baris bila dicairkan bertahap.
     */
    public function pembayaran()
    {
        return $this->hasMany(Bendahara::class, 'id_pengajuan', 'id_pengajuan')
            ->whereIn('tahap', ['PEMBAYARAN_LANGSUNG', 'KONFIRMASI']);
    }

    /**
     * Total nominal yang sudah dibayarkan ke penerima.
     * Memakai relasi yang sudah dimuat bila tersedia agar tidak menambah query.
     */
    public function getTotalDibayarAttribute(): float
    {
        if ($this->relationLoaded('bendahara')) {
            return (float) $this->bendahara
                ->whereIn('tahap', ['PEMBAYARAN_LANGSUNG', 'KONFIRMASI'])
                ->sum('nominal');
        }

        return (float) $this->pembayaran()->sum('nominal');
    }

    /**
     * Total nominal pada daftar penerima yang diusulkan pengaju.
     */
    public function getTotalUsulanPenerimaAttribute(): float
    {
        return (float) ($this->relationLoaded('penerima')
            ? $this->penerima->sum('nominal')
            : $this->penerima()->sum('nominal'));
    }

    /**
     * Usulan penerima yang nominalnya belum habis dibayarkan.
     *
     * Pencairan bertahap membayar sebagian nama lebih dulu. Agar Bendahara
     * tidak membayar orang yang sama dua kali, pembayaran yang sudah tercatat
     * dikurangkan dari usulan — dijumlahkan per nama, karena satu nama bisa
     * dibayar beberapa kali dalam termin yang berbeda.
     *
     * @return array<int, array{nama_penerima: string, nominal: float}>
     */
    public function usulanPenerimaBelumDibayar(): array
    {
        $dibayarPerNama = $this->pembayaran()
            ->selectRaw('nama_penerima, sum(nominal) as total')
            ->groupBy('nama_penerima')
            ->pluck('total', 'nama_penerima')
            ->map(fn ($total) => (float) $total);

        // Jatah terbayar dipakai habis baris demi baris, sehingga satu nama yang
        // muncul dua kali di daftar tidak dihitung lunas dua kali.
        $jatah = $dibayarPerNama->all();
        $hasil = [];

        foreach ($this->penerima as $baris) {
            $nama = (string) $baris->nama_penerima;
            $nominal = (float) $baris->nominal;

            $terpakai = min($nominal, (float) ($jatah[$nama] ?? 0));
            $jatah[$nama] = (float) ($jatah[$nama] ?? 0) - $terpakai;

            $sisa = $nominal - $terpakai;

            // Nama yang sudah lunas tidak perlu muncul lagi di form pembayaran.
            if ($sisa <= 0) {
                continue;
            }

            $hasil[] = [
                'nama_penerima' => $nama,
                'nominal' => $sisa,
            ];
        }

        return $hasil;
    }

    public function getSisaPembayaranAttribute(): float
    {
        return max(0, (float) $this->total_nominal - $this->total_dibayar);
    }

    /**
     * Nomor kwitansi yang berlaku untuk pengajuan ini.
     *
     * Satu pengajuan memakai satu nomor kwitansi, jadi nomor yang dicatat pada
     * pembayaran tunai pertama dipakai kembali oleh termin-termin berikutnya.
     */
    public function getNoKwitansiAttribute(): ?string
    {
        if ($this->relationLoaded('bendahara')) {
            return $this->bendahara
                ->whereIn('tahap', ['PEMBAYARAN_LANGSUNG', 'KONFIRMASI'])
                ->whereNotNull('no_kwitansi')
                ->sortBy('id_bendahara')
                ->first()?->no_kwitansi;
        }

        return $this->pembayaran()
            ->whereNotNull('no_kwitansi')
            ->orderBy('id_bendahara')
            ->value('no_kwitansi');
    }

    /**
     * Nomor SPP yang diterbitkan Bendahara untuk pengajuan ini.
     * Dipakai PPK dan PPSPM agar tidak perlu mencari sendiri ke tabel bendahara.
     */
    public function getNoSppAttribute(): ?string
    {
        $spp = $this->relationLoaded('bendahara')
            ? $this->bendahara->where('tahap', 'PENGAJUAN_SPP')->sortByDesc('id_bendahara')->first()
            : $this->bendahara()->where('tahap', 'PENGAJUAN_SPP')->orderByDesc('id_bendahara')->first();

        return $spp?->no_spp;
    }

    public function getTglSppAttribute()
    {
        $spp = $this->relationLoaded('bendahara')
            ? $this->bendahara->where('tahap', 'PENGAJUAN_SPP')->sortByDesc('id_bendahara')->first()
            : $this->bendahara()->where('tahap', 'PENGAJUAN_SPP')->orderByDesc('id_bendahara')->first();

        return $spp?->tgl_spp;
    }

    /**
     * Tanggal pengajuan benar-benar selesai, yaitu saat pembayaran terakhir dicatat.
     * Bernilai null selama pengajuan belum berstatus SELESAI.
     */
    public function getTanggalSelesaiAttribute()
    {
        if ($this->status?->kode_status !== 'SELESAI') {
            return null;
        }

        $terakhir = $this->relationLoaded('bendahara')
            ? $this->bendahara
                ->whereIn('tahap', ['PEMBAYARAN_LANGSUNG', 'KONFIRMASI'])
                ->sortBy('id_bendahara')
                ->last()
            : $this->pembayaran()->orderByDesc('id_bendahara')->first();

        return $terakhir?->tgl_transfer
            ?? $terakhir?->tanggal_proses
            ?? $this->updated_at;
    }

    public function getPersenDibayarAttribute(): float
    {
        $total = (float) $this->total_nominal;

        return $total > 0 ? min(100, round($this->total_dibayar / $total * 100, 1)) : 0;
    }

    public function isLunas(): bool
    {
        return $this->sisa_pembayaran <= 0;
    }

    public function isTahapAktif(string $kodeStatus): bool
    {
        return $this->status?->kode_status === $kodeStatus;
    }

    /**
     * Scope pencarian umum untuk seluruh daftar dan riwayat pengajuan.
     */
    public function scopeCari($query, ?string $keyword)
    {
        $keyword = trim((string) $keyword);
        if ($keyword === '') {
            return $query;
        }

        $like = '%' . $keyword . '%';

        return $query->where(function ($sub) use ($like) {
            $sub->where('no_pengajuan', 'like', $like)
                ->orWhere('no_form_permintaan_bos', 'like', $like)
                ->orWhere('perihal', 'like', $like)
                ->orWhere('keterangan', 'like', $like)
                ->orWhere('tim_pengaju', 'like', $like)
                ->orWhere('nama_penerima', 'like', $like)
                ->orWhereHas('user', fn ($u) => $u->where('nama_lengkap', 'like', $like));
        });
    }

    /**
     * Cek apakah pengajuan saat ini sedang menunggu verifikasi dari user verifikator tertentu.
     */
    public function dapatDiverifikasiOleh(?User $user): bool
    {
        if (! $user || ! $user->isRole('verifikator')) {
            return false;
        }

        $urutan = (int) ($user->urutan_verifikator ?? 1);
        $kode = $this->status?->kode_status;

        return match ($urutan) {
            1 => in_array($kode, ['DIAJUKAN', 'VERIFIKASI_1'], true),
            2 => $kode === 'VERIFIKASI_2',
            default => false,
        };
    }

    /**
     * Label metode pembayaran yang dipakai bersama oleh seluruh role.
     */
    public function getMetodeLabelAttribute(): string
    {
        return match ($this->metode_pembayaran) {
            'LS_BENDAHARA' => 'LS Bendahara',
            'LS_PIHAK_KETIGA' => 'LS Pihak Ketiga',
            'UP_TUP' => 'UP / TUP',
            default => 'Belum Ditentukan',
        };
    }

    public function getJenisPencairanLabelAttribute(): string
    {
        return match ($this->jenis_pencairan) {
            'PENUH' => 'Penuh',
            'PARSIAL' => 'Parsial (bertahap)',
            default => '-',
        };
    }

    /**
     * Terjemahkan id_status pada tabel bendahara/ppk/ppspm.
     * Konvensi yang dipakai service: 1 = ACC, 2 = REVISI, 3 = TOLAK.
     */
    protected function labelStatusPencairan($idStatus): string
    {
        return match ((int) $idStatus) {
            1 => 'Selesai',
            2 => 'Revisi',
            3 => 'Ditolak',
            6 => 'Pengajuan Tertunda',
            default => 'Selesai',
        };
    }

    protected function namaAktor($model, string $default): string
    {
        return $model?->user->nama_lengkap
            ?? $model?->user->name
            ?? $default;
    }

    /**
     * Satu entri timeline untuk sebuah pembayaran ke penerima.
     * Judul diberi nomor termin bila pencairannya bertahap.
     */
    protected function entriPembayaran($log, string $judul, int $termin, int $jumlahTermin, array $dokumenAwal = []): array
    {
        $tunai = $log->cara_bayar === 'TUNAI';

        $label = $jumlahTermin > 1 ? $judul . ' — Termin ' . $termin : $judul;

        $dokumen = $dokumenAwal + [
            'No. SP2D' => $log->no_sp2d,
            'Tgl. SP2D' => $log->tgl_sp2d,
            'Nominal' => $log->nominal !== null
                ? 'Rp ' . number_format((float) $log->nominal, 0, ',', '.')
                : null,
            'Penerima' => $log->nama_penerima ?? $log->atas_nama_rekening,
            'Cara Bayar' => $tunai ? 'Tunai' : 'Transfer',
            ($tunai ? 'Tgl. Pencairan' : 'Tgl. Transfer') => $log->tgl_transfer,
            'No. Kwitansi' => $log->no_kwitansi,
        ];

        return [
            'judul'   => $label,
            'aktor'   => $this->namaAktor($log, 'Bendahara'),
            'waktu'   => $log->tanggal_proses ?? $log->created_at,
            'catatan' => $log->catatan,
            'status'  => 'Selesai',
            'dokumen' => array_filter($dokumen),
        ];
    }

    /**
     * Entri penutup yang menegaskan apakah pembayaran sudah lunas atau masih bersisa.
     */
    protected function entriSisaPembayaran(): array
    {
        $sisa = $this->sisa_pembayaran;

        return [
            'judul'   => $sisa > 0 ? 'Menunggu Pembayaran Berikutnya' : 'Pembayaran Lunas',
            'aktor'   => 'Bendahara',
            'waktu'   => $sisa > 0 ? null : null,
            'catatan' => null,
            'status'  => $sisa > 0 ? 'Sedang Diproses' : 'Selesai',
            'dokumen' => array_filter([
                'Total Pengajuan' => 'Rp ' . number_format((float) $this->total_nominal, 0, ',', '.'),
                'Sudah Dibayar'   => 'Rp ' . number_format($this->total_dibayar, 0, ',', '.'),
                'Sisa'            => $sisa > 0 ? 'Rp ' . number_format($sisa, 0, ',', '.') : null,
            ]),
        ];
    }

    /**
     * Timeline lengkap pengajuan: pengajuan -> verifikasi -> pencairan.
     * Setiap entri membawa dokumen yang diterbitkan pada tahap tersebut
     * sehingga bisa ditampilkan seragam di semua role.
     */
    public function getRiwayatLengkapAttribute()
    {
        $timeline = collect();

        // 1. Pengajuan Awal
        $timeline->push([
            'judul'   => 'Pengajuan Dibuat',
            'aktor'   => $this->user->nama_lengkap ?? $this->user->name ?? 'Pegawai',
            'waktu'   => $this->created_at,
            'catatan' => $this->catatan_pengaju,
            'status'  => 'Selesai',
            'dokumen' => array_filter([
                'No. Pengajuan'            => $this->no_pengajuan,
                'No. Form Permintaan BOS'  => $this->no_form_permintaan_bos,
                'Tim Pengaju'              => $this->tim_pengaju,
                'Nama Penerima'            => $this->nama_penerima,
                'Total Nominal'            => 'Rp ' . number_format((float) $this->total_nominal, 0, ',', '.'),
            ]),
        ]);

        // 2. Verifikasi Tahap 1 & 2
        for ($tahap = 1; $tahap <= 2; $tahap++) {
            $v = $this->verifikasi->where('tahap', $tahap)->sortByDesc('id_verifikasi')->first();

            if ($v) {
                $namaStatus = $v->statusVerifikasi->nama_status ?? null;

                if ($namaStatus) {
                    $statusLower = strtolower($namaStatus);
                    if (str_contains($statusLower, 'setuju') || str_contains($statusLower, 'acc') || str_contains($statusLower, 'selesai')) {
                        $statusLabel = 'Selesai';
                    } elseif (str_contains($statusLower, 'revisi')) {
                        $statusLabel = 'Revisi';
                    } elseif (str_contains($statusLower, 'tolak')) {
                        $statusLabel = 'Ditolak';
                    } else {
                        $statusLabel = 'Sedang Diproses';
                    }
                } else {
                    $statusLabel = match ((int) ($v->id_status_verifikasi ?? 0)) {
                        2       => 'Selesai',
                        3       => 'Revisi',
                        4       => 'Ditolak',
                        default => 'Sedang Diproses',
                    };
                }

                $timeline->push([
                    'judul'   => 'Verifikasi Tahap ' . $tahap,
                    'aktor'   => $v->verifikator->nama_lengkap ?? $v->verifikator->name ?? ('Verifikator ' . $tahap),
                    'waktu'   => $v->tanggal_verifikasi ?? $v->created_at,
                    'catatan' => $v->catatan,
                    'status'  => $statusLabel,
                    'dokumen' => array_filter([
                        'Hasil Verifikasi' => $v->statusVerifikasi->nama_status ?? null,
                    ]),
                ]);

                // Jika tahap ini tidak lolos (revisi / ditolak), hentikan timeline di sini
                if ($statusLabel === 'Revisi' || $statusLabel === 'Ditolak' || in_array($this->status?->kode_status, ['REVISI', 'DITOLAK'], true)) {
                    return $timeline;
                }
            } else {
                // Belum ada verifikasi untuk tahap ini
                $kodeStatus = $this->status?->kode_status;
                $isTahapIni = match ($tahap) {
                    1 => in_array($kodeStatus, ['DIAJUKAN', 'VERIFIKASI_1'], true),
                    2 => $kodeStatus === 'VERIFIKASI_2',
                    default => false,
                };

                if ($isTahapIni) {
                    $timeline->push([
                        'judul'   => 'Verifikasi Tahap ' . $tahap,
                        'aktor'   => 'Verifikator ' . $tahap,
                        'waktu'   => null,
                        'catatan' => 'Menunggu verifikasi Tahap ' . $tahap . '.',
                        'status'  => 'Sedang Diproses',
                        'dokumen' => [],
                    ]);
                }

                return $timeline;
            }
        }

        // 2b. Verifikasi Ketersediaan Dana oleh PPK
        $logPpkVerifikasi = $this->ppk->where('tahap', 'VERIFIKASI_DANA')->sortByDesc('id_ppk')->first();

        if ($logPpkVerifikasi) {
            $statusLabel = match ((int) $logPpkVerifikasi->id_status) {
                \App\Models\StatusPencairan::ACC => 'Selesai',
                \App\Models\StatusPencairan::REVISI => 'Revisi',
                \App\Models\StatusPencairan::DITOLAK => 'Ditolak',
                \App\Models\StatusPencairan::TERTUNDA => 'Pengajuan Tertunda',
                default => 'Sedang Diproses',
            };

            $timeline->push([
                'judul'   => 'Verifikasi Ketersediaan Dana (PPK)',
                'aktor'   => $this->namaAktor($logPpkVerifikasi, 'PPK'),
                'waktu'   => $logPpkVerifikasi->tanggal_proses ?? $logPpkVerifikasi->created_at,
                'catatan' => $logPpkVerifikasi->catatan,
                'status'  => $statusLabel,
                'dokumen' => array_filter([
                    'Ketersediaan Dana' => (int) $logPpkVerifikasi->id_status === \App\Models\StatusPencairan::ACC
                        ? 'Dana Tersedia (Disetujui)'
                        : ((int) $logPpkVerifikasi->id_status === \App\Models\StatusPencairan::TERTUNDA ? 'Dana Belum Tersedia (Tertunda)' : 'Ditolak'),
                ]),
            ]);

            if ($statusLabel !== 'Selesai') {
                return $timeline;
            }
        } elseif ($this->status?->kode_status === 'VERIFIKASI_PPK') {
            $timeline->push([
                'judul'   => 'Verifikasi Ketersediaan Dana (PPK)',
                'aktor'   => 'PPK',
                'waktu'   => null,
                'catatan' => 'Menunggu PPK memastikan ketersediaan dana.',
                'status'  => 'Sedang Diproses',
                'dokumen' => [],
            ]);
            return $timeline;
        } elseif ($this->status?->kode_status === 'DANA_TERTUNDA') {
            $timeline->push([
                'judul'   => 'Verifikasi Ketersediaan Dana (PPK)',
                'aktor'   => 'PPK',
                'waktu'   => null,
                'catatan' => 'Dana belum tersedia. Pengajuan ditunda oleh PPK.',
                'status'  => 'Pengajuan Tertunda',
                'dokumen' => [],
            ]);
            return $timeline;
        }

        // Jika belum masuk tahap pencairan (Bendahara), jangan tampilkan alur bendahara
        if (! in_array($this->status?->kode_status, ['MENUNGGU_PENCAIRAN', 'PROSES_PPK', 'PROSES_PPSPM', 'PROSES_KPPN', 'PROSES_KONFIRMASI_BENDAHARA', 'PENCAIRAN_PARSIAL', 'SELESAI'], true)) {
            return $timeline;
        }

        // 3. Alur Pencairan (Bendahara, PPK, PPSPM, KPPN)
        $bendaharaLogs = $this->bendahara;

        // Jika belum ada tindakan bendahara sama sekali
        if ($bendaharaLogs->isEmpty() && empty($this->metode_pembayaran)) {
            $timeline->push([
                'judul'   => 'Menunggu Keputusan Bendahara',
                'aktor'   => 'Bendahara',
                'waktu'   => null,
                'catatan' => 'Menunggu Bendahara memilih metode pembayaran.',
                'status'  => 'Sedang Diproses',
                'dokumen' => [],
            ]);
            return $timeline;
        }

        // Cek apakah bendahara menolak/meminta revisi (id_status 2 = REVISI, 3 = TOLAK)
        $logRevisiTolakBendahara = $bendaharaLogs->first(
            fn ($item) => in_array((int) $item->id_status, [2, 3], true)
        );

        if ($logRevisiTolakBendahara) {
            $timeline->push([
                'judul'   => 'Keputusan Bendahara',
                'aktor'   => $this->namaAktor($logRevisiTolakBendahara, 'Bendahara'),
                'waktu'   => $logRevisiTolakBendahara->tanggal_proses ?? $logRevisiTolakBendahara->created_at,
                'catatan' => $logRevisiTolakBendahara->catatan,
                'status'  => $this->labelStatusPencairan($logRevisiTolakBendahara->id_status),
                'dokumen' => [],
            ]);
            return $timeline;
        }

        // Jalur UP / TUP — tiap termin pembayaran menjadi satu entri tersendiri.
        if ($this->metode_pembayaran === 'UP_TUP') {
            $daftarBayar = $bendaharaLogs->where('tahap', 'PEMBAYARAN_LANGSUNG')->sortBy('id_bendahara');

            if ($daftarBayar->isEmpty()) {
                $timeline->push([
                    'judul'   => 'Pembayaran Langsung (UP/TUP)',
                    'aktor'   => 'Bendahara',
                    'waktu'   => null,
                    'catatan' => null,
                    'status'  => 'Sedang Diproses',
                    'dokumen' => array_filter(['Metode' => $this->metode_label]),
                ]);

                return $timeline;
            }

            foreach ($daftarBayar->values() as $urutan => $log) {
                $timeline->push($this->entriPembayaran(
                    $log,
                    'Pembayaran Langsung (UP/TUP)',
                    $urutan + 1,
                    $daftarBayar->count()
                ));
            }

            $timeline->push($this->entriSisaPembayaran());

            return $timeline;
        }

        // Jalur Normal (LS Bendahara / LS Pihak Ketiga)
        $logSpp = $bendaharaLogs->where('tahap', 'PENGAJUAN_SPP')->sortByDesc('id_bendahara')->first();
        $timeline->push([
            'judul'   => 'Pengajuan SPP',
            'aktor'   => $this->namaAktor($logSpp, 'Bendahara'),
            'waktu'   => $logSpp ? ($logSpp->tanggal_proses ?? $logSpp->created_at) : null,
            'catatan' => $logSpp?->catatan,
            'status'  => $logSpp ? 'Selesai' : 'Sedang Diproses',
            'dokumen' => array_filter([
                'Metode'     => $this->metode_label,
                'No. SPP'    => $logSpp?->no_spp,
                'Tgl. SPP'   => $logSpp?->tgl_spp,
            ]),
        ]);

        $logPpk = $this->ppk->where('tahap', '!=', 'VERIFIKASI_DANA')->sortByDesc('id_ppk')->first();
        $timeline->push([
            'judul'   => 'Persetujuan SPP oleh PPK',
            'aktor'   => $this->namaAktor($logPpk, 'PPK'),
            'waktu'   => $logPpk ? ($logPpk->tanggal_proses ?? $logPpk->created_at) : null,
            'catatan' => $logPpk?->catatan,
            'status'  => $logPpk ? $this->labelStatusPencairan($logPpk->id_status) : ($logSpp ? 'Sedang Diproses' : 'Belum Dimulai'),
            'dokumen' => array_filter([
                'No. SPP Disetujui' => $logSpp?->no_spp,
                'Tgl. SPP'          => $logSpp?->tgl_spp,
            ]),
        ]);

        $logPpspm = $this->ppspm->sortByDesc('id_ppspm')->first();
        $timeline->push([
            'judul'   => 'Penerbitan SPM & Pengajuan ke KPPN (PPSPM)',
            'aktor'   => $this->namaAktor($logPpspm, 'PPSPM'),
            'waktu'   => $logPpspm ? ($logPpspm->tanggal_proses ?? $logPpspm->created_at) : null,
            'catatan' => $logPpspm?->catatan,
            'status'  => $logPpspm ? $this->labelStatusPencairan($logPpspm->id_status) : ($logPpk ? 'Sedang Diproses' : 'Belum Dimulai'),
            'dokumen' => array_filter([
                'No. SPM'              => $logPpspm?->no_spm,
                'Tgl. SPM'             => $logPpspm?->tgl_spm,
                'Tgl. Ajukan KPPN'     => $logPpspm?->tgl_ajukan_kemenkeu,
            ]),
        ]);

        // Tahap KPPN (Penerbitan SP2D)
        if ($this->status?->kode_status === 'PROSES_KPPN') {
            $timeline->push([
                'judul'   => 'Proses di KPPN (Penerbitan SP2D)',
                'aktor'   => 'KPPN',
                'waktu'   => null,
                'catatan' => 'Berkas SPM telah diajukan ke KPPN. Menunggu proses dan penerbitan SP2D.',
                'status'  => 'Sedang Diproses',
                'dokumen' => array_filter([
                    'No. SPM' => $logPpspm?->no_spm,
                    'Tgl. SPM' => $logPpspm?->tgl_spm,
                ]),
            ]);
        } elseif ($logPpspm && ($logPpspm->no_sp2d || $logPpspm->tgl_sp2d || in_array($this->status?->kode_status, ['PROSES_KONFIRMASI_BENDAHARA', 'PENCAIRAN_PARSIAL', 'SELESAI'], true))) {
            $timeline->push([
                'judul'   => 'Persetujuan KPPN (Penerbitan SP2D)',
                'aktor'   => 'KPPN',
                'waktu'   => $logPpspm->tgl_sp2d ?? $logPpspm->updated_at,
                'catatan' => null,
                'status'  => 'Selesai',
                'dokumen' => array_filter([
                    'No. SP2D'  => $logPpspm->no_sp2d,
                    'Tgl. SP2D' => $logPpspm->tgl_sp2d,
                ]),
            ]);
        }

        $daftarKonfirmasi = $bendaharaLogs->where('tahap', 'KONFIRMASI')->sortBy('id_bendahara');

        if ($daftarKonfirmasi->isNotEmpty()) {
            foreach ($daftarKonfirmasi->values() as $urutan => $log) {
                $timeline->push($this->entriPembayaran(
                    $log,
                    'Konfirmasi Pencairan',
                    $urutan + 1,
                    $daftarKonfirmasi->count(),
                    ['No. SPM' => $log->no_spm ?? $logPpspm?->no_spm]
                ));
            }
        } elseif ($this->status?->kode_status === 'PROSES_KONFIRMASI_BENDAHARA') {
            $timeline->push([
                'judul'   => 'Menunggu Konfirmasi Pencairan',
                'aktor'   => 'Bendahara',
                'waktu'   => null,
                'catatan' => 'SP2D telah terbit. Menunggu Bendahara mencairkan dana ke penerima.',
                'status'  => 'Sedang Diproses',
                'dokumen' => array_filter([
                    'No. SPM'  => $logPpspm?->no_spm,
                    'No. SP2D' => $logPpspm?->no_sp2d,
                ]),
            ]);
        }

        $timeline->push($this->entriSisaPembayaran());

        return $timeline;
    }
}