<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionCategoryType;
use App\Enums\ElectionPeriodStatus;
use App\Http\Controllers\Controller;
use App\Models\ElectionCategory;
use App\Models\ElectionPeriod;
use App\Services\Monitoring\AnalyticsMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(private readonly AnalyticsMetricsService $service) {}

    public function index(Request $request): View
    {
        $period = ElectionPeriod::with('schedule')
            ->where('status', ElectionPeriodStatus::Voting)
            ->first();

        $categories = $period ? $this->service->categoriesIndex($period) : [];
        $governorFaculties = $period ? $this->service->facultiesForGovernor($period) : [];

        $type = $this->resolveType($request->query('type'));
        $facultyCategoryId = (string) $request->query('faculty_category', '');

        $activeCategory = $period ? $this->resolveActiveCategory($period, $type, $facultyCategoryId) : null;
        $tallies = $activeCategory ? $this->service->candidateTallies($activeCategory) : null;
        $trend = $activeCategory ? $this->service->categoryTrend($activeCategory) : [];

        return view('admin.analytics.index', [
            'period' => $period,
            'categories' => $categories,
            'governorFaculties' => $governorFaculties,
            'activeType' => $type?->value,
            'activeCategory' => $activeCategory,
            'tallies' => $tallies,
            'trend' => $trend,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $period = ElectionPeriod::with('schedule')
            ->where('status', ElectionPeriodStatus::Voting)
            ->first();

        if (! $period) {
            return response()->json(['ok' => false, 'message' => 'no active period'], 404);
        }

        if ($request->boolean('fresh')) {
            $this->service->flushForPeriod($period);
        }

        $type = $this->resolveType($request->query('type'));
        $facultyCategoryId = (string) $request->query('faculty_category', '');
        $active = $this->resolveActiveCategory($period, $type, $facultyCategoryId);

        return response()->json([
            'ok' => true,
            'period' => ['id' => $period->id, 'name' => $period->name],
            'tallies' => $active ? $this->service->candidateTallies($active) : null,
            'trend' => $active ? $this->service->categoryTrend($active) : [],
        ]);
    }

    private function resolveType(?string $raw): ?ElectionCategoryType
    {
        if (! $raw) {
            return ElectionCategoryType::President;
        }

        return ElectionCategoryType::tryFrom(strtoupper($raw)) ?? ElectionCategoryType::President;
    }

    private function resolveActiveCategory(ElectionPeriod $period, ?ElectionCategoryType $type, string $facultyCategoryId): ?ElectionCategory
    {
        if (! $type) {
            return null;
        }

        if ($type === ElectionCategoryType::FacultyGovernor) {
            if ($facultyCategoryId === '') {
                return ElectionCategory::where('period_id', $period->id)
                    ->where('type', $type)
                    ->whereNotNull('scope_faculty_code')
                    ->orderBy('id')
                    ->first();
            }

            return ElectionCategory::where('period_id', $period->id)
                ->where('type', $type)
                ->where('id', $facultyCategoryId)
                ->first();
        }

        return ElectionCategory::where('period_id', $period->id)
            ->where('type', $type)
            ->first();
    }
}
