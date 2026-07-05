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
use App\Models\Faculty;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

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
            $selectedPeriod = ElectionPeriod::query()->find($request->query('period'));
        }

        if (! $selectedPeriod) {
            $selectedPeriod = $allPeriods->first();
        }

        $isEditable = $selectedPeriod && $selectedPeriod->status === ElectionPeriodStatus::Draft;

        $categories = collect();
        $calons = collect();
        $activeCategory = null;
        $isEmptyBoxActive = false;

        if ($selectedPeriod) {
            $categories = $selectedPeriod->categories()
                ->scopes(['faculty'])
                ->get()
                ->sortBy(function (ElectionCategory $category) {
                    $typeOrder = match ($category->type) {
                        ElectionCategoryType::President => 0,
                        ElectionCategoryType::Dpm => 1,
                        ElectionCategoryType::FacultyGovernor => 2,
                    };

                    $facultyName = Faculty::find($category->scope_faculty_code)?->name ?? '';

                    return $typeOrder.'_'.$facultyName;
                })
                ->values();

            $activeCategory = $request->has('category')
                ? $categories->firstWhere('id', $request->query('category'))
                : $categories->first();

            if ($activeCategory) {
                $calons = Candidate::with(['category', 'members'])
                    ->where('category_id', $activeCategory->id)
                    ->where('is_empty_box', false)
                    ->orderBy('number')
                    ->paginate(10)
                    ->appends([
                        'period' => $selectedPeriod->id,
                        'category' => $activeCategory->id,
                    ]);

                $realCandidateCount = Candidate::query()->where('category_id', $activeCategory->id)
                    ->where('is_empty_box', false)
                    ->count();
                $isEmptyBoxActive = $realCandidateCount === 1;
            }
        }

        return view('admin.calon.index', compact('calons', 'allPeriods', 'selectedPeriod', 'isEditable', 'categories', 'activeCategory', 'isEmptyBoxActive'));
    }

    public function create(Request $request): View
    {
        $period = null;

        if ($request->filled('period')) {
            $period = ElectionPeriod::query()->find($request->query('period'));
        }

        if (! $period) {
            $period = ElectionPeriod::query()->where('status', ElectionPeriodStatus::Draft)->first();
        }

        if (! $period) {
            abort(403, 'Tidak ada periode yang tersedia.');
        }

        if ($period->status !== ElectionPeriodStatus::Draft) {
            abort(403, 'Periode ini tidak dalam status Draft.');
        }

        $categories = $period->categories()->scopes(['faculty'])->get();

        return view('admin.calon.create', compact('categories', 'period'));
    }

    public function store(CalonRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $period = null;

        if ($request->filled('period')) {
            $period = ElectionPeriod::query()->find($request->query('period'));
        }

        if (! $period) {
            $period = ElectionPeriod::query()->where('status', ElectionPeriodStatus::Draft)->first();
        }

        if (! $period || $period->status !== ElectionPeriodStatus::Draft) {
            abort(403, 'Tidak ada periode Draft yang tersedia.');
        }

        $category = ElectionCategory::query()->findOrFail($data['category_id']);

        if ($category->period_id !== $period->id) {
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

            $candidate = Candidate::query()->create([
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
                CandidateMember::query()->create([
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

    public function edit(Request $request, Candidate $calon): View
    {
        $calon->load(['category', 'members', 'tally']);
        $this->ensureNoVotesCast($calon);

        $period = null;

        if ($request->filled('period')) {
            $period = ElectionPeriod::query()->find($request->query('period'));
        }

        if (! $period) {
            $period = $calon->category->period;
        }

        if (! $period || $period->status !== ElectionPeriodStatus::Draft) {
            abort(403, 'Periode tidak dalam status Draft.');
        }

        $categories = $period->categories()->scopes(['faculty'])->get();

        return view('admin.calon.edit', compact('calon', 'categories', 'period'));
    }

    public function update(CalonRequest $request, Candidate $calon): RedirectResponse
    {
        $calon->load(['category', 'tally']);
        $this->ensureNoVotesCast($calon);

        $data = $request->validated();

        $period = null;

        if ($request->filled('period')) {
            $period = ElectionPeriod::find($request->query('period'));
        }

        if (! $period) {
            $period = $calon->category->period;
        }

        if (! $period || $period->status !== ElectionPeriodStatus::Draft) {
            abort(403, 'Periode tidak dalam status Draft.');
        }

        $category = ElectionCategory::findOrFail($data['category_id']);

        if ($category->period_id !== $period->id) {
            abort(403, 'Kategori tidak termasuk dalam periode Draft.');
        }

        DB::transaction(function () use ($data, $request, $calon) {
            // Handle photo uploads
            $photoUrl = $calon->getOriginal('photo_url');
            if ($request->hasFile('photo')) {
                $photoUrl = $request->file('photo')->store('candidates', 'public');
            }

            $photoPortraitUrl = $calon->getOriginal('photo_url_portrait');
            if ($request->hasFile('photo_portrait')) {
                self::validateAspectRatio($request->file('photo_portrait'), 9, 16, 'photo_portrait');
                $photoPortraitUrl = $request->file('photo_portrait')->store('candidates', 'public');
            }

            $photoLandscapeUrl = $calon->getOriginal('photo_url_landscape');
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

        $period = $calon->category->period;
        if (! $period || $period->status !== ElectionPeriodStatus::Draft) {
            abort(403, 'Periode tidak dalam status Draft.');
        }

        $this->ensureNoVotesCast($calon);

        AuditHelper::log('DELETE', 'Candidate', $calon->id, ['number' => $calon->number]);

        $calon->delete();

        return redirect()->route('admin.calon.index')
            ->with('success', 'Calon/Paslon berhasil dihapus.');
    }
}
