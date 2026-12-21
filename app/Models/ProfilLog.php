<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilLog extends Model
{
    use HasFactory;

    protected $table = 'profil_logs';
    protected $primaryKey = 'id_log';

    protected $fillable = [
        'id_user',
        'diubah_oleh',
        'kolom',
        'nilai_lama',
        'nilai_baru',
    ];

    public const LABEL_KOLOM = [
        'nama_lengkap' => 'Username / Nama',
        'no_hp' => 'No. HP / WhatsApp',
        'notifikasi_wa' => 'Notifikasi WhatsApp',
        'email' => 'Email',
        'password' => 'Password',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh', 'id_user');
    }

    public function getLabelKolomAttribute(): string
    {
        return self::LABEL_KOLOM[$this->kolom] ?? ucfirst(str_replace('_', ' ', $this->kolom));
    }

    /**
     * Catat perubahan kolom profil yang benar-benar berubah.
     *
     * @param  array<string, mixed>  $sebelum
     * @param  array<string, mixed>  $sesudah
     */
    public static function catatPerubahan(User $user, array $sebelum, array $sesudah, ?int $pelakuId = null): void
    {
        $pelakuId ??= auth()->id() ?? $user->id_user;

        foreach ($sesudah as $kolom => $nilaiBaru) {
            $nilaiLama = $sebelum[$kolom] ?? null;

            if ($kolom === 'notifikasi_wa') {
                $lamaStr = $nilaiLama ? 'Aktif' : 'Nonaktif';
                $baruStr = $nilaiBaru ? 'Aktif' : 'Nonaktif';
            } else {
                $lamaStr = $nilaiLama === null ? '' : trim((string) $nilaiLama);
                $baruStr = $nilaiBaru === null ? '' : trim((string) $nilaiBaru);
            }

            if ($lamaStr === $baruStr) {
                continue;
            }

            self::create([
                'id_user' => $user->id_user,
                'diubah_oleh' => $pelakuId,
                'kolom' => $kolom,
                'nilai_lama' => $lamaStr !== '' ? $lamaStr : null,
                'nilai_baru' => $baruStr !== '' ? $baruStr : null,
            ]);
        }
    }
}
