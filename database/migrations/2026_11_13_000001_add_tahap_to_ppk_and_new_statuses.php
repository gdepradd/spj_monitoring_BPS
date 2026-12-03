<?php

use App\Models\StatusPencairan;
use App\Models\StatusPengajuan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom tahap pada tabel ppk bila belum ada
        if (! Schema::hasColumn('ppk', 'tahap')) {
            Schema::table('ppk', function (Blueprint $table) {
                $table->string('tahap', 50)->default('PENERBITAN_SPM')->after('id_user');
            });
        }

        // 2. Tambah status TERTUNDA pada status_pencairan (id 6)
        DB::table('status_pencairan')->updateOrInsert(
            ['id_status_pencairan' => 6],
            [
                'kode_status' => 'TERTUNDA',
                'nama_status' => 'Tertunda',
                'keterangan'  => 'Pengajuan ditunda karena dana belum tersedia.',
            ]
        );

        // 3. Tambah status VERIFIKASI_PPK dan DANA_TERTUNDA pada status_pengajuan
        StatusPengajuan::updateOrCreate(
            ['kode_status' => 'VERIFIKASI_PPK'],
            [
                'nama_status' => 'Verifikasi PPK',
                'keterangan'  => 'Menunggu PPK memastikan ketersediaan dana',
                'urutan'      => 4,
            ]
        );

        StatusPengajuan::updateOrCreate(
            ['kode_status' => 'DANA_TERTUNDA'],
            [
                'nama_status' => 'Dana Belum Tersedia (Tertunda)',
                'keterangan'  => 'Dana belum tersedia, pengajuan ditunda oleh PPK sampai anggaran siap',
                'urutan'      => 5,
            ]
        );

        // 4. Update pengajuan lama yang masih berstatus VERIFIKASI_3 ke VERIFIKASI_PPK
        // agar tidak melanggar foreign key constraint (restrictOnDelete) di MySQL production
        $statusV3 = StatusPengajuan::where('kode_status', 'VERIFIKASI_3')->first();
        $statusVppk = StatusPengajuan::where('kode_status', 'VERIFIKASI_PPK')->first();

        if ($statusV3 && $statusVppk) {
            DB::table('pengajuan')->where('id_status', $statusV3->id_status)->update([
                'id_status' => $statusVppk->id_status,
            ]);

            $statusV3->delete();
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ppk', 'tahap')) {
            Schema::table('ppk', function (Blueprint $table) {
                $table->dropColumn('tahap');
            });
        }

        DB::table('status_pencairan')->where('id_status_pencairan', 6)->delete();
        StatusPengajuan::whereIn('kode_status', ['VERIFIKASI_PPK', 'DANA_TERTUNDA'])->delete();
    }
};
