<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionCategoryType;
use App\Enums\ElectionPeriodStatus;
use App\Helpers\AuditHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CalonRequest;
use App\Models\Candidate;
use App\Models\CandidateMember;
use App\Models\ElectionCategory;
use App\Models\ElectionPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CalonController extends Controller
{
    public function index(Request $request): View
    {
        $activePeriod = ElectionPeriod::where('status', ElectionPeriodStatus::Voting)->first();

        $categories = collect();
        $calons = collect();
        $activeCategory = null;

        if ($activePeriod) {
            $categories = $activePeriod->categories()
                ->with('scopeFaculty')
                ->get()
                ->sortBy(function (ElectionCategory $category) {
                    $typeOrder = match ($category->type) {
                        ElectionCategoryType::President => 0,
                        ElectionCategoryType::Dpm => 1,
                        ElectionCategoryType::FacultyGovernor => 2,
                    };

                    $facultyName = $category->scopeFaculty?->name ?? '';

                    return $typeOrder.'_'.$facultyName;
                })
                ->values();

            $activeCategory = $request->has('category')
                ? $categories->firstWhere('id', $request->query('category'))
                : $categories->first();

            if ($activeCategory) {
                $calons = Candidate::with(['category.scopeFaculty', 'members'])
                    ->where('category_id', $activeCategory->id)
                    ->where('is_empty_box', false)
                    ->orderBy('number')
                    ->paginate(10)
                    ->appends(['category' => $activeCategory->id]);
            }
        }

        return view('admin.calon.index', compact('calons', 'activePeriod', 'categories', 'activeCategory'));
    }

    public function create(): View
    {
        $activePeriod = ElectionPeriod::where('status', ElectionPeriodStatus::Voting)->first();
        $categories = $activePeriod
            ? $activePeriod->categories()->with('scopeFaculty')->get()
            : collect();

        return view('admin.calon.create', compact('categories', 'activePeriod'));
    }

    public function store(CalonRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $candidate = DB::transaction(function () use ($data, $request) {
            // Handle photo upload
            $photoUrl = null;
            if ($request->hasFile('photo')) {
                $photoUrl = $request->file('photo')->store('candidates', 'public');
            }

            $candidate = Candidate::create([
                'category_id' => $data['category_id'],
                'number' => $data['number'],
                'vision' => $data['vision'],
                'mission' => $data['mission'],
                'photo_url' => $photoUrl,
            ]);

            // Create candidate members
            foreach ($data['members'] as $member) {
                CandidateMember::create([
                    'candidate_id' => $candidate->id,
                    'name' => $member['name'],
                    'nim' => $member['nim'],
                    'role' => $member['role'],
                ]);
            }

            return $candidate;
        });

        AuditHelper::log('CREATE', 'Candidate', $candidate->id, [
            'number' => $candidate->number,
            'members_count' => count($data['members']),
        ]);

        return redirect()->route('admin.calon.index')
            ->with('success', 'Calon/Paslon berhasil ditambahkan.');
    }

    public function edit(Candidate $calon): View
    {
        $calon->load(['category.scopeFaculty', 'members']);
        $activePeriod = ElectionPeriod::where('status', ElectionPeriodStatus::Voting)->first();
        $categories = $activePeriod
            ? $activePeriod->categories()->with('scopeFaculty')->get()
            : collect();

        return view('admin.calon.edit', compact('calon', 'categories', 'activePeriod'));
    }

    public function update(CalonRequest $request, Candidate $calon): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request, $calon) {
            // Handle photo upload
            $photoUrl = $calon->photo_url;
            if ($request->hasFile('photo')) {
                $photoUrl = $request->file('photo')->store('candidates', 'public');
            }

            $calon->update([
                'category_id' => $data['category_id'],
                'number' => $data['number'],
                'vision' => $data['vision'],
                'mission' => $data['mission'],
                'photo_url' => $photoUrl,
            ]);

            // Sync members: delete old, create new
            $calon->members()->delete();
            foreach ($data['members'] as $member) {
                CandidateMember::create([
                    'candidate_id' => $calon->id,
                    'name' => $member['name'],
                    'nim' => $member['nim'],
                    'role' => $member['role'],
                ]);
            }
        });

        AuditHelper::log('UPDATE', 'Candidate', $calon->id, ['number' => $calon->number]);

        return redirect()->route('admin.calon.index')
            ->with('success', 'Calon/Paslon berhasil diperbarui.');
    }

    public function destroy(Candidate $calon): RedirectResponse
    {
        AuditHelper::log('DELETE', 'Candidate', $calon->id, ['number' => $calon->number]);

        $calon->delete();

        return redirect()->route('admin.calon.index')
            ->with('success', 'Calon/Paslon berhasil dihapus.');
    }
}
