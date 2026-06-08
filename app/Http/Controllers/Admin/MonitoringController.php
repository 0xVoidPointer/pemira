<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionPeriodStatus;
use App\Http\Controllers\Controller;
use App\Models\ElectionPeriod;
use App\Services\Monitoring\MonitoringMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function __construct(private readonly MonitoringMetricsService $service) {}

    public function index(): View
    {
        $period = ElectionPeriod::with('schedule')
            ->where('status', ElectionPeriodStatus::Voting)
            ->first();

        $data = $period ? $this->service->snapshot($period) : null;

        return view('admin.monitoring.index', compact('period', 'data'));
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

        return response()->json([
            'ok' => true,
            'period' => ['id' => $period->id, 'name' => $period->name, 'year' => $period->year],
            'data' => $this->service->snapshot($period),
        ]);
    }
}
