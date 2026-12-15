<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_logs', function (Blueprint $table) {
            $table->id('id_admin_log');
            $table->unsignedBigInteger('id_admin')->nullable();
            $table->string('aksi', 30); // HAPUS, PULIHKAN, HAPUS_PERMANEN
            $table->unsignedBigInteger('id_pengajuan')->nullable();
            $table->string('no_pengajuan', 50);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->foreign('id_admin')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_logs');
    }
};
