<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CalonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $calon = $this->route('calon');

        return [
            'category_id' => ['required', 'exists:election_categories,id'],
            'number' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('candidates', 'number')
                    ->where('category_id', $this->input('category_id'))
                    ->ignore($calon),
            ],
            'vision' => ['required', 'string'],
            'mission' => ['required', 'string'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'photo_portrait' => ['nullable', 'image', 'max:2048'],
            'photo_landscape' => ['nullable', 'image', 'max:2048'],

            // Dynamic candidate members
            'members' => ['required', 'array', 'min:1'],
            'members.*.name' => ['required', 'string', 'max:255'],
            'members.*.nim' => ['required', 'string', 'max:20'],
            'members.*.role' => ['required', 'in:KETUA,WAKIL,INDIVIDUAL'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'Kategori Pemilihan',
            'number' => 'Nomor Urut',
            'vision' => 'Visi',
            'mission' => 'Misi',
            'photo' => 'Foto Paslon',
            'photo_portrait' => 'Foto Paslon Portrait (9:16)',
            'photo_landscape' => 'Foto Paslon Landscape (16:9)',
            'members' => 'Anggota Paslon',
            'members.*.name' => 'Nama Anggota',
            'members.*.nim' => 'NIM Anggota',
            'members.*.role' => 'Jabatan Anggota',
        ];
    }
}
