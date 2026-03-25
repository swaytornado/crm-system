<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\Activity;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function salesFunnel(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->startOfMonth());
        $dateTo = $request->input('date_to', now()->endOfMonth());
        $pipelineId = $request->input('pipeline_id');

        $query = Deal::query()
            ->where('tenant_id', Auth::user()->tenant_id ?? null)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', 'open');

        if ($pipelineId) {
            $query->where('pipeline_id', $pipelineId);
        }

        $deals = $query->with(['stage'])->get();

        // Group by stage
        $funnel = $deals->groupBy('pipeline_stage_id')
            ->map(function ($stageDeals, $stageId) {
                return [
                    'stage_id' => $stageId,
                    'stage_name' => $stageDeals->first()->stage?->name ?? 'Unknown',
                    'deal_count' => $stageDeals->count(),
                    'amount' => $stageDeals->sum('amount'),
                    'weighted_amount' => $stageDeals->sum('weighted_amount'),
                ];
            })
            ->values()
            ->sortBy('stage_id'); // Assuming stages are numeric order

        $totalDeals = $funnel->sum('deal_count');
        $totalAmount = $funnel->sum('amount');
        $totalWeighted = $funnel->sum('weighted_amount');

        // Calculate conversion rates
        $funnel = $funnel->map(function ($item) use ($totalDeals) {
            $item['conversion_rate'] = $totalDeals > 0 ? ($item['deal_count'] / $totalDeals) * 100 : 0;
            return $item;
        });

        return response()->json([
            'period' => [
                'from' => $dateFrom,
                'to' => $dateTo,
            ],
            'funnel' => $funnel,
            'summary' => [
                'total_deals' => $totalDeals,
                'total_amount' => $totalAmount,
                'total_weighted_amount' => $totalWeighted,
            ],
        ]);
    }

    public function activityMetrics(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->startOfMonth());
        $dateTo = $request->input('date_to', now()->endOfMonth());
        $groupBy = $request->input('group_by', 'day'); // day, week, month, user, type

        $query = Activity::query()
            ->where('tenant_id', Auth::user()->tenant_id ?? null)
            ->whereBetween('occurred_at', [$dateFrom, $dateTo]);

        $response = [];

        // Total count
        $response['total_activities'] = $query->count();

        // By type
        $response['activities_by_type'] = $query->select('type', DB::raw('count(*) as count'))
            ->groupBy('type')
            ->pluck('count', 'type');

        // By user (top 10)
        $response['activities_by_user'] = $query->select('user_id', DB::raw('count(*) as count'))
            ->with('user:id,first_name,last_name')
            ->groupBy('user_id')
            ->orderByDesc('count')
            ->limit(10)
            ->get()
            ->map(fn($item) => [
                'user' => $item->user->full_name ?? 'Unknown',
                'count' => $item->count,
            ]);

        // By date (for charts)
        $response['activities_by_date'] = $this->getTimeSeriesData($query->clone(), $groupBy);

        // Avg duration by type (where duration is tracked)
        $response['average_duration_by_type'] = $query->select('type', DB::raw('avg(duration_seconds) as avg_duration'))
            ->whereNotNull('duration_seconds')
            ->groupBy('type')
            ->pluck('avg_duration', 'type')
            ->map(fn($seconds) => round($seconds, 2));

        return response()->json($response);
    }

    public function revenueForecast(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->startOfMonth());
        $dateTo = $request->input('date_to', now()->endOfMonth());
        $pipelineId = $request->input('pipeline_id');

        $query = Deal::query()
            ->where('tenant_id', Auth::user()->tenant_id ?? null)
            ->where('status', 'open')
            ->whereBetween('expected_close_date', [$dateFrom, $dateTo])
            ->with(['stage', 'owner']);

        if ($pipelineId) {
            $query->where('pipeline_id', $pipelineId);
        }

        $deals = $query->get();

        $forecast = [
            'by_stage' => [],
            'by_owner' => [],
            'total_weighted' => 0,
            'total_unweighted' => 0,
        ];

        foreach ($deals as $deal) {
            $weighted = $deal->weighted_amount;

            $stageName = $deal->stage?->name ?? 'Unknown';
            $ownerName = $deal->owner?->full_name ?? 'Unassigned';

            $forecast['by_stage'][$stageName]['unweighted'] = ($forecast['by_stage'][$stageName]['unweighted'] ?? 0) + $deal->amount;
            $forecast['by_stage'][$stageName]['weighted'] = ($forecast['by_stage'][$stageName]['weighted'] ?? 0) + $weighted;

            $forecast['by_owner'][$ownerName]['unweighted'] = ($forecast['by_owner'][$ownerName]['unweighted'] ?? 0) + $deal->amount;
            $forecast['by_owner'][$ownerName]['weighted'] = ($forecast['by_owner'][$ownerName]['weighted'] ?? 0) + $weighted;

            $forecast['total_unweighted'] += $deal->amount;
            $forecast['total_weighted'] += $weighted;
        }

        return response()->json([
            'period' => [
                'from' => $dateFrom,
                'to' => $dateTo,
            ],
            'forecast' => $forecast,
        ]);
    }

    private function getTimeSeriesData(Builder $query, string $groupBy): Collection
    {
        return match($groupBy) {
            'day' => $query->select(
                DB::raw('DATE(occurred_at) as date'),
                DB::raw('count(*) as count')
            )->groupBy(DB::raw('DATE(occurred_at)'))->orderBy('date')->get(),
            'week' => $query->select(
                DB::raw('YEARWEEK(occurred_at, 1) as week'),
                DB::raw('count(*) as count')
            )->groupBy('week')->orderBy('week')->get(),
            'month' => $query->select(
                DB::raw('DATE_FORMAT(occurred_at, "%Y-%m") as month'),
                DB::raw('count(*) as count')
            )->groupBy('month')->orderBy('month')->get(),
            'user' => $query->select('user_id', DB::raw('count(*) as count'))
                ->with('user:id,first_name,last_name')
                ->groupBy('user_id')
                ->orderByDesc('count')
                ->get()
                ->map(fn($item) => [
                    'user' => $item->user->full_name ?? 'Unknown',
                    'count' => $item->count,
                ]),
            default => collect([]),
        };
    }
}
