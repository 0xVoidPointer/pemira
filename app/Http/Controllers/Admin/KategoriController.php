<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionPeriodStatus;
use App\Helpers\AuditHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KategoriRequest;
use App\Models\ElectionCategory;
use App\Models\ElectionPeriod;
use App\Models\Faculty;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(ElectionPeriod $periode): View
    {
        $isEditable = $periode->status === ElectionPeriodStatus::Draft;

        $kategoris = $periode->categories()
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('admin.kategori.index', compact('periode', 'kategoris', 'isEditable'));
    }

    public function create(ElectionPeriod $periode): View
    {
        if ($periode->status !== ElectionPeriodStatus::Draft) {
            abort(403, 'Periode tidak dalam status Draft.');
        }

        $fakultas = Faculty::all()->sortBy('name');

        return view('admin.kategori.create', compact('periode', 'fakultas'));
    }

    public function store(KategoriRequest $request, ElectionPeriod $periode): RedirectResponse
    {
        if ($periode->status !== ElectionPeriodStatus::Draft) {
            abort(403, 'Periode tidak dalam status Draft.');
        }

        $category = $periode->categories()->create($request->validated());

        $category->candidates()->create([
            'is_empty_box' => true,
            'number' => 0,
            'vision' => '-',
            'mission' => '-',
        ]);

        AuditHelper::log('CREATE', 'ElectionCategory', $category->id, ['title' => $category->title]);

        return redirect()->route('admin.periode.kategori.index', $periode)
            ->with('success', 'Kategori Pemilihan berhasil ditambahkan.');
    }

    public function edit(ElectionPeriod $periode, ElectionCategory $kategori): View
    {
        if ($periode->status !== ElectionPeriodStatus::Draft) {
            abort(403, 'Periode tidak dalam status Draft.');
        }

        $fakultas = Faculty::all()->sortBy('name');

        return view('admin.kategori.edit', compact('periode', 'kategori', 'fakultas'));
    }

    public function update(KategoriRequest $request, ElectionPeriod $periode, ElectionCategory $kategori): RedirectResponse
    {
        if ($periode->status !== ElectionPeriodStatus::Draft) {
            abort(403, 'Periode tidak dalam status Draft.');
        }

        $kategori->update($request->validated());

        AuditHelper::log('UPDATE', 'ElectionCategory', $kategori->id, ['title' => $kategori->title]);

        return redirect()->route('admin.periode.kategori.index', $periode)
            ->with('success', 'Kategori Pemilihan berhasil diperbarui.');
    }

    public function destroy(ElectionPeriod $periode, ElectionCategory $kategori): RedirectResponse
    {
        if ($periode->status !== ElectionPeriodStatus::Draft) {
            abort(403, 'Periode tidak dalam status Draft.');
        }

        AuditHelper::log('DELETE', 'ElectionCategory', $kategori->id, ['title' => $kategori->title]);

        $kategori->delete();

        return redirect()->route('admin.periode.kategori.index', $periode)
            ->with('success', 'Kategori Pemilihan berhasil dihapus.');
    }
}
