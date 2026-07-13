<?php

namespace App\Services\Monitoring;

use App\Models\AuditLog;
use App\Models\Ballot;
use App\Models\ElectionCategory;
use App\Models\ElectionPeriod;
use App\Models\Faculty;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

class MonitoringMetricsService
{
    public function snapshot(ElectionPeriod $period): array
    {
        $categoryIds = $this->categoryIds($period);

        return [
            'turnout' => $this->turnout($period, $categoryIds),
            'velocity' => $this->velocity($period, $categoryIds),
            'hourly_trend' => $this->hourlyTrend($period, $categoryIds),
            'turnout_by_category' => $this->turnoutByCategory($period),
            'turnout_by_faculty' => $this->turnoutByFaculty($period, $categoryIds),
            'cohorts' => $this->cohorts($period, $categoryIds),
            'top_ips' => $this->topIps($period, $categoryIds),
            'velocity_outliers' => $this->velocityOutliers($period, $categoryIds),
            'critical_events' => $this->criticalEventCounters(),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    public function flushForPeriod(ElectionPeriod $period): void
    {
        foreach (
            [
                'turnout', 'velocity', 'hourly_trend',
                'turnout_by_category', 'turnout_by_faculty', 'cohorts',
                'top_ips', 'velocity_outliers',
            ] as $metric
        ) {
            Cache::forget($this->key($period, $metric));
        }

        Cache::forget('monitoring:critical_events:24h');
    }

    private function turnout(ElectionPeriod $period, $categoryIds): array
    {
        return Cache::remember($this->key($period, 'turnout'), $this->ttl(), function () use ($categoryIds) {
            $voted = (int) Ballot::query()->whereIn('category_id', $categoryIds)
                ->distinct('voter_nim')
                ->count('voter_nim');

            $totalBallots = (int) Ballot::whereIn('category_id', $categoryIds)->count();

            $multiplier = (int) config('monitoring.consistency_multiplier', 3);
            $expected = $voted * $multiplier;

            return [
                'total_voters' => $voted,
                'total_ballots' => $totalBallots,
                'consistency_check' => [
                    'expected_ballots' => $expected,
                    'actual_ballots' => $totalBallots,
                    'is_consistent' => $totalBallots === $expected,
                    'deviation' => $totalBallots - $expected,
                ],
            ];
        });
    }

    private function velocity(ElectionPeriod $period, $categoryIds): array
    {
        return Cache::remember($this->key($period, 'velocity'), $this->ttl(), function () use ($categoryIds) {
            $window = (int) config('monitoring.velocity_window_minutes', 5);
            $since = now()->subMinutes($window);

            $count = (int) Ballot::whereIn('category_id', $categoryIds)
                ->where('voted_at', '>=', $since)
                ->count();

            return [
                'window_minutes' => $window,
                'ballots' => $count,
                'per_minute' => $window > 0 ? round($count / $window, 2) : 0.0,
            ];
        });
    }

    private function hourlyTrend(ElectionPeriod $period, $categoryIds): array
    {
        return Cache::remember($this->key($period, 'hourly_trend'), $this->ttl(), function () use ($categoryIds) {
            $rows = Ballot::whereIn('category_id', $categoryIds)
                ->where('voted_at', '>=', now()->subHours(24))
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

    private function turnoutByCategory(ElectionPeriod $period): array
    {
        return Cache::remember($this->key($period, 'turnout_by_category'), $this->ttl(), function () use ($period) {
            $cats = ElectionCategory::where('period_id', $period->id)->get();

            return $cats->map(function (ElectionCategory $c) {
                $voted = (int) Ballot::where('category_id', $c->id)->count();

                return [
                    'category_id' => $c->id,
                    'title' => $c->title,
                    'type' => $c->type->value,
                    'voted' => $voted,
                ];
            })->all();
        });
    }

    private function turnoutByFaculty(ElectionPeriod $period, $categoryIds): array
    {
        return Cache::remember($this->key($period, 'turnout_by_faculty'), $this->ttl(), function () use ($categoryIds) {
            $voterNims = Ballot::whereIn('category_id', $categoryIds)
                ->distinct()
                ->pluck('voter_nim');

            $facultyCounts = [];
            foreach ($voterNims as $nim) {
                $faculty = Faculty::resolveFromNim($nim);
                if ($faculty) {
                    $facultyCounts[$faculty->code] = ($facultyCounts[$faculty->code] ?? 0) + 1;
                }
            }

            return Faculty::all()->sortBy('code')->map(function (object $f) use ($facultyCounts) {
                return [
                    'faculty_code' => $f->code,
                    'code' => $f->code,
                    'name' => $f->name,
                    'voted' => $facultyCounts[$f->code] ?? 0,
                ];
            })->values()->all();
        });
    }

    private function cohorts(ElectionPeriod $period, $categoryIds): array
    {
        return Cache::remember($this->key($period, 'cohorts'), $this->ttl(), function () use ($categoryIds) {
            $counts = [];
            $voterNims = Ballot::whereIn('category_id', $categoryIds)
                ->distinct()
                ->pluck('voter_nim');

            foreach ($voterNims as $nim) {
                if (preg_match('/^[^.]+\.(\d{4})\.[^.]+$/', $nim, $matches)) {
                    $year = $matches[1];
                    $counts[$year] = ($counts[$year] ?? 0) + 1;
                }
            }

            krsort($counts, SORT_NUMERIC);

            return collect($counts)->map(fn (int $voted, string $year) => [
                'year' => $year,
                'voted' => $voted,
            ])->values()->all();
        });
    }

    private function topIps(ElectionPeriod $period, $categoryIds): array
    {
        return Cache::remember($this->key($period, 'top_ips'), $this->ttl(), function () use ($categoryIds) {
            $limit = (int) config('monitoring.top_ips_limit', 5);

            return Ballot::whereIn('category_id', $categoryIds)
                ->whereNotNull('ip_address')
                ->selectRaw('ip_address, COUNT(*) as cnt')
                ->groupBy('ip_address')
                ->orderByDesc('cnt')
                ->limit($limit)
                ->get()
                ->map(fn ($r) => ['ip' => $r->ip_address, 'count' => (int) $r->cnt])
                ->all();
        });
    }

    private function velocityOutliers(ElectionPeriod $period, $categoryIds): array
    {
        return Cache::remember($this->key($period, 'velocity_outliers'), $this->ttl(), function () use ($categoryIds) {
            $threshold = (int) config('monitoring.anomaly.count', 5);
            $window = (int) config('monitoring.anomaly.window_seconds', 60);
            $lookback = (int) config('monitoring.anomaly.lookback_minutes', 60);

            $rows = Ballot::whereIn('category_id', $categoryIds)
                ->whereNotNull('ip_address')
                ->where('voted_at', '>=', now()->subMinutes($lookback))
                ->selectRaw('ip_address, COUNT(*) as cnt, MIN(voted_at) as first_at, MAX(voted_at) as last_at')
                ->groupBy('ip_address')
                ->havingRaw('COUNT(*) >= ? AND TIMESTAMPDIFF(SECOND, MIN(voted_at), MAX(voted_at)) <= ?', [$threshold, $window])
                ->orderByDesc('cnt')
                ->limit(10)
                ->get();

            return $rows->map(fn ($r) => [
                'ip' => $r->ip_address,
                'count' => (int) $r->cnt,
                'first_at' => CarbonImmutable::parse($r->first_at)->toIso8601String(),
                'last_at' => CarbonImmutable::parse($r->last_at)->toIso8601String(),
            ])->all();
        });
    }

    private function criticalEventCounters(): array
    {
        return Cache::remember('monitoring:critical_events:24h', $this->ttl(), function () {
            $rules = (array) config('monitoring.critical_events', []);
            $since = now()->subHours(24);

            $counts = [];
            foreach ($rules as $entityType => $events) {
                foreach ((array) $events as $event) {
                    $counts[] = [
                        'event_type' => $event,
                        'entity_type' => $entityType,
                        'count' => (int) AuditLog::where('event_type', $event)
                            ->where('entity_type', $entityType)
                            ->where('created_at', '>=', $since)
                            ->count(),
                    ];
                }
            }

            $counts[] = [
                'event_type' => 'TOTAL',
                'entity_type' => 'AuditLog',
                'count' => (int) AuditLog::where('created_at', '>=', $since)->count(),
            ];

            return $counts;
        });
    }

    private function categoryIds(ElectionPeriod $period)
    {
        return ElectionCategory::where('period_id', $period->id)->pluck('id');
    }

    private function key(ElectionPeriod $period, string $metric): string
    {
        return "monitoring:{$period->id}:{$metric}";
    }

    private function ttl(): int
    {
        return (int) config('monitoring.cache_ttl', 60);
    }
}
