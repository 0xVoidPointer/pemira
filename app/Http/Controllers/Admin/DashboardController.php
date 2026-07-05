<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionPeriodStatus;
use App\Http\Controllers\Controller;
use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\ElectionPeriod;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show admin dashboard.
     */
    public function index(): View
    {
        // Get active period (AKTIF status) with schedule
        $activePeriod = ElectionPeriod::with('schedule')
            ->where('status', ElectionPeriodStatus::Voting)
            ->first();

        $stats = [
            'candidates' => 0,
            'total_voters' => 0,
            'ballots' => 0,
        ];

        if ($activePeriod) {
            // Count candidates in active period (through categories)
            $categoryIds = $activePeriod->categories()->pluck('id');

            $stats['candidates'] = Candidate::whereIn('category_id', $categoryIds)->count();
            $stats['ballots'] = Ballot::whereIn('category_id', $categoryIds)->count();
            $stats['total_voters'] = Ballot::whereIn('category_id', $categoryIds)
                ->distinct('voter_nim')
                ->count('voter_nim');
        }

        return view('admin.dashboard', compact('activePeriod', 'stats'));
    }
}
