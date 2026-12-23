<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Traffic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.dashboard', $this->payload($request));
    }

    public function data(Request $request): JsonResponse
    {
        $data = $this->payload($request);

        $data['fromDate'] = $data['from']->locale('id')->isoFormat('D MMM YYYY');
        $data['toDate'] = $data['to']->locale('id')->isoFormat('D MMM YYYY');
        $data['fromDateInput'] = $data['from']->format('Y-m-d');
        $data['toDateInput'] = $data['to']->format('Y-m-d');

        return response()->json($data);
    }

    protected function payload(Request $request): array
    {
        $totalServicesActive = Service::where('status', true)->count();

        [$filter, $from, $to, $periodLabel, $hasCustomRange, $periodSummaryLabel] = $this->resolvePeriod($request);
        $periodLabelLower = mb_strtolower($periodLabel);
        $isSingleDay = $from->isSameDay($to);
        $chartPeriod = $this->resolveChartPeriod($filter, $from, $to, $hasCustomRange);

        $totalLeads = Customer::count();
        $totalVisitors = $this->countVisitors();

        $periodLeads = Customer::whereBetween('created_at', [$from, $to])->count();
        $periodTraffic = Traffic::where('is_lead', true)->whereBetween('created_at', [$from, $to])->count();
        $periodVisitors = $this->countVisitors($from, $to);

        $totalTraffic = Traffic::where('is_lead', true)->count();

        [$prevFrom, $prevTo] = $this->previousWindow($from, $to);
        $visitorChange = $this->percentChange($periodVisitors, $this->countVisitors($prevFrom, $prevTo));
        $trafficChange = $this->percentChange(
            $periodTraffic,
            Traffic::where('is_lead', true)->whereBetween('created_at', [$prevFrom, $prevTo])->count()
        );
        $leadChange = $this->percentChange(
            $periodLeads,
            Customer::whereBetween('created_at', [$prevFrom, $prevTo])->count()
        );

        [$leadChartCategories, $leadChartData, $trendStep] = $this->seriesBuckets(
            $from,
            $to,
            $chartPeriod,
            fn () => Customer::whereBetween('created_at', [$from, $to])
                ->selectRaw("DATE(created_at) as d, COUNT(*) as total")
                ->groupBy('d')
                ->pluck('total', 'd')
        );
        [, $trafficChartData] = $this->seriesBuckets(
            $from,
            $to,
            $chartPeriod,
            fn () => Traffic::where('is_lead', true)->whereBetween('created_at', [$from, $to])
                ->selectRaw("DATE(created_at) as d, COUNT(*) as total")
                ->groupBy('d')
                ->pluck('total', 'd')
        );
        [, $visitorChartData] = $this->seriesBuckets(
            $from,
            $to,
            $chartPeriod,
            fn () => \Illuminate\Support\Facades\DB::table('traffics')
                ->whereBetween('created_at', [$from, $to])
                ->whereNotNull('ip')
                ->selectRaw("DATE(created_at) as d, COUNT(DISTINCT ip) as total")
                ->groupBy('d')
                ->pluck('total', 'd')
        );

        $visitsBySumber = [];
        Traffic::where('is_lead', true)
            ->whereBetween('created_at', [$from, $to])
            ->get()
            ->each(function ($traffic) use (&$visitsBySumber) {
                $label = $traffic->categoryLabel() ?: 'Tanpa Kategori';
                $visitsBySumber[$label] = ($visitsBySumber[$label] ?? 0) + 1;
            });
        arsort($visitsBySumber);
        $visitsBySumberLabels = array_keys($visitsBySumber);

        $recentLeads = Customer::latest()
            ->take(10)
            ->get()
            ->map(function ($c) {
                $context = $c->resolvedContext();

                return [
                    'id' => $c->id,
                    'nama' => $c->nama,
                    'no_hp' => $c->no_hp,
                    'waktu' => $c->created_at->format('d/m/Y'),
                    'sumber' => $context['sumber'],
                    'layanan' => $context['layanan'],
                    'item' => $context['item'],
                    'status' => $c->status,
                    'counts' => $c->counts,
                ];
            })
            ->all();

        return compact(
            'filter', 'from', 'to', 'periodLabel', 'periodLabelLower', 'periodSummaryLabel', 'isSingleDay',
            'totalServicesActive',
            'totalLeads', 'totalTraffic', 'totalVisitors',
            'periodLeads', 'periodTraffic', 'periodVisitors',
            'visitorChange', 'trafficChange', 'leadChange',
            'leadChartCategories', 'leadChartData',
            'trafficChartData', 'visitorChartData', 'trendStep', 'chartPeriod',
            'visitsBySumber', 'visitsBySumberLabels',
            'recentLeads',
            'hasCustomRange'
        );
    }

    protected function countVisitors(?Carbon $from = null, ?Carbon $to = null): int
    {
        $query = \Illuminate\Support\Facades\DB::table('traffics')
            ->whereNotNull('ip');

        if ($from && $to) {
            $query->whereBetween('created_at', [$from, $to]);
        }

        return (int) \Illuminate\Support\Facades\DB::query()
            ->fromSub(
                $query->selectRaw('ip, DATE(created_at) as visit_date')->distinct(),
                'visits'
            )
            ->count();
    }

    protected function resolvePeriod(Request $request): array
    {
        $filter = $request->input('filter');

        if (!in_array($filter, ['harian', 'mingguan', 'bulanan', 'tahunan'], true)) {
            $filter = 'harian';
        }

        $today = Carbon::today();
        $hasCustomRange = $request->filled('date_from') && $request->filled('date_to');

        if ($hasCustomRange) {
            try {
                $from = Carbon::parse($request->date_from)->startOfDay();
                $to = Carbon::parse($request->date_to)->startOfDay();
            } catch (\Throwable $e) {
                $hasCustomRange = false;
            }

            if ($hasCustomRange) {
                if ($from->gt($to)) {
                    [$from, $to] = [$to, $from];
                }

                $to = $to->copy()->endOfDay();
                $periodLabel = 'Rentang Kustom';

                return [
                    $filter,
                    $from,
                    $to,
                    $periodLabel,
                    true,
                    $this->formatPeriodSummaryLabel($from, $to, 'custom', true),
                ];
            }
        }

        [$from, $to] = match ($filter) {
            'harian' => [$today->copy()->startOfDay(), $today->copy()->endOfDay()],
            'bulanan' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            'tahunan' => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
            default => [
                $today->copy()->startOfWeek(Carbon::MONDAY),
                $today->copy()->endOfWeek(Carbon::SUNDAY),
            ],
        };

        $periodLabel = match ($filter) {
            'harian' => 'Harian',
            'mingguan' => 'Mingguan',
            'bulanan' => 'Bulanan',
            'tahunan' => 'Tahunan',
        };

        return [
            $filter,
            $from,
            $to,
            $periodLabel,
            false,
            $this->formatPeriodSummaryLabel($from, $to, $filter, false),
        ];
    }

    protected function formatPeriodSummaryLabel(Carbon $from, Carbon $to, string $period, bool $hasCustomRange): string
    {
        if ($hasCustomRange) {
            if ($from->isSameDay($to)) {
                return '(' . $from->locale('id')->isoFormat('D MMM YYYY') . ')';
            }

            return '(' . $from->locale('id')->isoFormat('D MMM YYYY') . ' s.d. '
                . $to->locale('id')->isoFormat('D MMM YYYY') . ')';
        }

        return match ($period) {
            'harian' => 'Harian (' . $from->locale('id')->isoFormat('D MMM YYYY') . ')',
            'mingguan' => 'Mingguan ('
                . $from->locale('id')->isoFormat($from->month === $to->month ? 'D' : 'D MMM')
                . ' s.d. ' . $to->locale('id')->isoFormat('D MMM YYYY') . ')',
            'bulanan' => 'Bulanan (' . $from->locale('id')->isoFormat('MMMM YYYY') . ')',
            'tahunan' => 'Tahunan (' . $from->year . ')',
            default => '(' . $from->locale('id')->isoFormat('D MMM YYYY') . ' s.d. '
                . $to->locale('id')->isoFormat('D MMM YYYY') . ')',
        };
    }

    protected function resolveChartPeriod(string $filter, Carbon $from, Carbon $to, bool $hasCustomRange): string
    {
        if (!$hasCustomRange) {
            return match ($filter) {
                'harian' => 'day',
                'mingguan' => 'week',
                'bulanan' => 'month',
                'tahunan' => 'year',
                default => 'day',
            };
        }

        $days = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;

        return match (true) {
            $days <= 31 => 'day',
            $days <= 90 => 'week',
            default => 'month',
        };
    }

    protected function previousWindow(Carbon $from, Carbon $to): array
    {
        $days = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;

        $prevTo = $from->copy()->startOfDay()->subDay()->endOfDay();
        $prevFrom = $prevTo->copy()->subDays($days - 1)->startOfDay();

        return [$prevFrom, $prevTo];
    }

    protected function percentChange(int $current, int $previous): float
    {
        return $previous > 0
            ? round((($current - $previous) / $previous) * 100, 1)
            : ($current > 0 ? 100 : 0);
    }

    protected function seriesBuckets(Carbon $from, Carbon $to, string $step, callable $dailyCounts): array
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->startOfDay();

        $buckets = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $bucketStart = match ($step) {
                'day' => $cursor->copy(),
                'week' => $cursor->copy()->startOfWeek(Carbon::MONDAY),
                'month' => $cursor->copy()->startOfMonth(),
                default => $cursor->copy()->startOfYear(),
            };

            $bucketEnd = match ($step) {
                'day' => $cursor->copy()->endOfDay(),
                'week' => $cursor->copy()->endOfWeek(Carbon::SUNDAY),
                'month' => $cursor->copy()->endOfMonth(),
                default => $cursor->copy()->endOfYear(),
            };

            $key = $this->bucketKey($bucketStart, $step);

            if (!isset($buckets[$key])) {
                $buckets[$key] = $this->bucketLabel($bucketStart, $bucketEnd, $step);
            }

            $cursor->addDay();
        }

        $totals = array_fill_keys(array_keys($buckets), 0);

        foreach ($dailyCounts() as $date => $count) {
            $key = $this->bucketKeyForDate(Carbon::parse($date), $step);

            if (array_key_exists($key, $totals)) {
                $totals[$key] += (int) $count;
            }
        }

        return [array_values($buckets), array_values($totals), $step];
    }

    protected function bucketKeyForDate(Carbon $date, string $step): string
    {
        return match ($step) {
            'day' => $date->format('Y-m-d'),
            'week' => $date->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d'),
            'month' => $date->format('Y-m'),
            default => $date->format('Y'),
        };
    }

    protected function bucketKey(Carbon $date, string $step): string
    {
        return $this->bucketKeyForDate($date, $step);
    }

    protected function bucketLabel(Carbon $start, Carbon $end, string $step): string
    {
        return match ($step) {
            'day' => $start->locale('id')->isoFormat('D MMM'),
            'week' => $start->locale('id')->isoFormat('D MMM') . ' - '
                . $end->locale('id')->isoFormat('D MMM'),
            'month' => $start->locale('id')->isoFormat('MMM Y'),
            default => (string) $start->year,
        };
    }
}
