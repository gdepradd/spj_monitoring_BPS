<?php

use App\Models\StatusPengajuan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        StatusPengajuan::updateOrCreate(
            ['kode_status' => 'PROSES_KPPN'],
            [
                'nama_status' => 'Proses KPPN',
                'keterangan'  => 'SPM telah disetujui PPSPM dan diajukan ke KPPN, menunggu persetujuan/SP2D',
                'urutan'      => 11,
            ]
        );
    }

    public function down(): void
    {
        StatusPengajuan::where('kode_status', 'PROSES_KPPN')->delete();
    }
};
