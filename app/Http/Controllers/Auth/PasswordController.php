<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ProfilLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Halaman profil akun sendiri: ubah No. HP dan ganti password.
     * Terbuka untuk semua role.
     */
    public function edit(): View
    {
        return view('akun.password');
    }

    /**
     * Simpan perubahan username/nama dan No. HP / WhatsApp milik akun sendiri.
     */
    public function updateProfil(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validateWithBag('updateProfil', [
            'nama_lengkap' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) use ($user) {
                    $dipakai = User::whereRaw('LOWER(nama_lengkap) = ?', [strtolower(trim((string) $value))])
                        ->where('id_user', '!=', $user->id_user)
                        ->exists();

                    if ($dipakai) {
                        $fail('Username / nama tersebut sudah digunakan oleh akun lain.');
                    }
                },
            ],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9]{7,20}$/'],
            'notifikasi_wa' => ['nullable', 'boolean'],
        ], [
            'nama_lengkap.required' => 'Username / nama wajib diisi.',
            'nama_lengkap.max'      => 'Username / nama maksimal 255 karakter.',
            'no_hp.regex'           => 'Format nomor HP tidak valid. Gunakan angka saja (boleh diawali +).',
            'no_hp.max'             => 'Nomor HP maksimal 20 karakter.',
        ]);

        $validated['nama_lengkap'] = trim($validated['nama_lengkap']);
        $validated['notifikasi_wa'] = $request->boolean('notifikasi_wa');

        $sebelum = $user->only(['nama_lengkap', 'no_hp', 'notifikasi_wa']);
        $user->update($validated);

        ProfilLog::catatPerubahan($user, $sebelum, $validated, $user->id_user);

        return back()->with('success_profil', 'Profil berhasil diperbarui.');
    }

    /**
     * Toggle aktif/nonaktif notifikasi WhatsApp milik akun sendiri dari sidebar/halaman akun.
     */
    public function toggleNotifikasiWa(Request $request): RedirectResponse
    {
        $user = $request->user();
        $sebelum = ['notifikasi_wa' => (bool) $user->notifikasi_wa];
        $statusBaru = ! $sebelum['notifikasi_wa'];

        $user->update(['notifikasi_wa' => $statusBaru]);

        ProfilLog::catatPerubahan($user, $sebelum, ['notifikasi_wa' => $statusBaru], $user->id_user);

        $pesan = $statusBaru
            ? 'Notifikasi WhatsApp diaktifkan.'
            : 'Notifikasi WhatsApp dimatikan.';

        return back()->with('success', $pesan);
    }

    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed', 'different:current_password'],
        ], [
            'current_password.required'       => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required'               => 'Password baru wajib diisi.',
            'password.min'                    => 'Password baru minimal :min karakter.',
            'password.confirmed'              => 'Ulangi password baru tidak sama dengan password baru.',
            'password.different'              => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        ProfilLog::create([
            'id_user' => $user->id_user,
            'diubah_oleh' => $user->id_user,
            'kolom' => 'password',
            'nilai_lama' => '***',
            'nilai_baru' => 'Password diperbarui',
        ]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
