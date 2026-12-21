<?php

namespace App\Http\Controllers\Verifikator;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\StatusVerifikasi;
use App\Models\Verifikasi;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $urutan = (int) ($user->urutan_verifikator ?? 1);
        $q = trim((string) $request->query('q', ''));
        $urut = $request->query('urut', 'terbaru') === 'terlama' ? 'terlama' : 'terbaru';

        $kodeStatusTarget = match ($urutan) {
            1 => ['DIAJUKAN', 'VERIFIKASI_1'],
            2 => ['VERIFIKASI_2'],
            default => ['DIAJUKAN', 'VERIFIKASI_1'],
        };

        // 1. Antrean Pengajuan yang Menunggu Tindakan Verifikator Ini
        $baseAntrean = Pengajuan::with([
            'pemohon',
            'status',
            'verifikasi' => fn ($q) => $q->orderBy('tahap'),
            'verifikasi.verifikator',
            'verifikasi.statusVerifikasi',
        ])
        ->whereHas('status', fn ($query) => $query->whereIn('kode_status', $kodeStatusTarget));

        $countMenunggu = (clone $baseAntrean)->count();
        $nominalMenunggu = (float) (clone $baseAntrean)->sum('total_nominal');

        if ($q !== '') {
            $like = '%' . $q . '%';
            $baseAntrean->where(function ($sub) use ($like) {
                $sub->where('keterangan', 'like', $like)
                    ->orWhere('perihal', 'like', $like)
                    ->orWhere('no_pengajuan', 'like', $like)
                    ->orWhere('tim_pengaju', 'like', $like)
                    ->orWhereHas('pemohon', fn ($u) => $u->where('nama_lengkap', 'like', $like));
            });
        }

        $arah = $urut === 'terlama' ? 'asc' : 'desc';
        $antreanPengajuan = $baseAntrean
            ->orderBy('tanggal_pengajuan', $arah)
            ->orderBy('id_pengajuan', $arah)
            ->get();

        // 2. Statistik Real Kondisi Pengajuan Saat Ini pada Tahap Verifikator Ini
        // (Riwayat historis seluruh keputusan tetap tersedia di halaman Riwayat)
        $latestTahapSub = fn ($q) => $q->where('tahap', $urutan)
            ->whereRaw('id_verifikasi = (SELECT MAX(v2.id_verifikasi) FROM verifikasi v2 WHERE v2.id_pengajuan = verifikasi.id_pengajuan AND v2.tahap = ?)', [$urutan]);

        $latestGlobalSub = fn ($q) => $q->where('tahap', $urutan)
            ->whereRaw('id_verifikasi = (SELECT MAX(v2.id_verifikasi) FROM verifikasi v2 WHERE v2.id_pengajuan = verifikasi.id_pengajuan)');

        // Pengajuan yang keputusan terakhir di tahap ini adalah ACC dan tidak sedang menunggu tindakan ulang di tahap ini
        $baseAccPengajuan = Pengajuan::whereDoesntHave('status', fn ($q) => $q->whereIn('kode_status', $kodeStatusTarget))
            ->whereHas('verifikasi', fn ($q) => $latestTahapSub($q)->where('id_status_verifikasi', StatusVerifikasi::ACC));

        $countAcc = (clone $baseAccPengajuan)->count();

        // ACC bulan ini (real pengajuan unik yang di-ACC bulan ini)
        $accBulanIni = Pengajuan::whereDoesntHave('status', fn ($q) => $q->whereIn('kode_status', $kodeStatusTarget))
            ->whereHas('verifikasi', fn ($q) => $latestTahapSub($q)
                ->where('id_status_verifikasi', StatusVerifikasi::ACC)
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year))
            ->count();

        // Pengajuan yang SAAT INI berstatus REVISI dan revisi terakhir berasal dari tahap ini
        $countRevisi = Pengajuan::whereHas('status', fn ($q) => $q->where('kode_status', 'REVISI'))
            ->whereHas('verifikasi', fn ($q) => $latestGlobalSub($q)->where('id_status_verifikasi', StatusVerifikasi::REVISI))
            ->count();

        // Pengajuan yang SAAT INI berstatus DITOLAK dan penolakan berasal dari tahap ini
        $countTolak = Pengajuan::whereHas('status', fn ($q) => $q->where('kode_status', 'DITOLAK'))
            ->whereHas('verifikasi', fn ($q) => $latestGlobalSub($q)->where('id_status_verifikasi', StatusVerifikasi::TOLAK))
            ->count();

        $totalSelesaiDiperiksa = $countAcc + $countRevisi + $countTolak;

        // 3. Aktivitas Terakhir (5 verifikasi terbaru pada tahap ini, beserta nama pelaksananya)
        $aktivitasTerbaru = Verifikasi::with([
            'pengajuan.pemohon',
            'pengajuan.status',
            'statusVerifikasi',
            'verifikator',
        ])
        ->where('tahap', $urutan)
        ->whereHas('pengajuan')
        ->orderByDesc('id_verifikasi')
        ->take(5)
        ->get();

        // 4. Rekapitulasi per Tim Pengaju dalam antrean saat ini (selalu atas nama tim)
        $rekapTim = $antreanPengajuan->groupBy(fn ($item) => $item->tim_pengaju ?: ($item->tim->nama_tim ?? 'Umum'))
            ->map(fn ($group) => [
                'jumlah' => $group->count(),
                'total_nominal' => (float) $group->sum('total_nominal'),
            ]);

        return view('verifikator.dashboard', compact(
            'user',
            'urutan',
            'q',
            'urut',
            'antreanPengajuan',
            'countMenunggu',
            'nominalMenunggu',
            'countAcc',
            'countRevisi',
            'countTolak',
            'totalSelesaiDiperiksa',
            'accBulanIni',
            'aktivitasTerbaru',
            'rekapTim'
        ));
    }
}
