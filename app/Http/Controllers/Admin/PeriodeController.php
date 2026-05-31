<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\AuditHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PeriodeRequest;
use App\Models\ElectionPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PeriodeController extends Controller
{
    public function index(): View
    {
        $periodes = ElectionPeriod::with('schedule')
            ->orderByDesc('year')
            ->paginate(10);

        return view('admin.periode.index', compact('periodes'));
    }

    public function create(): View
    {
        return view('admin.periode.create');
    }

    public function store(PeriodeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['theme_config'] = $data['theme_config'] ?? '{}';
        $data['created_by'] = auth('admin')->id();

        $period = DB::transaction(function () use ($data) {
            $period = ElectionPeriod::create([
                'name' => $data['name'],
                'year' => $data['year'],
                'status' => $data['status'],
                'theme_config' => $data['theme_config'],
                'created_by' => $data['created_by'],
            ]);

            // Create election schedule
            if (! empty($data['schedule'])) {
                $period->schedule()->create($data['schedule']);
            }

            return $period;
        });

        AuditHelper::log('CREATE', 'ElectionPeriod', $period->id, ['name' => $period->name]);

        return redirect()->route('admin.periode.index')
            ->with('success', 'Periode berhasil ditambahkan.');
    }

    public function edit(ElectionPeriod $periode): View
    {
        $periode->load('schedule');

        return view('admin.periode.edit', compact('periode'));
    }

    public function update(PeriodeRequest $request, ElectionPeriod $periode): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $periode) {
            $periode->update([
                'name' => $data['name'],
                'year' => $data['year'],
                'status' => $data['status'],
                'theme_config' => $data['theme_config'] ?? $periode->theme_config,
            ]);

            // Update or create election schedule
            if (! empty($data['schedule'])) {
                $periode->schedule()->updateOrCreate(
                    ['periode_id' => $periode->id],
                    $data['schedule']
                );
            }
        });

        AuditHelper::log('UPDATE', 'ElectionPeriod', $periode->id, ['name' => $periode->name]);

        return redirect()->route('admin.periode.index')
            ->with('success', 'Periode berhasil diperbarui.');
    }

    public function destroy(ElectionPeriod $periode): RedirectResponse
    {
        AuditHelper::log('DELETE', 'ElectionPeriod', $periode->id, ['name' => $periode->name]);

        $periode->delete();

        return redirect()->route('admin.periode.index')
            ->with('success', 'Periode berhasil dihapus.');
    }
}
