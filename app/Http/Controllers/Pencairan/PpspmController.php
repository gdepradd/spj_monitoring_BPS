<?php

namespace App\Http\Controllers\Pencairan;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\Ppspm;
use App\Models\StatusPencairan;
use App\Models\StatusPengajuan;
use App\Services\PencairanService;
use Illuminate\Http\Request;

class PpspmController extends Controller
{
    protected $pencairanService;

    public function __construct(PencairanService $pencairanService)
    {
        $this->pencairanService = $pencairanService;
    }

    public function dashboard()
    {
        $idProsesPpspm = StatusPengajuan::where('kode_status', 'PROSES_PPSPM')->value('id_status');
        $idProsesKppn  = StatusPengajuan::where('kode_status', 'PROSES_KPPN')->value('id_status');
        $idSelesai     = StatusPengajuan::where('kode_status', 'SELESAI')->value('id_status');
        $idRevisi      = StatusPengajuan::where('kode_status', 'REVISI')->value('id_status');

        $countMenunggu = Pengajuan::where('id_status', $idProsesPpspm)->count();
        $countKppn     = Pengajuan::where('id_status', $idProsesKppn)->count();
        $countAcc      = Pengajuan::where('id_status', $idSelesai)
            ->orWhereHas('ppspm', fn ($q) => $q->where('id_status', StatusPencairan::ACC))
            ->count();
        $countRevisi   = Pengajuan::where('id_status', $idRevisi)
            ->whereHas('ppspm', fn ($q) => $q->where('id_status', StatusPencairan::REVISI))
            ->count();

        $totalMenunggu = $countMenunggu;

        // Ambil pengajuan aktif yang relevan untuk PPSPM (menunggu tindakan dan pantau KPPN)
        $pengajuan = Pengajuan::with(['user', 'status', 'bendahara', 'ppk', 'ppspm'])
            ->whereIn('id_status', array_filter([$idProsesPpspm, $idProsesKppn]))
            ->latest('id_pengajuan')
            ->get();

        return view('ppspm.dashboard', compact(
            'totalMenunggu',
            'countMenunggu',
            'countKppn',
            'countAcc',
            'countRevisi',
            'pengajuan'
        ));
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'menunggu');
        $q = trim((string) $request->query('q', ''));

        $idProsesPpspm = StatusPengajuan::where('kode_status', 'PROSES_PPSPM')->value('id_status');
        $idProsesKppn  = StatusPengajuan::where('kode_status', 'PROSES_KPPN')->value('id_status');
        $idSelesai     = StatusPengajuan::where('kode_status', 'SELESAI')->value('id_status');
        $idRevisi      = StatusPengajuan::where('kode_status', 'REVISI')->value('id_status');

        $countMenunggu = Pengajuan::where('id_status', $idProsesPpspm)->count();
        $countKppn     = Pengajuan::where('id_status', $idProsesKppn)->count();
        $countAcc      = Pengajuan::where('id_status', $idSelesai)
            ->orWhereHas('ppspm', fn ($q) => $q->where('id_status', StatusPencairan::ACC))
            ->count();
        $countRevisi   = Pengajuan::where('id_status', $idRevisi)
            ->whereHas('ppspm', fn ($q) => $q->where('id_status', StatusPencairan::REVISI))
            ->count();

        $query = Pengajuan::with(['user', 'status', 'bendahara', 'ppk', 'ppspm'])->cari($q);

        if ($tab === 'kppn') {
            $query->where('id_status', $idProsesKppn);
        } elseif ($tab === 'revisi') {
            $query->where('id_status', $idRevisi)
                ->whereHas('ppspm', fn ($q) => $q->where('id_status', StatusPencairan::REVISI));
        } elseif ($tab === 'selesai' || $tab === 'acc') {
            $query->where(function ($sub) use ($idSelesai) {
                $sub->where('id_status', $idSelesai)
                    ->orWhereHas('ppspm', fn ($q) => $q->where('id_status', StatusPencairan::ACC));
            });
        } elseif ($tab === 'semua') {
            $query->where(function ($q) use ($idProsesPpspm, $idProsesKppn, $idRevisi, $idSelesai) {
                $q->whereIn('id_status', array_filter([$idProsesPpspm, $idProsesKppn]))
                    ->orWhereHas('ppspm');
            });
        } else {
            // default: menunggu tindakan PPSPM
            $tab = 'menunggu';
            $query->where('id_status', $idProsesPpspm);
        }

        $pengajuan = $query->latest('id_pengajuan')->get();

