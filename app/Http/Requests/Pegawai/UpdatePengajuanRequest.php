<?php

namespace App\Http\Requests\Pegawai;

use App\Models\Pengajuan;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePengajuanRequest extends FormRequest
{
    use AturanPengajuan;

    public function authorize(): bool
    {
        // Kepemilikan dan syarat status REVISI diperiksa Gate::authorize('update')
        // di controller; di sini cukup dipastikan perannya boleh mengajukan.
        return $this->user()?->can('create', Pengajuan::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge([
            'tanggal_pengajuan' => ['required', 'date'],
            'no_form_permintaan_bos' => ['required', 'string', 'max:100'],
            'nama_penerima' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['required', 'string', 'max:5000'],
            'total_nominal' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'catatan_pengaju' => ['nullable', 'string', 'max:5000'],
        ], $this->aturanTim(), $this->aturanPenerima());
    }

    public function messages(): array
    {
        return array_merge([
            'no_form_permintaan_bos.required' => 'No. Form Permintaan BOS wajib diisi.',
            'no_form_permintaan_bos.max' => 'No. Form Permintaan BOS maksimal 100 karakter.',
        ], $this->pesanPenerima());
    }

    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $this->periksaTotalPenerima($validator);

        $validator->after(function ($validator) {
            $penerima = $this->input('penerima', []);
            $adaPenerimaDaftar = is_array($penerima) && collect($penerima)->filter(fn ($p) => !empty(trim($p['nama_penerima'] ?? '')))->isNotEmpty();

            if (! $adaPenerimaDaftar) {
                $validator->errors()->add('penerima', 'Daftar penerima pembayaran wajib diisi minimal 1 penerima.');
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $this->normalkanRupiah();
    }
}
