<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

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
        return [
            'category_id' => ['required', 'exists:election_categories,id'],
            'number' => ['required', 'integer', 'min:1'],
            'vision' => ['required', 'string'],
            'mission' => ['required', 'string'],
            'photo' => ['nullable', 'image', 'max:2048'],

            // Dynamic candidate members
            'members' => ['required', 'array', 'min:1'],
            'members.*.name' => ['required', 'string', 'max:255'],
            'members.*.nim' => ['required', 'string', 'max:20'],
            'members.*.role' => ['required', 'in:KETUA,WAKIL'],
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
            'members' => 'Anggota Paslon',
            'members.*.name' => 'Nama Anggota',
            'members.*.nim' => 'NIM Anggota',
            'members.*.role' => 'Jabatan Anggota',
        ];
    }
}
