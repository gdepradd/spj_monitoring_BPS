<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminLog extends Model
{
    use HasFactory;

    protected $table = 'admin_logs';
    protected $primaryKey = 'id_admin_log';

    protected $fillable = [
        'id_admin',
        'aksi',
        'id_pengajuan',
        'no_pengajuan',
        'keterangan',
    ];

    public const LABEL_AKSI = [
        'HAPUS' => 'Menghapus Data',
        'PULIHKAN' => 'Memulihkan Data',
        'HAPUS_PERMANEN' => 'Hapus Permanen (>30 Hari)',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_admin', 'id_user');
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'id_pengajuan', 'id_pengajuan')->withTrashed();
    }

    public function getLabelAksiAttribute(): string
    {
        return self::LABEL_AKSI[$this->aksi] ?? $this->aksi;
    }
}
