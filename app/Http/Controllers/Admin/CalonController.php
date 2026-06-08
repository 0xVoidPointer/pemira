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
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CalonController extends Controller
{
    private static function validateAspectRatio(UploadedFile $file, int $expectedWidth, int $expectedHeight, string $field): void
    {
        [$width, $height] = getimagesize($file->getRealPath());

        // Allow 5% tolerance
        $ratio = $width / $height;
        $expected = $expectedWidth / $expectedHeight;
        $tolerance = 0.05;

        if (abs($ratio - $expected) > $tolerance) {
            throw ValidationException::withMessages([
                $field => ["Rasio gambar harus {$expectedWidth}:{$expectedHeight}."],
            ]);
        }
    }

    private function ensureBelongsToDraftPeriod(Candidate $calon): void
    {
        $draftPeriod = ElectionPeriod::where('status', ElectionPeriodStatus::Draft)->first();

        if (! $draftPeriod || $calon->category->period_id !== $draftPeriod->id) {
            throw new NotFoundHttpException;
        }
    }

    private function ensureNoVotesCast(Candidate $calon): void
    {
        if ($calon->tally && $calon->tally->vote_count > 0) {
            throw new HttpResponseException(
                redirect()->route('admin.calon.index')
                    ->with('error', 'Tidak dapat mengubah calon yang sudah memiliki suara.')
            );
        }
    }

    public function index(Request $request): View
    {
        $allPeriods = ElectionPeriod::orderBy('year', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        $selectedPeriod = null;
        if ($request->filled('period')) {
            $selectedPeriod = ElectionPeriod::find($request->query('period'));
        }

        if (! $selectedPeriod) {
            $selectedPeriod = $allPeriods->first();
        }

        $isEditable = $selectedPeriod && $selectedPeriod->status === ElectionPeriodStatus::Draft;

        $categories = collect();
        $calons = collect();
        $activeCategory = null;

        if ($selectedPeriod) {
            $categories = $selectedPeriod->categories()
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
                    ->appends([
                        'period' => $selectedPeriod->id,
                        'category' => $activeCategory->id,
                    ]);
            }
        }

        return view('admin.calon.index', compact('calons', 'allPeriods', 'selectedPeriod', 'isEditable', 'categories', 'activeCategory'));
    }

    public function create(): View
    {
        $draftPeriod = ElectionPeriod::where('status', ElectionPeriodStatus::Draft)->first();

        if (! $draftPeriod) {
            abort(403, 'Tidak ada periode dengan status Draft.');
        }

        $categories = $draftPeriod->categories()->with('scopeFaculty')->get();

        return view('admin.calon.create', compact('categories', 'draftPeriod'));
    }

    public function store(CalonRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $draftPeriod = ElectionPeriod::where('status', ElectionPeriodStatus::Draft)->first();

        if (! $draftPeriod) {
            abort(403, 'Tidak ada periode dengan status Draft.');
        }

        $category = ElectionCategory::findOrFail($data['category_id']);

        if ($category->period_id !== $draftPeriod->id) {
            abort(403, 'Kategori tidak termasuk dalam periode Draft.');
        }

        $candidate = DB::transaction(function () use ($data, $request) {
            // Handle photo uploads
            $photoUrl = null;
            if ($request->hasFile('photo')) {
                $photoUrl = $request->file('photo')->store('candidates', 'public');
            }

            $photoPortraitUrl = null;
            if ($request->hasFile('photo_portrait')) {
                self::validateAspectRatio($request->file('photo_portrait'), 9, 16, 'photo_portrait');
                $photoPortraitUrl = $request->file('photo_portrait')->store('candidates', 'public');
            }

            $photoLandscapeUrl = null;
            if ($request->hasFile('photo_landscape')) {
                self::validateAspectRatio($request->file('photo_landscape'), 16, 9, 'photo_landscape');
                $photoLandscapeUrl = $request->file('photo_landscape')->store('candidates', 'public');
            }

            $candidate = Candidate::create([
                'category_id' => $data['category_id'],
                'number' => $data['number'],
                'vision' => $data['vision'],
                'mission' => $data['mission'],
                'photo_url' => $photoUrl,
                'photo_url_portrait' => $photoPortraitUrl,
                'photo_url_landscape' => $photoLandscapeUrl,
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
        $calon->load(['category.scopeFaculty', 'members', 'tally']);
        $this->ensureBelongsToDraftPeriod($calon);
        $this->ensureNoVotesCast($calon);

        $draftPeriod = ElectionPeriod::where('status', ElectionPeriodStatus::Draft)->first();
        $categories = $draftPeriod
            ? $draftPeriod->categories()->with('scopeFaculty')->get()
            : collect();

        return view('admin.calon.edit', compact('calon', 'categories', 'draftPeriod'));
    }

    public function update(CalonRequest $request, Candidate $calon): RedirectResponse
    {
        $calon->load(['category', 'tally']);
        $this->ensureBelongsToDraftPeriod($calon);
        $this->ensureNoVotesCast($calon);

        $data = $request->validated();

        $draftPeriod = ElectionPeriod::where('status', ElectionPeriodStatus::Draft)->first();
        $category = ElectionCategory::findOrFail($data['category_id']);

        if (! $draftPeriod || $category->period_id !== $draftPeriod->id) {
            abort(403, 'Kategori tidak termasuk dalam periode Draft.');
        }

        DB::transaction(function () use ($data, $request, $calon) {
            // Handle photo uploads
            $photoUrl = $calon->photo_url;
            if ($request->hasFile('photo')) {
                $photoUrl = $request->file('photo')->store('candidates', 'public');
            }

            $photoPortraitUrl = $calon->photo_url_portrait;
            if ($request->hasFile('photo_portrait')) {
                self::validateAspectRatio($request->file('photo_portrait'), 9, 16, 'photo_portrait');
                $photoPortraitUrl = $request->file('photo_portrait')->store('candidates', 'public');
            }

            $photoLandscapeUrl = $calon->photo_url_landscape;
            if ($request->hasFile('photo_landscape')) {
                self::validateAspectRatio($request->file('photo_landscape'), 16, 9, 'photo_landscape');
                $photoLandscapeUrl = $request->file('photo_landscape')->store('candidates', 'public');
            }

            $calon->update([
                'category_id' => $data['category_id'],
                'number' => $data['number'],
                'vision' => $data['vision'],
                'mission' => $data['mission'],
                'photo_url' => $photoUrl,
                'photo_url_portrait' => $photoPortraitUrl,
                'photo_url_landscape' => $photoLandscapeUrl,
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
        $calon->load(['category', 'tally']);
        $this->ensureBelongsToDraftPeriod($calon);
        $this->ensureNoVotesCast($calon);

        AuditHelper::log('DELETE', 'Candidate', $calon->id, ['number' => $calon->number]);

        $calon->delete();

        return redirect()->route('admin.calon.index')
            ->with('success', 'Calon/Paslon berhasil dihapus.');
    }
}
