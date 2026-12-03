<?php

namespace App\Http\Controllers\Verifikator;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\StatusVerifikasi;
use App\Models\Verifikasi;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $urutan = (int) ($user->urutan_verifikator ?? 1);

        $kodeStatusTarget = match ($urutan) {
            1 => ['DIAJUKAN', 'VERIFIKASI_1'],
            2 => ['VERIFIKASI_2'],
            default => ['DIAJUKAN', 'VERIFIKASI_1'],
        };

        // 1. Antrean Pengajuan yang Menunggu Tindakan Verifikator Ini
        $antreanPengajuan = Pengajuan::with([
            'pemohon',
            'status',
            'verifikasi' => fn ($q) => $q->orderBy('tahap'),
            'verifikasi.verifikator',
            'verifikasi.statusVerifikasi',
        ])
        ->whereHas('status', fn ($q) => $q->whereIn('kode_status', $kodeStatusTarget))
        ->orderBy('tanggal_pengajuan', 'asc')
        ->get();

        $countMenunggu = $antreanPengajuan->count();
        $nominalMenunggu = (float) $antreanPengajuan->sum('total_nominal');

        // 2. Statistik Keputusan yang Pernah Diambil Verifikator Ini
        $verifikasiKu = Verifikasi::where('id_verifikator', $user->id_user);

        $countAcc = (clone $verifikasiKu)->where('id_status_verifikasi', StatusVerifikasi::ACC)->count();
        $countRevisi = (clone $verifikasiKu)->where('id_status_verifikasi', StatusVerifikasi::REVISI)->count();
        $countTolak = (clone $verifikasiKu)->where('id_status_verifikasi', StatusVerifikasi::TOLAK)->count();
        $totalSelesaiDiperiksa = $countAcc + $countRevisi + $countTolak;

        // ACC bulan ini
        $accBulanIni = (clone $verifikasiKu)
            ->where('id_status_verifikasi', StatusVerifikasi::ACC)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        // 3. Aktivitas Terakhir (5 verifikasi terbaru oleh verifikator ini)
        $aktivitasTerbaru = Verifikasi::with([
            'pengajuan.pemohon',
            'pengajuan.status',
            'statusVerifikasi',
        ])
        ->where('id_verifikator', $user->id_user)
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
