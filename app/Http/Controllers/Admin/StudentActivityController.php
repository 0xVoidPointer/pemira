<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionPeriodStatus;
use App\Http\Controllers\Controller;
use App\Models\ElectionPeriod;
use App\Models\StudentActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentActivityController extends Controller
{
    public function index(Request $request): View
    {
        $query = StudentActivityLog::with('period')
            ->orderByDesc('created_at');

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->string('event_type'));
        }

        if ($request->filled('period_id')) {
            $query->where('period_id', $request->string('period_id'));
        }

        if ($request->filled('nim')) {
            $query->where('nim', 'like', '%' . $request->string('nim') . '%');
        }

        $logs = $query->paginate(20)->withQueryString();
        $periods = ElectionPeriod::orderByDesc('year')->get();

        return view('admin.student-activities.index', compact('logs', 'periods'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = StudentActivityLog::with('period')
            ->orderByDesc('created_at');

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->string('event_type'));
        }

        if ($request->filled('period_id')) {
            $query->where('period_id', $request->string('period_id'));
        }

        if ($request->filled('nim')) {
            $query->where('nim', 'like', '%' . $request->string('nim') . '%');
        }

        return response()->json([
            'ok' => true,
            'data' => $query->paginate(20)->withQueryString(),
        ]);
    }
}
