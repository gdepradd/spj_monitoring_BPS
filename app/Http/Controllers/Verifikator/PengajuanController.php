<?php

namespace App\Http\Controllers\Verifikator;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\Verifikasi;
use App\Services\VerifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengajuanController extends Controller
{
    protected $verifikasiService;

    public function __construct(VerifikasiService $verifikasiService)
    {
        $this->verifikasiService = $verifikasiService;
    }

    public function index(Request $request)
    {
        $urutan = (int) auth()->user()->urutan_verifikator;
        $q = trim((string) $request->query('q', ''));
        $urut = $request->query('urut', 'terbaru') === 'terlama' ? 'terlama' : 'terbaru';

        $query = Pengajuan::with(['pemohon', 'status']);

        if ($urutan === 1) {
            $query->whereHas('status', fn ($q) => $q->whereIn('kode_status', ['DIAJUKAN', 'VERIFIKASI_1']));
        } elseif ($urutan === 2) {
            $query->whereHas('status', fn ($q) => $q->where('kode_status', 'VERIFIKASI_2'));
        }

        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('keterangan', 'like', $like)
                    ->orWhere('perihal', 'like', $like)
                    ->orWhere('no_pengajuan', 'like', $like)
                    ->orWhere('tim_pengaju', 'like', $like)
                    ->orWhereHas('pemohon', fn ($u) => $u->where('nama_lengkap', 'like', $like));
            });
        }

        $arah = $urut === 'terlama' ? 'asc' : 'desc';
        $pengajuan = $query
            ->orderBy('tanggal_pengajuan', $arah)
            ->orderBy('id_pengajuan', $arah)
            ->get();

        return view('verifikator.pengajuan.index', compact('pengajuan', 'q', 'urut'));
    }

    public function show($id)
    {
        $pengajuan = Pengajuan::with([
            'pemohon',
            'status',

            'verifikasi' => function ($query) {
                $query->orderBy('tahap');
            },

            // Daftar penerima usulan pengaju, ditampilkan di layar ini.
            'penerima',
            'verifikasi.verifikator',
            'verifikasi.statusVerifikasi',
            'ppk.user',
        ])->findOrFail($id);

        $urutan = (int) auth()->user()->urutan_verifikator;

        $kodeStatusYangDiizinkan = match ($urutan) {
            1 => ['DIAJUKAN', 'VERIFIKASI_1'],
            2 => ['VERIFIKASI_2'],
            default => [],
        };

        if (!in_array(
            $pengajuan->status?->kode_status,
            $kodeStatusYangDiizinkan,
            true
        )) {
            abort(
                403,
                'Pengajuan ini tidak berada pada tahap verifikasi Anda.'
            );
        }

        return view(
            'verifikator.pengajuan.show',
            compact('pengajuan')
        );
    }

    public function keputusan(Request $request, $id)
{
    $pengajuan = Pengajuan::findOrFail($id);

    $tahapVerifikator = (int) auth()->user()->urutan_verifikator;

    /*
    |--------------------------------------------------------------------------
    | Pastikan pengajuan memang sedang berada pada tahap verifikator ini
    |--------------------------------------------------------------------------
    */
    $kodeStatusYangDiizinkan = match ($tahapVerifikator) {
        1 => ['DIAJUKAN', 'VERIFIKASI_1'],
        2 => ['VERIFIKASI_2'],
        default => [],
    };

    $pengajuan->load('status');

    if (!in_array(
        $pengajuan->status?->kode_status,
        $kodeStatusYangDiizinkan,
        true
    )) {
        abort(
            403,
            'Pengajuan ini tidak berada pada tahap verifikasi Anda.'
        );
    }

    $request->validate([
        'id_status_verifikasi' => [
            'required',
            'exists:status_verifikasi,id_status_verifikasi',
        ],

        /*
         * 3 = REVISI
         * 4 = TOLAK
         */
        'catatan' => [
            'nullable',
            'required_if:id_status_verifikasi,3,4',
        ],
    ]);

    $this->verifikasiService->prosesKeputusan(
        $pengajuan,
        $request->only([
            'id_status_verifikasi',
            'catatan',
        ]),
        $tahapVerifikator
    );

    return redirect()
        ->route('verifikator.pengajuan.index')
        ->with(
            'success',
            'Keputusan verifikasi berhasil disimpan.'
        );
}

    public function riwayat(Request $request)
    {
        $status = strtolower((string) $request->query('status', ''));
        $q = trim((string) $request->query('q', ''));
        $urutan = (int) (auth()->user()->urutan_verifikator ?? 1);

        $baseQuery = Verifikasi::where('tahap', $urutan)
            ->whereHas('pengajuan', fn ($p) => $p->cari($q));

        $countSemua = (clone $baseQuery)->count();
        $countAcc = (clone $baseQuery)->where('id_status_verifikasi', \App\Models\StatusVerifikasi::ACC)->count();
        $countRevisi = (clone $baseQuery)->where('id_status_verifikasi', \App\Models\StatusVerifikasi::REVISI)->count();
        $countTolak = (clone $baseQuery)->where('id_status_verifikasi', \App\Models\StatusVerifikasi::TOLAK)->count();

        $query = Verifikasi::with([
            'pengajuan.pemohon',
            'pengajuan.status',
            'pengajuan.penerima',
            'pengajuan.tim',
            'statusVerifikasi',
            'verifikator',
        ])
        ->where('tahap', $urutan)
        ->whereHas('pengajuan', fn ($p) => $p->cari($q));

        if ($status === 'acc') {
            $query->where('id_status_verifikasi', \App\Models\StatusVerifikasi::ACC);
        } elseif ($status === 'revisi') {
            $query->where('id_status_verifikasi', \App\Models\StatusVerifikasi::REVISI);
        } elseif ($status === 'tolak') {
            $query->where('id_status_verifikasi', \App\Models\StatusVerifikasi::TOLAK);
        }

        $riwayat = $query->orderByDesc('id_verifikasi')->paginate(15)->withQueryString();

        return view('verifikator.riwayat', compact(
            'riwayat',
            'status',
            'q',
            'countSemua',
            'countAcc',
            'countRevisi',
            'countTolak'
        ));
    }
}