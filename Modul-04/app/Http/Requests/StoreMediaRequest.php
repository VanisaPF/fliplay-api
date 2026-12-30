<?php

namespace App\Http\Requests;

use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'title' => [
                $presence,
                'string',
                'max:255',
                // judul tidak boleh duplikat; saat update, abaikan media yang sedang diubah
                Rule::unique('media', 'title')->ignore($this->route('media')),
            ],
            'type'         => [$presence, Rule::in(Media::TYPES)],
            'genre'        => [$presence, 'string', 'max:100'],
            'release_year' => [$presence, 'integer', 'min:1900', 'max:2100'],
            'rating'       => ['sometimes', 'numeric', 'between:0,10'],
            'creator'      => ['nullable', 'string', 'max:255'],
            'episodes'     => ['nullable', 'integer', 'min:1', 'max:65535'],
            'chapters'     => ['nullable', 'integer', 'min:1', 'max:65535'],
            'synopsis'     => ['nullable', 'string'],
            'is_available' => ['sometimes', 'boolean'],

            // ---- File upload (kirim sebagai multipart/form-data) ----
            // file    : harus berupa file yang berhasil diunggah
            // image   : isinya benar-benar gambar (dicek dari isi file, bukan hanya ekstensi)
            // mimes   : whitelist tipe yang diizinkan (SVG sengaja tidak diizinkan: bisa memuat script)
            // max     : ukuran maksimal dalam kilobyte (2048 KB = 2 MB)
            // bail    : berhenti di aturan pertama yang gagal (satu pesan error yang jelas)
            'cover'        => ['bail', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'        => 'Judul media wajib diisi',
            'title.unique'          => 'Judul media sudah terdaftar',
            'title.max'             => 'Judul media maksimal 255 karakter',
            'type.required'         => 'Jenis media wajib diisi',
            'type.in'               => 'Jenis media harus salah satu dari: anime, drama, manga, light_novel',
            'genre.required'        => 'Genre wajib diisi',
            'release_year.required' => 'Tahun rilis wajib diisi',
            'release_year.integer'  => 'Tahun rilis harus berupa angka',
            'release_year.min'      => 'Tahun rilis tidak boleh kurang dari 1900',
            'rating.between'        => 'Rating harus di antara 0 dan 10',
            'rating.numeric'        => 'Rating harus berupa angka',
            'is_available.boolean'  => 'is_available harus bernilai true atau false',
            'cover.file'            => 'Cover harus berupa file',
            'cover.uploaded'        => 'Cover gagal diunggah (kemungkinan melebihi batas ukuran upload server)',
            'cover.image'           => 'Cover harus berupa gambar',
            'cover.mimes'           => 'Cover harus berformat jpg, jpeg, png, atau webp',
            'cover.max'             => 'Ukuran cover maksimal 2 MB',
            'remove_cover.boolean'  => 'remove_cover harus bernilai true atau false',
        ];
    }
}
