<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pegawai\StorePengajuanRequest;
use App\Http\Requests\Pegawai\UpdatePengajuanRequest;
use App\Models\PenerimaPengajuan;
use App\Models\Pengajuan;
use App\Models\StatusPengajuan;
use App\Models\StatusVerifikasi;
use App\Models\Verifikasi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use App\Services\FonnteService;
class PengajuanController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Daftar Pengajuan Pegawai
    |--------------------------------------------------------------------------
    */
    /**
     * Kolom yang boleh dipakai untuk mengurutkan daftar pengajuan.
     * Kuncinya adalah nilai ?urut= pada URL, isinya kolom tabel yang dipakai
     * di ORDER BY. Daftar putih ini sekaligus mencegah nilai sembarang dari
     * URL masuk ke query.
     */
    private const KOLOM_URUT = [
        'tanggal_pengajuan' => 'pengajuan.tanggal_pengajuan',
        'total_nominal' => 'pengajuan.total_nominal',
        // tanggal_selesai bukan kolom tabel melainkan accessor, jadi
        // pengurutannya ditangani urutkanTanggalSelesai().
        'tanggal_selesai' => null,
    ];

    public function index(): View
    {
        $urut = array_key_exists((string) request('urut'), self::KOLOM_URUT)
            ? (string) request('urut')
            : 'tanggal_pengajuan';

        $arah = request('arah') === 'asc' ? 'asc' : 'desc';

        $query = Pengajuan::query()
            // bendahara ikut dimuat agar tanggal selesai dan total yang sudah
            // dibayar tidak memicu query per baris.
            ->with(['status', 'bendahara'])
            ->where('id_user', Auth::id());

        if ($kodeStatus = request('status')) {
            $query->whereHas(
                'status',
                fn ($q) => $q->where(
                    'kode_status',
                    $kodeStatus
                )
            );
        }

        if ($cari = trim((string) request('q', ''))) {
            $query->cari($cari);
        }

        if ($urut === 'tanggal_selesai') {
            $this->urutkanTanggalSelesai($query, $arah);
        } else {
            $query->orderBy(self::KOLOM_URUT[$urut], $arah);
        }

        // Pengurut kedua: menjaga urutan baris tetap sama antar halaman bila
        // nilai kolom utamanya seri (mis. beberapa pengajuan di tanggal sama).
        $query->orderByDesc('pengajuan.id_pengajuan');

        $pengajuan = $query
            ->paginate(10)
            ->withQueryString();

        $statusList = StatusPengajuan::query()
            ->orderBy('urutan')
            ->get();

        return view(
            'pegawai.pengajuan.index',
            compact(
                'pengajuan',
                'statusList',
                'urut',
                'arah'
            )
        );
    }


    /**
     * Urutkan berdasarkan tanggal selesai.
     *
     * Tanggal selesai tidak disimpan sebagai kolom; nilainya berasal dari
     * pembayaran terakhir dan hanya berlaku saat pengajuan sudah SELESAI.
     * Ekspresi di bawah menirukan accessor getTanggalSelesaiAttribute() supaya
     * urutan yang muncul sama dengan angka yang dibaca pengguna di tabel.
     * Pengajuan yang belum selesai bernilai NULL sehingga mengelompok di ujung.
     */
    private function urutkanTanggalSelesai($query, string $arah): void
    {
        $idSelesai = (int) StatusPengajuan::query()
            ->where('kode_status', 'SELESAI')
            ->value('id_status');

        // $arah sudah dibatasi pada 'asc'/'desc' oleh index(), dan $idSelesai
        // dikirim sebagai binding, jadi tidak ada nilai dari URL yang masuk
        // ke SQL secara langsung.
        $query->orderByRaw(
            '(case when pengajuan.id_status = ?'
            . ' then ('
            . '   select max(coalesce(b.tgl_transfer, b.tanggal_proses))'
            . '   from bendahara b'
            . '   where b.id_pengajuan = pengajuan.id_pengajuan'
            . "     and b.tahap in ('PEMBAYARAN_LANGSUNG', 'KONFIRMASI')"
            . ' ) end) ' . $arah,
            [$idSelesai]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Form Pengajuan Baru
    |--------------------------------------------------------------------------
    */
    public function create(): View
    {
        return view('pegawai.pengajuan.create', [
            'timPengaju' => $this->timPengaju(),
        ]);
    }


    /**
     * Tim yang diikuti akun yang sedang login.
     * Semua pengajuan SPJ wajib atas nama Tim Kerja.
     * Bila akun belum didaftarkan ke tim di pivot tim_user, tampilkan seluruh tim kerja.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, \App\Models\Tim>
     */
    private function timPengaju()
    {
        $user = auth()->user();
        $user?->loadMissing('tim');

        $tim = $user?->tim ?? collect();

        if ($tim->isEmpty()) {
            return \App\Models\Tim::orderBy('nama_tim')->get();
        }

        return $tim;
    }


    /**
     * Tim yang dipakai sebagai pengaju untuk satu kiriman form.
     *
     * @return \App\Models\Tim|null
     */
    private function timTerpilih(?string $idTim)
    {
        $timList = $this->timPengaju();

        if (! empty($idTim)) {
            $found = $timList->firstWhere('id_tim', (int) $idTim) ?? \App\Models\Tim::find((int) $idTim);
            if ($found) {
                return $found;
            }
        }

        if ($timList->count() === 1) {
            return $timList->first();
        }

        return $timList->first();
    }


    /*
    |--------------------------------------------------------------------------
    | Simpan Pengajuan Baru
    |--------------------------------------------------------------------------
    */
    public function store(StorePengajuanRequest $request): RedirectResponse
    {
        $pengaju = auth()->user();

        /*
         * Verifikator tahap 1 yang mengajukan SPJ-nya sendiri tidak boleh
         * memverifikasi pengajuannya sendiri. Di instansi ini hanya ada satu
         * verifikator per tahap, jadi pengajuannya tidak bisa sekadar
         * dikeluarkan dari antrean — tidak ada yang menggantikan dan pengajuan
         * akan macet selamanya. Karena itu tahap 1 dilewati: pengajuan langsung
         * mulai di VERIFIKASI_2, dan persetujuan tahap 1 dicatat atas nama
         * pengaju itu sendiri supaya riwayatnya tetap utuh (tidak ada tahap
         * yang bolong). Perlakuan ini KHUSUS verifikator tahap 1; tahap 2, 3
         * dan seluruh peran pencairan tetap melalui alur normal.
         */
        $lewatiTahap1 = $pengaju->isRole('verifikator')
            && (int) $pengaju->urutan_verifikator === 1;

        $kodeStatusAwal = $lewatiTahap1 ? 'VERIFIKASI_2' : 'DIAJUKAN';

        $statusAwal = StatusPengajuan::query()
            ->where('kode_status', $kodeStatusAwal)
            ->firstOrFail();

        $tim = $this->timTerpilih($request->input('id_tim'));

        $pengajuan = DB::transaction(function () use ($request, $statusAwal, $lewatiTahap1, $pengaju, $tim) {
            $penerimaList = collect($request->input('penerima', []))
                ->filter(fn ($p) => !empty(trim($p['nama_penerima'] ?? '')) && (float) ($p['nominal'] ?? 0) > 0)
                ->values();

            $namaPenerima = trim((string) $request->nama_penerima);
            if ($namaPenerima === '' && $penerimaList->isNotEmpty()) {
                if ($penerimaList->count() === 1) {
                    $namaPenerima = $penerimaList->first()['nama_penerima'];
                } else {
                    $namaPenerima = $penerimaList->first()['nama_penerima'] . ' dkk. (' . $penerimaList->count() . ' penerima)';
                }
            }

            $pengajuan = Pengajuan::create([
                'no_pengajuan' => $this->generateNoPengajuan(
                    \Carbon\Carbon::parse($request->tanggal_pengajuan)->format('Ymd')
                ),
                'no_form_permintaan_bos' => trim((string) $request->no_form_permintaan_bos),
                'id_user' => $pengaju->id_user,
                'tanggal_pengajuan' => $request->tanggal_pengajuan,
                'perihal' => \Illuminate\Support\Str::limit($request->keterangan, 100, '...'),
                'keterangan' => $request->keterangan,
                'total_nominal' => $request->total_nominal,
                'id_status' => $statusAwal->id_status,
                // Tim pengaju dicatat dua kali dengan sengaja: id_tim untuk
                // menyaring pengajuan rekan satu tim, dan tim_pengaju sebagai
                // cuplikan nama agar dokumen lama tidak berubah bila tim diganti nama.
                'id_tim' => $tim?->id_tim,
                'tim_pengaju' => $tim?->nama_tim,
                'nama_penerima' => $namaPenerima ?: null,
                'catatan_pengaju' => $request->catatan_pengaju,
            ]);
            $tahapTujuan = $lewatiTahap1 ? 2 : 1;
            $pesanVerifikator = $lewatiTahap1
                ? "Pengajuan baru dari {$pengaju->nama_lengkap} (melewati Tahap 1). Mohon segera diverifikasi Tahap 2."
                : "Pengajuan baru dari {$pengaju->nama_lengkap}. Mohon segera diverifikasi Tahap 1.";

            FonnteService::notifyVerifikator($tahapTujuan, FonnteService::formatDetail(
                $pengajuan,
                'PENGAJUAN BARU',
                $pesanVerifikator
            ));

            $this->simpanPenerima($pengajuan, $request->input('penerima', []));

            if ($lewatiTahap1) {
                $statusAcc = StatusVerifikasi::query()
                    ->where('kode_status', 'ACC')
                    ->firstOrFail();

                Verifikasi::create([
                    'id_pengajuan' => $pengajuan->id_pengajuan,
                    'id_verifikator' => $pengaju->id_user,
                    'tahap' => 1,
                    'tanggal_verifikasi' => now(),
                    'id_status_verifikasi' => $statusAcc->id_status_verifikasi,
                    'catatan' => 'Disetujui otomatis: pengajuan ini dibuat oleh verifikator tahap 1 sendiri, sehingga verifikasi tahap 1 dilewati.',
                ]);
            }

            return $pengajuan;
        });

        $pesan = $lewatiTahap1
            ? 'Pengajuan berhasil dibuat. Karena Anda verifikator tahap 1, verifikasi tahap 1 tercatat otomatis dan pengajuan langsung diteruskan ke verifikator tahap 2.'
            : 'Pengajuan berhasil dibuat.';

        return redirect()->route('pengajuan.index')->with('success', $pesan);
    }


    /*
    |--------------------------------------------------------------------------
    | Detail Pengajuan
    |--------------------------------------------------------------------------
    */
    public function show(Pengajuan $pengajuan): View
    {
        /*
         * Authorization dilakukan terlebih dahulu supaya
         * pengguna lain tidak dapat membaca detail pengajuan.
         */
        Gate::authorize('view', $pengajuan);

        /*
         * Seluruh data timeline dimuat melalui relationship.
         *
         * Timeline tidak lagi dibuat dengan query manual karena
         * setiap tahap harus menggunakan status record-nya sendiri.
         */
        $pengajuan->load([
            'status',
            'pemohon',
            'tim',

            // Daftar penerima usulan pengaju, ditampilkan apa adanya di detail.
            'penerima',

            /*
            |--------------------------------------------------------------------------
            | VERIFIKASI
            |--------------------------------------------------------------------------
            */
            'verifikasi' => function ($query) {
                $query
                    ->orderBy('tahap')
                    ->orderBy('id_verifikasi');
            },

            'verifikasi.verifikator',
            'verifikasi.statusVerifikasi',

            /*
            |--------------------------------------------------------------------------
            | BENDAHARA
            |--------------------------------------------------------------------------
            |
            | Bendahara sekarang dapat mempunyai beberapa record:
            |
            | - PENGAJUAN_SPP
            | - PEMBAYARAN_LANGSUNG
            | - KONFIRMASI
            |
            */
            'bendahara' => function ($query) {
                $query->orderBy('id_bendahara');
            },

            'bendahara.user',
            'bendahara.statusPencairan',

            /*
            |--------------------------------------------------------------------------
            | PPK
            |--------------------------------------------------------------------------
            */
            'ppk' => function ($query) {
                $query->orderBy('id_ppk');
            },

            'ppk.user',
            'ppk.statusPencairan',

            /*
            |--------------------------------------------------------------------------
            | PPSPM
            |--------------------------------------------------------------------------
            */
            'ppspm' => function ($query) {
                $query->orderBy('id_ppspm');
            },

            'ppspm.user',
            'ppspm.statusPencairan',
        ]);

        return view(
            'pegawai.pengajuan.show',
            compact('pengajuan')
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Form Revisi Pengajuan
    |--------------------------------------------------------------------------
    */
    public function edit(Pengajuan $pengajuan): View
    {
        $pengajuan->load('status');

        Gate::authorize('update', $pengajuan);

        $pengajuan->load('penerima');

        return view(
            'pegawai.pengajuan.edit',
            compact('pengajuan') + ['timPengaju' => $this->timPengaju()]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Simpan Perbaikan / Revisi
    |--------------------------------------------------------------------------
    */
   public function update(UpdatePengajuanRequest $request, Pengajuan $pengajuan)
    {
        $pengajuan->load('status');
        Gate::authorize('update', $pengajuan);

        $sedangRevisi = $pengajuan->status?->kode_status === 'REVISI';
        $targetRole = null;

        if ($sedangRevisi) {
            // 1. Tentukan status tujuan perbaikan berdasarkan pihak yang meminta revisi terakhir
            $ppspmRevisi = $pengajuan->ppspm()->where('id_status', \App\Models\StatusPencairan::REVISI)->latest('id_ppspm')->first();
            $bendaharaRevisi = $pengajuan->bendahara()->where('id_status', \App\Models\StatusPencairan::REVISI)->latest('id_bendahara')->first();
            $ppkRevisi = $pengajuan->ppk()->where('id_status', \App\Models\StatusPencairan::REVISI)->latest('id_ppk')->first();
            $verifikasiTerakhir = $pengajuan->verifikasi()->latest('id_verifikasi')->first();

            // Cari pihak yang meminta revisi paling mutakhir
            $revisiList = collect([
                ['role' => 'ppspm', 'waktu' => $ppspmRevisi?->tanggal_proses ?? $ppspmRevisi?->created_at],
                ['role' => 'bendahara', 'waktu' => $bendaharaRevisi?->tanggal_proses ?? $bendaharaRevisi?->created_at],
                ['role' => 'ppk', 'waktu' => $ppkRevisi?->tanggal_proses ?? $ppkRevisi?->created_at],
                ['role' => 'verifikator', 'waktu' => ($verifikasiTerakhir && (int) $verifikasiTerakhir->id_status_verifikasi === 3) ? ($verifikasiTerakhir->tanggal_verifikasi ?? $verifikasiTerakhir->created_at) : null],
            ])->filter(fn ($item) => !is_null($item['waktu']))->sortByDesc('waktu')->first();

            $latestRole = $revisiList['role'] ?? null;

            if ($latestRole === 'ppspm') {
                $kodeStatusBaru = 'PROSES_PPK';
                $targetRole = 'ppk';
            } elseif ($latestRole === 'bendahara') {
                $kodeStatusBaru = 'MENUNGGU_PENCAIRAN';
                $targetRole = 'bendahara';
            } elseif ($latestRole === 'ppk') {
                $kodeStatusBaru = 'VERIFIKASI_PPK';
                $targetRole = 'ppk';
            } elseif ($verifikasiTerakhir) {
                $kodeStatusBaru = 'VERIFIKASI_' . min(2, (int) $verifikasiTerakhir->tahap);
                $targetRole = 'verifikator';
            } else {
                $kodeStatusBaru = 'DIAJUKAN';
                $targetRole = 'verifikator';
            }
        } else {
            // Pengajuan diedit sebelum diproses Verifikator 1 -> pertahankan status saat ini
            $kodeStatusBaru = $pengajuan->status?->kode_status ?? 'DIAJUKAN';
        }

        // 2. Ambil id_status dari tabel status pengajuan
        $statusTarget = StatusPengajuan::where('kode_status', $kodeStatusBaru)->firstOrFail();

        $tim = $this->timTerpilih($request->input('id_tim'));

        // 3. Update data pengajuan beserta daftar penerimanya, dalam satu transaksi
        DB::transaction(function () use ($request, $pengajuan, $statusTarget, $tim) {
            $penerimaList = collect($request->input('penerima', []))
                ->filter(fn ($p) => !empty(trim($p['nama_penerima'] ?? '')) && (float) ($p['nominal'] ?? 0) > 0)
                ->values();

            $namaPenerima = trim((string) $request->nama_penerima);
            if ($namaPenerima === '' && $penerimaList->isNotEmpty()) {
                if ($penerimaList->count() === 1) {
                    $namaPenerima = $penerimaList->first()['nama_penerima'];
                } else {
                    $namaPenerima = $penerimaList->first()['nama_penerima'] . ' dkk. (' . $penerimaList->count() . ' penerima)';
                }
            }

            $pengajuan->update([
                'no_form_permintaan_bos' => trim((string) $request->no_form_permintaan_bos),
                'perihal'                => \Illuminate\Support\Str::limit($request->keterangan, 100, '...'),
                'keterangan'        => $request->keterangan,
                'total_nominal'     => $request->total_nominal,
                // Nilai lama dipertahankan bila akun ini sudah tidak punya tim,
                // supaya data pengajuan lama tidak terhapus saat revisi.
                'id_tim'            => $tim?->id_tim ?? $pengajuan->id_tim,
                'tim_pengaju'       => $tim?->nama_tim ?? $pengajuan->tim_pengaju,
                'nama_penerima'     => $namaPenerima ?: null,
                'catatan_pengaju'   => $request->catatan_pengaju,
                'id_status'         => $statusTarget->id_status,
            ]);

            $pengajuan->penerima()->delete();
            $this->simpanPenerima($pengajuan, $request->input('penerima', []));
        });

        if ($sedangRevisi && $targetRole) {
            $pesanRevisi = FonnteService::formatDetail(
                $pengajuan,
                'REVISI PENGAJUAN DIKIRIM',
                "Pengajuan telah direvisi oleh " . auth()->user()->nama_lengkap . " dan dikirim kembali untuk ditinjau ulang."
            );

            if ($targetRole === 'verifikator') {
                $tahapTujuan = $kodeStatusBaru === 'VERIFIKASI_2' ? 2 : 1;
                FonnteService::notifyVerifikator($tahapTujuan, $pesanRevisi);
            } else {
                FonnteService::notifyRole($targetRole, $pesanRevisi);
            }

            return redirect()->route('pengajuan.index')->with('success', 'Pengajuan berhasil diperbaiki dan dikembalikan ke pemeriksa terkait.');
        }

        return redirect()->route('pengajuan.index')->with('success', 'Pengajuan berhasil diperbarui.');
    }


    /*
    |--------------------------------------------------------------------------
    | Hapus Pengajuan (Hanya jika belum diproses Verifikator 1)
    |--------------------------------------------------------------------------
    */
    public function destroy(Pengajuan $pengajuan): RedirectResponse
    {
        $pengajuan->load('status');
        Gate::authorize('delete', $pengajuan);

        $noPengajuan = $pengajuan->no_pengajuan;

        DB::transaction(function () use ($pengajuan) {
            $pengajuan->penerima()->delete();
            $pengajuan->forceDelete();
        });

        return redirect()->route('pengajuan.index')->with('success', "Pengajuan {$noPengajuan} berhasil dihapus.");
    }


    /**
     * Simpan daftar penerima yang diusulkan pengaju.
     *
     * Daftar ini opsional: SPJ dengan satu penerima cukup mengandalkan kolom
     * nama_penerima. Bila diisi (manual atau hasil impor berkas Excel), tiap
     * barisnya disimpan agar Bendahara tidak perlu mengetik ulang nama dan
     * nominal satu per satu saat mencairkan.
     *
     * Baris tanpa nama atau bernominal nol dibuang: impor dari berkas sering
     * menyertakan baris kosong di bawah data.
     *
     * @param  array<int, array<string, mixed>>  $baris
     */
    private function simpanPenerima(Pengajuan $pengajuan, array $baris): void
    {
        $urutan = 0;

        foreach ($baris as $item) {
            if (! is_array($item)) {
                continue;
            }

            $nama = trim((string) ($item['nama_penerima'] ?? ''));
            $nominal = (float) ($item['nominal'] ?? 0);

            if ($nama === '' || $nominal <= 0) {
                continue;
            }

            PenerimaPengajuan::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'urutan' => ++$urutan,
                'nama_penerima' => $nama,
                'nominal' => $nominal,
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Generate Nomor Pengajuan
    |--------------------------------------------------------------------------
    */
    private function generateNoPengajuan(
        string $tanggal
    ): string {
        $prefix = "PGJ-{$tanggal}-";

        $latest = Pengajuan::withTrashed()
            ->where(
                'no_pengajuan',
                'like',
                $prefix . '%'
            )
            ->orderByDesc('no_pengajuan')
            ->lockForUpdate()
            ->value('no_pengajuan');

        $sequence = $latest
            ? ((int) substr($latest, -4)) + 1
            : 1;

        if ($sequence > 9999) {
            throw ValidationException::withMessages([
                'tanggal_pengajuan' =>
                    'Nomor pengajuan untuk tanggal tersebut sudah mencapai batas harian.',
            ]);
        }

        return $prefix .
            str_pad(
                (string) $sequence,
                4,
                '0',
                STR_PAD_LEFT
            );
    }
}