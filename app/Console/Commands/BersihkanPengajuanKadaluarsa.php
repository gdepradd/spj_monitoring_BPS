<?php

namespace App\Console\Commands;

use App\Models\Pengajuan;
use Illuminate\Console\Command;

class BersihkanPengajuanKadaluarsa extends Command
{
    protected $signature = 'pengajuan:bersihkan-kadaluarsa';

    protected $description = 'Hapus permanen pengajuan yang sudah dihapus lebih dari 30 hari dan tidak dipulihkan';

    public function handle(): int
    {
        $jumlah = Pengajuan::bersihkanKadaluarsa();
        $this->info("Berhasil menghapus permanen {$jumlah} pengajuan kadaluarsa (>30 hari).");

        return self::SUCCESS;
    }
}
