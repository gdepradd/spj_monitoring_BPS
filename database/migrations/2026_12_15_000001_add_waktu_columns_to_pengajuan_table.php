<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            if (! Schema::hasColumn('pengajuan', 'tipe_waktu')) {
                $table->string('tipe_waktu', 20)->nullable()->after('bulan_kegiatan');
            }
            if (! Schema::hasColumn('pengajuan', 'waktu_mulai')) {
                $table->date('waktu_mulai')->nullable()->after('tipe_waktu');
            }
            if (! Schema::hasColumn('pengajuan', 'waktu_selesai')) {
                $table->date('waktu_selesai')->nullable()->after('waktu_mulai');
            }
        });

        // Isi data lama yang hanya memiliki bulan_kegiatan agar tetap konsisten
        DB::table('pengajuan')
            ->whereNotNull('bulan_kegiatan')
            ->whereNull('tipe_waktu')
            ->update([
                'tipe_waktu' => 'fix',
                'waktu_mulai' => DB::raw('bulan_kegiatan'),
                'waktu_selesai' => DB::raw('bulan_kegiatan'),
            ]);
    }

    public function down(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            foreach (['waktu_selesai', 'waktu_mulai', 'tipe_waktu'] as $col) {
                if (Schema::hasColumn('pengajuan', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
