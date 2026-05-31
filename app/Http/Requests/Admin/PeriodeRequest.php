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
            'status' => ['required', 'in:DRAFT,AKTIF,DONE'],
            'theme_config' => ['nullable', 'string'],

            // Election Schedule fields
            'schedule.registration_start_at' => ['nullable', 'date'],
            'schedule.registration_end_at' => ['nullable', 'date', 'after_or_equal:schedule.registration_start_at'],
            'schedule.verification_start_at' => ['nullable', 'date'],
            'schedule.verification_end_at' => ['nullable', 'date', 'after_or_equal:schedule.verification_start_at'],
            'schedule.campaign_start_at' => ['nullable', 'date'],
            'schedule.campaign_end_at' => ['nullable', 'date', 'after_or_equal:schedule.campaign_start_at'],
            'schedule.voting_start_at' => ['nullable', 'date'],
            'schedule.voting_end_at' => ['nullable', 'date', 'after_or_equal:schedule.voting_start_at'],
        ];
    }

    /**
     * Custom validation: prevent multiple active periods.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->input('status') === 'AKTIF') {
                $query = ElectionPeriod::where('status', 'AKTIF');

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
            'schedule.registration_start_at' => 'Tgl Mulai Pendaftaran',
            'schedule.registration_end_at' => 'Tgl Selesai Pendaftaran',
            'schedule.verification_start_at' => 'Tgl Mulai Verifikasi',
            'schedule.verification_end_at' => 'Tgl Selesai Verifikasi',
            'schedule.campaign_start_at' => 'Tgl Mulai Kampanye',
            'schedule.campaign_end_at' => 'Tgl Selesai Kampanye',
            'schedule.voting_start_at' => 'Tgl Mulai Voting',
            'schedule.voting_end_at' => 'Tgl Selesai Voting',
        ];
    }
}
