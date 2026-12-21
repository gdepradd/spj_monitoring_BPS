<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\StatusPengajuan;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $qTim = trim((string) $request->query('q_tim', ''));

        $statusCounts = StatusPengajuan::query()
            ->orderBy('urutan')
            ->withCount([
                'pengajuan as jumlah' => fn ($query) =>
                    $query->where('id_user', $userId),
            ])
            ->get();

        $total = Pengajuan::where('id_user', $userId)
            ->count();

        $aktif = Pengajuan::where('id_user', $userId)
            ->whereHas('status', function ($query) {
                $query->whereNotIn(
                    'kode_status',
                    ['SELESAI', 'DITOLAK']
                );
            })
            ->count();

        $revisi = Pengajuan::where('id_user', $userId)
            ->whereHas('status', function ($query) {
                $query->where('kode_status', 'REVISI');
            })
            ->count();

        $selesai = Pengajuan::where('id_user', $userId)
            ->whereHas('status', function ($query) {
                $query->where('kode_status', 'SELESAI');
            })
            ->count();

        [$timSaya, $pengajuanTim] = $this->pengajuanSatuTim(Auth::user(), $qTim);

        return view('pegawai.dashboard', compact(
            'statusCounts',
            'total',
            'aktif',
            'revisi',
            'selesai',
            'timSaya',
            'pengajuanTim',
            'qTim'
        ));
    }

    /**
     * Pengajuan rekan satu tim, untuk panel di bawah ringkasan pengajuan pribadi.
     *
     * Satu orang bisa tergabung di beberapa tim, jadi yang ditarik adalah
     * pengajuan dari seluruh tim yang ia ikuti. Penyaringannya memakai
     * pengajuan.id_tim — yaitu tim yang dinyatakan pengaju saat membuat SPJ —
     * bukan keanggotaan pengaju saat ini, supaya pengajuan tidak ikut berpindah
     * ketika seseorang masuk atau keluar tim di kemudian hari.
     *
     * Pengajuan milik sendiri dikecualikan karena sudah tampil di panel atas, dan
     * pengajuan berstatus DITOLAK ikut ditampilkan agar progres terbaca apa adanya.
     * User tanpa tim mendapat koleksi kosong sehingga panelnya tidak dirender.
     *
     * @return array{0: \Illuminate\Database\Eloquent\Collection, 1: \Illuminate\Support\Collection}
     */
    private function pengajuanSatuTim(User $user, string $qTim = ''): array
    {
        $user->loadMissing('tim');
        $idTim = $user->idTim();

        if ($idTim->isEmpty()) {
            return [$user->tim, collect()];
        }

        $pengajuan = Pengajuan::query()
            ->with(['user:id_user,nama_lengkap', 'status', 'tim:id_tim,nama_tim'])
            ->whereIn('id_tim', $idTim)
            ->where('id_user', '!=', $user->id_user)
            ->when($qTim !== '', function ($query) use ($qTim) {
                $like = '%' . $qTim . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('no_pengajuan', 'like', $like)
                        ->orWhere('no_form_permintaan_bos', 'like', $like)
                        ->orWhere('perihal', 'like', $like)
                        ->orWhere('keterangan', 'like', $like)
                        ->orWhere('tim_pengaju', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('nama_lengkap', 'like', $like))
                        ->orWhereHas('tim', fn ($t) => $t->where('nama_tim', 'like', $like));
                });
            })
            ->orderByDesc('id_pengajuan')
            ->when($qTim === '', fn ($q) => $q->limit(10), fn ($q) => $q->limit(50))
            ->get();

        return [$user->tim, $pengajuan];
    }
}
