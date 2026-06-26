<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionPeriodStatus;
use App\Helpers\AuditHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PeriodeRequest;
use App\Models\ElectionPeriod;
use App\Models\Faculty;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PeriodeController extends Controller
{
    public function index(): View
    {
        $periodes = ElectionPeriod::with('schedules.faculty')
            ->orderByDesc('year')
            ->paginate(10);

        return view('admin.periode.index', compact('periodes'));
    }

    public function create(): View
    {
        $faculties = Faculty::where('is_active', true)->orderBy('name')->get();

        return view('admin.periode.create', compact('faculties'));
    }

    public function store(PeriodeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['theme_config'] = $data['theme_config'] ?? '{}';
        $data['created_by'] = auth('admin')->id();

        try {
            $period = DB::transaction(function () use ($data) {
                if ($data['status'] === ElectionPeriodStatus::Voting->value) {
                    $conflict = ElectionPeriod::where('status', ElectionPeriodStatus::Voting)
                        ->lockForUpdate()
                        ->exists();

                    if ($conflict) {
                        throw new \RuntimeException('__active_period_conflict__');
                    }
                }

                $period = ElectionPeriod::create([
                    'name' => $data['name'],
                    'year' => $data['year'],
                    'status' => $data['status'],
                    'theme_config' => $data['theme_config'],
                    'created_by' => $data['created_by'],
                ]);

                $this->syncSchedules($period, $data['schedules'] ?? []);

                return $period;
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === '__active_period_conflict__') {
                return redirect()->back()->withInput()->withErrors([
                    'status' => 'Tidak boleh ada dua periode aktif secara bersamaan.',
                ]);
            }
            throw $e;
        }

        AuditHelper::log('CREATE', 'ElectionPeriod', $period->id, ['name' => $period->name]);

        return redirect()->route('admin.periode.index')
            ->with('success', 'Periode berhasil ditambahkan.');
    }

    public function edit(ElectionPeriod $periode): View
    {
        $periode->load('schedules.faculty');
        $faculties = Faculty::where('is_active', true)->orderBy('name')->get();

        return view('admin.periode.edit', compact('periode', 'faculties'));
    }

    public function update(PeriodeRequest $request, ElectionPeriod $periode): RedirectResponse
    {
        $data = $request->validated();

        try {
            DB::transaction(function () use ($data, $periode) {
                if ($data['status'] === ElectionPeriodStatus::Voting->value) {
                    $conflict = ElectionPeriod::where('status', ElectionPeriodStatus::Voting)
                        ->where('id', '!=', $periode->id)
                        ->lockForUpdate()
                        ->exists();

                    if ($conflict) {
                        throw new \RuntimeException('__active_period_conflict__');
                    }
                }

                $periode->update([
                    'name' => $data['name'],
                    'year' => $data['year'],
                    'status' => $data['status'],
                    'theme_config' => $data['theme_config'] ?? $periode->theme_config,
                ]);

                $this->syncSchedules($periode, $data['schedules'] ?? []);
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === '__active_period_conflict__') {
                return redirect()->back()->withInput()->withErrors([
                    'status' => 'Tidak boleh ada dua periode aktif secara bersamaan.',
                ]);
            }
            throw $e;
        }

        AuditHelper::log('UPDATE', 'ElectionPeriod', $periode->id, ['name' => $periode->name]);

        return redirect()->route('admin.periode.index')
            ->with('success', 'Periode berhasil diperbarui.');
    }

    public function destroy(ElectionPeriod $periode): RedirectResponse
    {
        if ($periode->categories()->whereHas('ballots')->exists()) {
            return redirect()->back()->with('error', 'Tidak dapat menghapus periode karena sudah ada suara yang masuk.');
        }

        AuditHelper::log('DELETE', 'ElectionPeriod', $periode->id, ['name' => $periode->name]);

        $periode->delete();

        return redirect()->route('admin.periode.index')
            ->with('success', 'Periode berhasil dihapus.');
    }

    /**
     * Replace all schedule rows for a period with the submitted data.
     * Rows where either datetime field is empty are skipped.
     *
     * @param  array<string, array{vote_start_at: string, vote_end_at: string}>  $schedulesInput
     */
    private function syncSchedules(ElectionPeriod $period, array $schedulesInput): void
    {
        $period->schedules()->delete();

        foreach ($schedulesInput as $facultyId => $times) {
            if (empty($times['vote_start_at']) || empty($times['vote_end_at'])) {
                continue;
            }

            $period->schedules()->create([
                'scope_faculty_id' => $facultyId,
                'vote_start_at' => $times['vote_start_at'],
                'vote_end_at' => $times['vote_end_at'],
            ]);
        }
    }
}
