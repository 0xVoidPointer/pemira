<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionPeriodStatus;
use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\ElectionCategory;
use App\Models\ElectionPeriod;
use App\Models\Faculty;
use App\Services\Monitoring\AnalyticsMetricsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapitulasiController extends Controller
{
    public function __construct(private readonly AnalyticsMetricsService $service) {}

    public function index(Request $request): View
    {
        $periods = ElectionPeriod::with('schedules')
            ->where('status', ElectionPeriodStatus::Done)
            ->orderByDesc('created_at')
            ->get();

        $period = $request->filled('period_id')
            ? $periods->firstWhere('id', $request->query('period_id'))
            : null;

        $categories = [];
        if ($period) {
            $cats = ElectionCategory::with('candidates.tally')
                ->where('period_id', $period->id)
                ->orderBy('type')
                ->orderBy('title')
                ->get();

            foreach ($cats as $cat) {
                $candidates = Candidate::with(['tally', 'members'])
                    ->where('category_id', $cat->id)
                    ->orderBy('number')
                    ->get();

                $total = $candidates->sum(fn (Candidate $c) => (int) ($c->tally?->vote_count ?? 0));

                $nonEmptyCount = $candidates->filter(fn (Candidate $c) => ! $c->is_empty_box)->count();
                if ($nonEmptyCount >= 2) {
                    $candidates = $candidates->filter(fn (Candidate $c) => ! $c->is_empty_box)->values();
                }

                $categories[] = [
                    'id' => $cat->id,
                    'title' => $cat->title,
                    'type' => $cat->type->value,
                    'type_label' => match ($cat->type->value) {
                        'PRESIDENT' => 'Presiden',
                        'DPM' => 'DPM',
                        'FACULTY_GOVERNOR' => 'Gubernur Fakultas',
                        default => $cat->type->value,
                    },
                    'faculty' => Faculty::find($cat->scope_faculty_code)?->name,
                    'total_votes' => $total,
                    'candidates' => $candidates->map(function (Candidate $c) use ($total) {
                        $votes = (int) ($c->tally?->vote_count ?? 0);
                        $label = $c->is_empty_box
                            ? 'Kotak Kosong'
                            : ($c->members->isNotEmpty()
                                ? $c->members->pluck('name')->implode(' & ')
                                : "Calon #{$c->number}");

                        return [
                            'number' => (int) $c->number,
                            'label' => $label,
                            'is_empty_box' => (bool) $c->is_empty_box,
                            'votes' => $votes,
                            'percent' => $total > 0 ? round($votes * 100 / $total, 2) : 0.0,
                        ];
                    })->all(),
                ];
            }
        }

        $types = collect($categories)->groupBy('type');

        return view('admin.rekapitulasi.index', compact('period', 'periods', 'categories', 'types'));
    }

    public function exportPdf(Request $request): Response
    {
        $query = ElectionPeriod::with('schedules')
            ->where('status', ElectionPeriodStatus::Done);

        $period = $request->filled('period_id')
            ? $query->where('id', $request->query('period_id'))->firstOrFail()
            : $query->firstOrFail();

        $categories = $this->buildData($period);
        $faculties = $period->schedules->map(fn ($s) => Faculty::find($s->scope_faculty_code)?->name)->filter()->unique()->values();

        $pdf = Pdf::loadView('admin.rekapitulasi.pdf', compact('period', 'categories', 'faculties'));
        $pdf->setPaper('A4', 'landscape');

        $filename = 'rekapitulasi-'.str_replace(' ', '-', $period->name).'.pdf';

        return $pdf->download($filename);
    }

    public function exportCsv(Request $request): StreamedResponse|Response
    {
        $query = ElectionPeriod::with('schedules')
            ->where('status', ElectionPeriodStatus::Done);

        $period = $request->filled('period_id')
            ? $query->where('id', $request->query('period_id'))->firstOrFail()
            : $query->firstOrFail();

        $categories = $this->buildData($period);

        $filename = 'rekapitulasi-'.str_replace(' ', '-', $period->name).'.csv';

        $callback = function () use ($categories, $period) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['REKAPITULASI HASIL PEMILIHAN', strtoupper($period->name)]);
            fputcsv($handle, []);

            foreach ($categories as $cat) {
                fputcsv($handle, ['']);

                $typeLabel = $cat['type_label'];
                $faculty = $cat['faculty'] ? " - {$cat['faculty']}" : '';
                fputcsv($handle, ["{$typeLabel}: {$cat['title']}{$faculty}"]);
                fputcsv($handle, ['Total Suara:', $cat['total_votes']]);
                fputcsv($handle, ['No.', 'Nama Paslon', 'Suara', 'Persentase']);

                foreach ($cat['candidates'] as $c) {
                    fputcsv($handle, [
                        $c['number'],
                        $c['label'],
                        $c['votes'],
                        $c['percent'].'%',
                    ]);
                }
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function buildData(ElectionPeriod $period): array
    {
        $cats = ElectionCategory::with('candidates.tally')
            ->where('period_id', $period->id)
            ->orderBy('type')
            ->orderBy('title')
            ->get();

        $result = [];

        foreach ($cats as $cat) {
            $candidates = Candidate::with(['tally', 'members'])
                ->where('category_id', $cat->id)
                ->orderBy('number')
                ->get();

            $total = $candidates->sum(fn (Candidate $c) => (int) ($c->tally?->vote_count ?? 0));

            $nonEmptyCount = $candidates->filter(fn (Candidate $c) => ! $c->is_empty_box)->count();
            if ($nonEmptyCount >= 2) {
                $candidates = $candidates->filter(fn (Candidate $c) => ! $c->is_empty_box)->values();
            }

            $result[] = [
                'id' => $cat->id,
                'title' => $cat->title,
                'type' => $cat->type->value,
                'type_label' => match ($cat->type->value) {
                    'PRESIDENT' => 'Presiden',
                    'DPM' => 'DPM',
                    'FACULTY_GOVERNOR' => 'Gubernur Fakultas',
                    default => $cat->type->value,
                },
                'faculty' => Faculty::find($cat->scope_faculty_code)?->name,
                'total_votes' => $total,
                'candidates' => $candidates->map(function (Candidate $c) use ($total) {
                    $votes = (int) ($c->tally?->vote_count ?? 0);
                    $label = $c->is_empty_box
                        ? 'Kotak Kosong'
                        : ($c->members->isNotEmpty()
                            ? $c->members->pluck('name')->implode(' & ')
                            : "Calon #{$c->number}");

                    return [
                        'number' => (int) $c->number,
                        'label' => $label,
                        'is_empty_box' => (bool) $c->is_empty_box,
                        'votes' => $votes,
                        'percent' => $total > 0 ? round($votes * 100 / $total, 2) : 0.0,
                    ];
                })->all(),
            ];
        }

        return $result;
    }
}
