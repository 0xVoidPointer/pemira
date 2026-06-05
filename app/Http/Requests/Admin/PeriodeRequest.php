<?php

namespace App\Http\Requests\Admin;

use App\Enums\ElectionPeriodStatus;
use App\Models\ElectionPeriod;
use App\Models\Faculty;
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
        $statusValues = implode(',', array_column(ElectionPeriodStatus::cases(), 'value'));

        return [
            'name' => ['required', 'string', 'max:255'],
            'year' => ['required', 'integer', 'min:2020', 'max:2099'],
            'status' => ['required', "in:{$statusValues}"],
            'theme_config' => ['nullable', 'string'],

            'schedules' => ['nullable', 'array'],
            'schedules.*.vote_start_at' => ['nullable', 'date'],
            'schedules.*.vote_end_at' => ['nullable', 'date', 'after:schedules.*.vote_start_at'],
        ];
    }

    /**
     * Custom validation:
     * - Prevent multiple active periods.
     * - Require all active faculties to have a schedule when setting VOTING status.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->input('status') === ElectionPeriodStatus::Voting->value) {
                // Guard: no two active periods
                $query = ElectionPeriod::where('status', ElectionPeriodStatus::Voting);

                if ($this->route('periode')) {
                    $query->where('id', '!=', $this->route('periode')->id);
                }

                if ($query->exists()) {
                    $validator->errors()->add(
                        'status',
                        'Tidak boleh ada dua periode aktif secara bersamaan.'
                    );
                }

                // Guard: all active faculties must have a complete schedule
                $activeFacultyIds = Faculty::where('is_active', true)->pluck('id');
                $submittedSchedules = collect($this->input('schedules', []));

                $missingFaculties = $activeFacultyIds->filter(function ($facultyId) use ($submittedSchedules) {
                    $schedule = $submittedSchedules->get($facultyId);

                    return empty($schedule['vote_start_at']) || empty($schedule['vote_end_at']);
                });

                if ($missingFaculties->isNotEmpty()) {
                    $validator->errors()->add(
                        'schedules',
                        'Semua fakultas aktif harus memiliki jadwal voting sebelum periode diaktifkan.'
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
            'schedules.*.vote_start_at' => 'Tgl Mulai Voting',
            'schedules.*.vote_end_at' => 'Tgl Selesai Voting',
        ];
    }
}