        return view('ppspm.pengajuan.index', compact(
            'pengajuan',
            'tab',
            'q',
            'countMenunggu',
            'countKppn',
            'countAcc',
            'countRevisi'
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

        return view('ppspm.pengajuan.show', compact('pengajuan'));
    }

    /**
     * Keputusan PPSPM pada tahap PROSES_PPSPM:
     * - ACC: Terbitkan SPM dan teruskan ke KPPN (PROSES_KPPN)
     * - REVISI: Kembalikan pengajuan ke pengaju (REVISI)
     */
    public function keputusan(Request $request, $id)
    {
        $pengajuan = Pengajuan::with('status')->findOrFail($id);

        if ($pengajuan->status?->kode_status !== 'PROSES_PPSPM') {
            return redirect()
                ->route('ppspm.pengajuan.index')
                ->with('error', 'Pengajuan ini tidak berada pada tahap keputusan PPSPM.');
        }

        $request->validate([
            'keputusan' => 'required|in:ACC,REVISI',
            'no_spm'    => 'required_if:keputusan,ACC|nullable|string|max:100',
            'tgl_spm'   => 'required_if:keputusan,ACC|nullable|date',
            'catatan'   => 'required_if:keputusan,REVISI|nullable|string|max:5000',
        ], [
            'keputusan.required'   => 'Keputusan wajib dipilih (ACC atau Revisi).',
            'no_spm.required_if'   => 'Nomor SPM wajib diisi jika menyetujui pengajuan.',
            'tgl_spm.required_if'  => 'Tanggal SPM wajib diisi jika menyetujui pengajuan.',
            'catatan.required_if'  => 'Catatan revisi wajib diisi jika meminta perbaikan berkas.',
        ]);

        $this->pencairanService->ppspmKeputusan($pengajuan, $request->all());

        if ($request->input('keputusan') === 'ACC') {
            return redirect()->route('ppspm.pengajuan.index', ['tab' => 'kppn'])
                ->with('success', 'SPM berhasil disetujui & diterbitkan! Pengajuan kini dipantau di tab Pantau Status KPPN.');
        }

        return redirect()->route('ppspm.pengajuan.index', ['tab' => 'revisi'])
            ->with('success', 'Pengajuan berhasil dikembalikan ke pengaju untuk direvisi. Setelah diperbaiki, akan diperiksa kembali oleh PPK.');
    }

    /**
     * Keputusan / Pemantauan Status KPPN oleh PPSPM pada tahap PROSES_KPPN:
     * - ACC_KPPN:
     *   - LS Pihak Ketiga -> pengajuan langsung SELESAI
     *   - LS Bendahara    -> diteruskan ke Bendahara (PROSES_KONFIRMASI_BENDAHARA)
     * - REVISI_KPPN: KPPN meminta revisi -> pengajuan REVISI (kembali ke pengaju, lalu PPK)
     */
    public function kppnKeputusan(Request $request, $id)
    {
        $pengajuan = Pengajuan::with('status')->findOrFail($id);

        if ($pengajuan->status?->kode_status !== 'PROSES_KPPN') {
            return redirect()
                ->route('ppspm.pengajuan.index')
                ->with('error', 'Pengajuan ini tidak berada pada tahap pemantauan KPPN.');
        }

        $request->validate([
            'keputusan' => 'required|in:ACC_KPPN,REVISI_KPPN',
            'no_sp2d'   => 'nullable|string|max:100',
            'tgl_sp2d'  => 'nullable|date',
            'catatan'   => 'required_if:keputusan,REVISI_KPPN|nullable|string|max:5000',
        ], [
            'keputusan.required'  => 'Keputusan KPPN wajib dipilih.',
            'catatan.required_if' => 'Catatan revisi dari KPPN wajib diisi jika meminta perbaikan.',
        ]);

        $this->pencairanService->ppspmKppnKeputusan($pengajuan, $request->all());

        if ($request->input('keputusan') === 'ACC_KPPN') {
            $pesan = $pengajuan->metode_pembayaran === 'LS_PIHAK_KETIGA'
                ? 'Persetujuan KPPN berhasil dicatat. Pengajuan LS Pihak Ketiga telah SELESAI.'
                : 'Persetujuan KPPN berhasil dicatat. Pengajuan diteruskan ke Bendahara untuk pencairan ke penerima.';

            return redirect()->route('ppspm.pengajuan.index', ['tab' => 'selesai'])
                ->with('success', $pesan);
        }

        return redirect()->route('ppspm.pengajuan.index', ['tab' => 'revisi'])
            ->with('success', 'Catatan revisi KPPN berhasil dikirim. Pengajuan dikembalikan ke pengaju untuk direvisi.');
    }

    /**
     * Alias route ajukan-kemenkeu untuk kompatibilitas.
     */
    public function ajukanKemenkeu(Request $request, $id)
    {
        $request->merge(['keputusan' => 'ACC']);
        return $this->keputusan($request, $id);
    }

    public function riwayat(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $riwayat = Ppspm::where('id_user', auth()->id())
            ->with(['pengajuan.user', 'pengajuan.status'])
            ->whereHas('pengajuan', fn ($p) => $p->cari($q))
            ->orderByDesc('id_ppspm')
            ->paginate(15)
            ->withQueryString();

        return view('ppspm.riwayat', compact('riwayat', 'q'));
    }
}
