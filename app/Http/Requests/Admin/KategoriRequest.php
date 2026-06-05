<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class KategoriRequest extends FormRequest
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
            'scope_faculty_id' => ['nullable', 'exists:faculties,id'],
            'type' => ['required', 'in:PRESIDENT,DPM,FACULTY_GOVERNOR'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'max_winners' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'scope_faculty_id' => 'Fakultas',
            'type' => 'Tipe Pemilihan',
            'title' => 'Judul',
            'description' => 'Deskripsi',
            'max_winners' => 'Maks. Pemenang',
        ];
    }
}
