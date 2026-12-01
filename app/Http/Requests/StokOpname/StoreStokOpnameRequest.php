<?php

namespace App\Http\Requests\StokOpname;

use App\Models\Barang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Buat stok opname: semua barang aktif atau satu kategori.
 * - FITUR_OPNAME_APPROVAL=true : hanya membuat draft (Administrator dan Kasir).
 * - FITUR_OPNAME_APPROVAL=false: satu langkah, hasil hitung ikut dikirim (hitung[id_barang][stok_fisik|keterangan])
 *   dan langsung final, jadi khusus Administrator (sama dengan hak menyetujui opname).
 */
class StoreStokOpnameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return config('fitur.opname_approval') || $this->user()->can('setujui-opname');
    }

    public function rules(): array
    {
        $aturan = [
            'id_kategori' => ['nullable', 'integer', Rule::exists('kategori_barang', 'id_kategori')],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];

        if (! config('fitur.opname_approval')) {
            $aturan += [
                'hitung' => ['required', 'array'],
                'hitung.*.stok_fisik' => ['required', 'integer', 'min:0', 'max:1000000'],
                'hitung.*.keterangan' => ['nullable', 'string', 'max:255'],
            ];
        }

        return $aturan;
    }

    public function messages(): array
    {
        return [
            'id_kategori.exists' => 'Kategori tidak ditemukan.',
            'hitung.required' => 'Belum ada hasil hitung yang diisi.',
            'hitung.*.stok_fisik.required' => 'Stok fisik wajib diisi.',
            'hitung.*.stok_fisik.integer' => 'Stok fisik harus bilangan bulat.',
            'hitung.*.stok_fisik.min' => 'Stok fisik tidak boleh negatif.',
            'hitung.*.keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ];
    }

    /** Mode satu langkah: keterangan wajib untuk barang yang stok fisiknya berbeda dari stok sistem saat ini. */
    public function after(): array
    {
        if (config('fitur.opname_approval')) {
            return [];
        }

        return [
            function (Validator $validator) {
                $hitung = (array) $this->input('hitung', []);
                $barang = Barang::whereIn('id_barang', array_keys($hitung))->get()->keyBy('id_barang');

                foreach ($hitung as $id => $baris) {
                    $item = $barang[$id] ?? null;
                    if (! $item || $validator->errors()->has("hitung.{$id}.stok_fisik") || ! is_numeric($baris['stok_fisik'] ?? null)) {
                        continue;
                    }

                    if ((int) $baris['stok_fisik'] !== $item->stok && trim((string) ($baris['keterangan'] ?? '')) === '') {
                        $validator->errors()->add("hitung.{$id}.keterangan", "Keterangan {$item->nama_barang} wajib diisi karena ada selisih.");
                    }
                }
            },
        ];
    }
}
