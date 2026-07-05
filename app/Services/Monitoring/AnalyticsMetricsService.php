<?php

namespace App\Services\Monitoring;

use App\Enums\ElectionCategoryType;
use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\ElectionCategory;
use App\Models\ElectionPeriod;
use App\Models\Faculty;
use Illuminate\Support\Facades\Cache;

class AnalyticsMetricsService
{
    public function categoriesIndex(ElectionPeriod $period): array
    {
        return Cache::remember($this->key($period, 'categories_index'), $this->ttl(), function () use ($period) {
            return ElectionCategory::query()->where('period_id', $period->id)
                ->orderBy('type')
                ->get()
                ->map(function (ElectionCategory $c) {
                    $faculty = $c->scope_faculty_code ? Faculty::find($c->scope_faculty_code) : null;

                    return [
                        'id' => $c->id,
                        'title' => $c->title,
                        'type' => $c->type->value,
                        'scope_faculty' => $faculty
                            ? ['id' => $faculty->id, 'code' => $faculty->code, 'name' => $faculty->name]
                            : null,
                    ];
                })->all();
        });
    }

    public function candidateTallies(ElectionCategory $category): array
    {
        return Cache::remember($this->key($category->period, 'tallies:'.$category->id), $this->ttl(), function () use ($category) {
            $candidates = Candidate::with(['tally', 'members:id,candidate_id,name,role'])
                ->where('category_id', $category->id)
                ->orderBy('number')
                ->get();

            $total = $candidates->sum(fn (Candidate $c) => (int) ($c->tally?->vote_count ?? 0));

            $nonEmptyCount = $candidates->filter(fn (Candidate $c) => ! $c->is_empty_box)->count();
            if ($nonEmptyCount >= 2) {
                $candidates = $candidates->filter(fn (Candidate $c) => ! $c->is_empty_box)->values();
            }

            return [
                'category' => [
                    'id' => $category->id,
                    'title' => $category->title,
                    'type' => $category->type->value,
                ],
                'total_votes' => $total,
                'candidates' => $candidates->map(function (Candidate $c) use ($total) {
                    $votes = (int) ($c->tally?->vote_count ?? 0);
                    $label = $c->is_empty_box
                        ? 'Kotak Kosong'
                        : ($c->members->isNotEmpty()
                            ? $c->members->pluck('name')->implode(' & ')
                            : "Calon #{$c->number}");

                    return [
                        'id' => $c->id,
                        'number' => (int) $c->number,
                        'label' => $label,
                        'is_empty_box' => (bool) $c->is_empty_box,
                        'votes' => $votes,
                        'percent' => $total > 0 ? round($votes * 100 / $total, 2) : 0.0,
                    ];
                })->all(),
            ];
        });
    }

    public function categoryTrend(ElectionCategory $category): array
    {
        return Cache::remember($this->key($category->period, 'trend:'.$category->id), $this->ttl(), function () use ($category) {
            $rows = Ballot::query()->where('category_id', $category->id)
                ->where('voted_at', '>=', now()->subDays(7))
                ->selectRaw("DATE_FORMAT(voted_at, '%Y-%m-%d %H:00') as bucket, COUNT(*) as cnt")
                ->groupBy('bucket')
                ->orderBy('bucket')
                ->get();

            return $rows->map(fn ($r) => [
                'hour' => $r->bucket,
                'count' => (int) $r->cnt,
            ])->all();
        });
    }

    public function facultiesForGovernor(ElectionPeriod $period): array
    {
        return Cache::remember($this->key($period, 'governor_faculties'), $this->ttl(), function () use ($period) {
            return ElectionCategory::query()->where('period_id', $period->id)
                ->where('type', ElectionCategoryType::FacultyGovernor)
                ->whereNotNull('scope_faculty_code')
                ->get()
                ->map(function (ElectionCategory $c) {
                    $faculty = Faculty::find($c->scope_faculty_code);

                    return [
                        'category_id' => $c->id,
                        'faculty_code' => $c->scope_faculty_code,
                        'code' => $faculty?->code,
                        'name' => $faculty?->name,
                    ];
                })
                ->filter(fn ($r) => (bool) $r['faculty_code'])
                ->values()
                ->all();
        });
    }

    public function flushForPeriod(ElectionPeriod $period): void
    {
        $tags = ['categories_index', 'governor_faculties'];
        foreach ($tags as $t) {
            Cache::forget($this->key($period, $t));
        }

        $catIds = ElectionCategory::where('period_id', $period->id)->pluck('id');
        foreach ($catIds as $id) {
            Cache::forget($this->key($period, 'tallies:'.$id));
            Cache::forget($this->key($period, 'trend:'.$id));
        }
    }

    private function key(ElectionPeriod $period, string $metric): string
    {
        return "analytics:{$period->id}:{$metric}";
    }

    private function ttl(): int
    {
        return (int) config('monitoring.cache_ttl', 60);
    }
}
