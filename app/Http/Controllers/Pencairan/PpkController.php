<?php

namespace App\Http\Controllers\Pencairan;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\Ppk;
use App\Models\StatusPencairan;
use App\Models\StatusPengajuan;
use App\Services\FonnteService;
use App\Services\PencairanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PpkController extends Controller
{
    protected $pencairanService;

    public function __construct(PencairanService $pencairanService)
    {
        $this->pencairanService = $pencairanService;
    }

    public function dashboard()
    {
        $countVerifikasiDana = Pengajuan::whereHas('status', fn ($q) => $q->where('kode_status', 'VERIFIKASI_PPK'))->count();
        $countDanaTertunda = Pengajuan::whereHas('status', fn ($q) => $q->where('kode_status', 'DANA_TERTUNDA'))->count();
        $countMenungguSpp = Pengajuan::whereHas('status', fn ($q) => $q->where('kode_status', 'PROSES_PPK'))->count();
        $countMenungguSpm = $countMenungguSpp;
        $totalMenunggu = $countVerifikasiDana + $countDanaTertunda + $countMenungguSpp;

        $pengajuan = Pengajuan::with([
            'user',
            'status',
            'bendahara',
            'verifikasi.statusVerifikasi',
            'verifikasi.verifikator',
        ])
            ->whereHas('status', fn ($q) => $q->whereIn('kode_status', ['VERIFIKASI_PPK', 'DANA_TERTUNDA', 'PROSES_PPK']))
            ->latest('id_pengajuan')
            ->get();

        return view('ppk.dashboard', compact(
            'totalMenunggu',
            'countVerifikasiDana',
            'countDanaTertunda',
            'countMenungguSpp',
            'countMenungguSpm',
            'pengajuan'
        ));
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'semua');
        $q = trim((string) $request->query('q', ''));

        $query = Pengajuan::with(['user', 'status', 'bendahara'])->cari($q);

        if ($tab === 'verifikasi_dana') {
            $query->whereHas('status', fn ($q) => $q->where('kode_status', 'VERIFIKASI_PPK'));
        } elseif ($tab === 'tertunda') {
            $query->whereHas('status', fn ($q) => $q->where('kode_status', 'DANA_TERTUNDA'));
        } elseif ($tab === 'spp' || $tab === 'spm') {
            $query->whereHas('status', fn ($q) => $q->where('kode_status', 'PROSES_PPK'));
        } else {
            $query->whereHas('status', fn ($q) => $q->whereIn('kode_status', ['VERIFIKASI_PPK', 'DANA_TERTUNDA', 'PROSES_PPK']));
        }

        $pengajuan = $query->latest('id_pengajuan')->get();

        $countVerifikasiDana = Pengajuan::whereHas('status', fn ($q) => $q->where('kode_status', 'VERIFIKASI_PPK'))->count();
        $countDanaTertunda = Pengajuan::whereHas('status', fn ($q) => $q->where('kode_status', 'DANA_TERTUNDA'))->count();
        $countMenungguSpp = Pengajuan::whereHas('status', fn ($q) => $q->where('kode_status', 'PROSES_PPK'))->count();
        $countMenungguSpm = $countMenungguSpp;

        return view('ppk.pengajuan.index', compact(
            'pengajuan',
            'tab',
            'q',
            'countVerifikasiDana',
            'countDanaTertunda',
            'countMenungguSpp',
            'countMenungguSpm'
        ));
    }

    public function show($id)
    {
        $pengajuan = Pengajuan::with([
            'user',
            'status',
            'verifikasi' => function ($query) {
                $query->orderBy('tahap');
            },
            'verifikasi.verifikator',
            'verifikasi.statusVerifikasi',
            'bendahara.user',
            'ppk.user',
            'penerima',
            'ppspm.user',
        ])->findOrFail($id);

        return view('ppk.pengajuan.show', compact('pengajuan'));
    }

    /**
     * Keputusan PPK untuk verifikasi ketersediaan dana:
     * - ACC: Dana tersedia -> diteruskan ke Bendahara (MENUNGGU_PENCAIRAN)
     * - TERTUNDA: Dana belum ada -> status DANA_TERTUNDA (dapat diproses kembali nanti)
     * - TOLAK: Pengajuan ditolak (DITOLAK)
     */
    public function verifikasiDana(Request $request, $id)
    {
        $pengajuan = Pengajuan::with('status')->findOrFail($id);

        if (! in_array($pengajuan->status?->kode_status, ['VERIFIKASI_PPK', 'DANA_TERTUNDA'], true)) {
            return redirect()
                ->route('ppk.pengajuan.index')
                ->with('error', 'Pengajuan ini tidak berada pada tahap verifikasi ketersediaan dana PPK.');
        }

        $request->validate([
            'keputusan' => 'required|in:ACC,TERTUNDA,TOLAK',
            'catatan'   => 'nullable|string|max:5000|required_if:keputusan,TERTUNDA,TOLAK',
        ], [
            'keputusan.required'   => 'Keputusan ketersediaan dana wajib dipilih.',
            'catatan.required_if'  => 'Catatan wajib diisi jika dana ditunda atau pengajuan ditolak.',
        ]);

        $keputusan = $request->input('keputusan');
        $catatan = $request->input('catatan');
        $namaPpk = auth()->user()->nama_lengkap ?? auth()->user()->name ?? 'PPK';

        $pengajuan = DB::transaction(function () use ($pengajuan, $keputusan, $catatan) {
            $kodeStatusBerikutnya = match ($keputusan) {
                'ACC'      => 'MENUNGGU_PENCAIRAN',
                'TERTUNDA' => 'DANA_TERTUNDA',
                'TOLAK'    => 'DITOLAK',
            };

            $idStatusPencairan = match ($keputusan) {
                'ACC'      => StatusPencairan::ACC,
                'TERTUNDA' => StatusPencairan::TERTUNDA,
                'TOLAK'    => StatusPencairan::DITOLAK,
            };

            Ppk::create([
                'id_pengajuan'   => $pengajuan->id_pengajuan,
                'id_user'        => auth()->id(),
                'tahap'          => 'VERIFIKASI_DANA',
                'tanggal_proses' => now(),
                'id_status'      => $idStatusPencairan,
                'catatan'        => $catatan,
            ]);

            $statusPengajuan = StatusPengajuan::where('kode_status', $kodeStatusBerikutnya)->firstOrFail();
            $pengajuan->update(['id_status' => $statusPengajuan->id_status]);

            return $pengajuan->fresh('status');
        });

        // Notifikasi Fonnte WA (di luar transaksi)
        if ($keputusan === 'ACC') {
            FonnteService::notifyRole(
                'bendahara',
                FonnteService::formatDetail(
                    $pengajuan,
                    'PENGAJUAN SIAP DICAIRKAN',
                    "PPK ({$namaPpk}) telah memastikan ketersediaan dana (ACC). Pengajuan siap diproses oleh Bendahara.",
                    $catatan
                )
            );

            FonnteService::notifyPengaju(
                $pengajuan,
                FonnteService::formatDetail(
                    $pengajuan,
                    'DANA TERSEDIA (DISETUJUI PPK)',
                    "Ketersediaan dana telah dikonfirmasi oleh PPK ({$namaPpk}). Pengajuan diteruskan ke Bendahara untuk pencairan.",
                    $catatan
                )
            );

            $pesanSukses = 'Ketersediaan dana disetujui (ACC). Pengajuan diteruskan ke Bendahara untuk pencairan.';
        } elseif ($keputusan === 'TERTUNDA') {
            FonnteService::notifyPengaju(
                $pengajuan,
                FonnteService::formatDetail(
                    $pengajuan,
                    'PENGAJUAN TERTUNDA (DANA BELUM TERSEDIA)',
                    "Dana belum tersedia saat ini. Pengajuan Anda ditunda oleh PPK ({$namaPpk}) sampai anggaran siap.",
                    $catatan
                )
            );

            $pesanSukses = 'Pengajuan berhasil dimasukkan ke daftar pengajuan tertunda.';
        } else {
            FonnteService::notifyPengaju(
                $pengajuan,
                FonnteService::formatDetail(
                    $pengajuan,
                    'PENGAJUAN DITOLAK OLEH PPK',
                    "Pengajuan ditolak oleh PPK ({$namaPpk}) pada tahap verifikasi ketersediaan dana.",
                    $catatan
                )
            );

            $pesanSukses = 'Pengajuan telah ditolak.';
        }

        return redirect()->route('ppk.pengajuan.index')->with('success', $pesanSukses);
    }

    public function setujuiSpp(Request $request, $id)
    {
        $pengajuan = Pengajuan::with('status')->findOrFail($id);

        // Hanya boleh diproses saat pengajuan benar-benar berada di tahap PPK (persetujuan SPP).
        if ($pengajuan->status?->kode_status !== 'PROSES_PPK') {
            return redirect()
                ->route('ppk.pengajuan.index')
                ->with('error', 'Pengajuan ini tidak berada pada tahap persetujuan SPP.');
        }

        // SPP dari Bendahara wajib ada sebelum PPK menyetujui.
        $spp = $pengajuan->bendahara()
            ->where('tahap', 'PENGAJUAN_SPP')
            ->orderByDesc('id_bendahara')
            ->first();

        if (! $spp || ! $spp->no_spp) {
            return back()->with('error', 'Dokumen SPP dari Bendahara belum lengkap. Persetujuan belum dapat dilakukan.');
        }

        $data = $request->validate([
            'catatan' => 'nullable|string|max:5000',
        ]);

        $this->pencairanService->ppkSetujuiSpp($pengajuan, $data);

        return redirect()->route('ppk.pengajuan.index')->with('success', 'Dokumen SPP disetujui dan diteruskan ke PPSPM.');
    }

    public function terbitkanSpm(Request $request, $id)
    {
        return $this->setujuiSpp($request, $id);
    }

    public function riwayat(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $riwayat = Ppk::where('id_user', auth()->id())
            ->with(['pengajuan.user', 'pengajuan.status', 'pengajuan.bendahara'])
            ->whereHas('pengajuan', fn ($p) => $p->cari($q))
            ->orderByDesc('id_ppk')
            ->paginate(15)
            ->withQueryString();

        return view('ppk.riwayat', compact('riwayat', 'q'));
    }
}
