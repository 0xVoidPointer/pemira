<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\AuditHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DepartemenRequest;
use App\Models\Department;
use App\Models\Faculty;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DepartemenController extends Controller
{
    public function index(): View
    {
        $departemens = Department::with('faculty')
            ->orderBy('name')
            ->paginate(10);

        return view('admin.departemen.index', compact('departemens'));
    }

    public function create(): View
    {
        $fakultas = Faculty::where('is_active', true)->orderBy('name')->get();

        return view('admin.departemen.create', compact('fakultas'));
    }

    public function store(DepartemenRequest $request): RedirectResponse
    {
        $department = Department::create($request->validated());

        AuditHelper::log('CREATE', 'Department', $department->id, [
            'name' => $department->name,
            'faculty' => $department->faculty->name,
        ]);

        return redirect()->route('admin.departemen.index')
            ->with('success', 'Departemen berhasil ditambahkan.');
    }

    public function edit(Department $departemen): View
    {
        $fakultas = Faculty::where('is_active', true)->orderBy('name')->get();

        return view('admin.departemen.edit', compact('departemen', 'fakultas'));
    }

    public function update(DepartemenRequest $request, Department $departemen): RedirectResponse
    {
        $departemen->update($request->validated());

        AuditHelper::log('UPDATE', 'Department', $departemen->id, [
            'name' => $departemen->name,
        ]);

        return redirect()->route('admin.departemen.index')
            ->with('success', 'Departemen berhasil diperbarui.');
    }

    public function destroy(Department $departemen): RedirectResponse
    {
        AuditHelper::log('DELETE', 'Department', $departemen->id, [
            'name' => $departemen->name,
        ]);

        $departemen->delete();

        return redirect()->route('admin.departemen.index')
            ->with('success', 'Departemen berhasil dihapus.');
    }
}
