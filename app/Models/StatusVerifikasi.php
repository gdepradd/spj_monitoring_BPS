<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatusVerifikasi extends Model
{
    public const MENUNGGU = 1;
    public const ACC = 2;
    public const REVISI = 3;
    public const TOLAK = 4;

    protected $table = 'status_verifikasi';
    protected $primaryKey = 'id_status_verifikasi';
    public $timestamps = false;

    protected $fillable = [
        'kode_status',
        'nama_status',
        'keterangan',
    ];
}
