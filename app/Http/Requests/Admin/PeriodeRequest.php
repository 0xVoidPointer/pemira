<?php

namespace App\Http\Requests\Admin;

use App\Models\ElectionPeriod;
use Illuminate\Foundation\Http\FormRequest;

class PeriodeRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'year' => ['required', 'integer', 'min:2020', 'max:2099'],
            'status' => ['required', 'in:DRAFT,VOTING,DONE'],
            'theme_config' => ['nullable', 'string'],

            // Election Schedule fields
            'schedule.vote_start_at' => ['nullable', 'date'],
            'schedule.vote_end_at' => ['nullable', 'date', 'after_or_equal:schedule.vote_start_at'],
        ];
    }

    /**
     * Custom validation: prevent multiple active periods.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->input('status') === 'VOTING') {
                $query = ElectionPeriod::where('status', 'VOTING');

                // Exclude current record when updating
                if ($this->route('periode')) {
                    $query->where('id', '!=', $this->route('periode')->id);
                }

                if ($query->exists()) {
                    $validator->errors()->add(
                        'status',
                        'Tidak boleh ada dua periode aktif secara bersamaan.'
                    );
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama Periode',
            'year' => 'Tahun',
            'status' => 'Status',
            'schedule.vote_start_at' => 'Tgl Mulai Voting',
            'schedule.vote_end_at' => 'Tgl Selesai Voting',
        ];
    }
}
