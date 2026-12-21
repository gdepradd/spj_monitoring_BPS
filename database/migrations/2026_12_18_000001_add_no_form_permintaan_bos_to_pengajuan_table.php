<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            if (! Schema::hasColumn('pengajuan', 'no_form_permintaan_bos')) {
                $table->string('no_form_permintaan_bos', 100)->nullable()->after('no_pengajuan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            if (Schema::hasColumn('pengajuan', 'no_form_permintaan_bos')) {
                $table->dropColumn('no_form_permintaan_bos');
            }
        });
    }
};
