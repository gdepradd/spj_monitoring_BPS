<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['waktu_selesai', 'waktu_mulai', 'tipe_waktu', 'bulan_kegiatan'] as $col) {
            if (Schema::hasColumn('pengajuan', $col)) {
                Schema::table('pengajuan', function (Blueprint $table) use ($col) {
                    $table->dropColumn($col);
                });
            }
        }
    }

    public function down(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            if (! Schema::hasColumn('pengajuan', 'bulan_kegiatan')) {
                $table->date('bulan_kegiatan')->nullable();
            }
            if (! Schema::hasColumn('pengajuan', 'tipe_waktu')) {
                $table->string('tipe_waktu', 20)->nullable();
            }
            if (! Schema::hasColumn('pengajuan', 'waktu_mulai')) {
                $table->date('waktu_mulai')->nullable();
            }
            if (! Schema::hasColumn('pengajuan', 'waktu_selesai')) {
                $table->date('waktu_selesai')->nullable();
            }
        });
    }
};
