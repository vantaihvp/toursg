<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Tour;
use Illuminate\Support\Carbon;

/**
 * Aggregates booking/tour data for the CMS reports dashboard. All figures
 * respect the [from, to] date range (on created_at); the time-series picks
 * hour/day/month buckets automatically based on the span.
 */
class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function tourReport(?string $from = null, ?string $to = null): array
    {
        $start = $from ? Carbon::parse($from)->startOfDay() : Carbon::now()->startOfMonth()->subMonths(5);
        $end = $to ? Carbon::parse($to)->endOfDay() : Carbon::now()->endOfDay();

        $range = fn ($q) => $q->whereBetween('created_at', [$start, $end]);
        $active = fn ($q) => $range($q)->where('status', '!=', 'cancelled');

        // ---- Summary ----
        $totalBookings = $range(Booking::query())->count();
        $revenue = (float) $active(Booking::query())->sum('total');
        $guests = (int) $active(Booking::query())->selectRaw('COALESCE(SUM(adults + children),0) as g')->value('g');
        $activeCount = $active(Booking::query())->count();

        // ---- By status ----
        $statuses = ['pending', 'confirmed', 'completed', 'cancelled'];
        $byStatusRaw = $range(Booking::query())
            ->selectRaw('status, COUNT(*) as c, COALESCE(SUM(total),0) as t')
            ->groupBy('status')->get()->keyBy('status');
        $byStatus = [];
        foreach ($statuses as $s) {
            $byStatus[$s] = [
                'count' => (int) ($byStatusRaw[$s]->c ?? 0),
                'revenue' => (float) ($byStatusRaw[$s]->t ?? 0),
            ];
        }

        // ---- Payment split ----
        $payRaw = $active(Booking::query())
            ->selectRaw('payment_method, COUNT(*) as c, COALESCE(SUM(total),0) as t')
            ->groupBy('payment_method')->get()->keyBy('payment_method');
        $payment = [];
        foreach (['cash', 'bank'] as $m) {
            $payment[$m] = [
                'count' => (int) ($payRaw[$m]->c ?? 0),
                'revenue' => (float) ($payRaw[$m]->t ?? 0),
            ];
        }

        // ---- Adaptive time series ----
        [$series, $granularity] = $this->buildSeries($start, $end);

        // ---- Top tours (attribute each tour its actual paid amount) ----
        $tourStats = [];
        $active(Booking::query())->select('tours', 'total', 'adults', 'children')->get()
            ->each(function ($b) use (&$tourStats) {
                $tours = $b->tours ?? [];
                $n = max(1, count($tours));
                // Newer bookings store each line's real paid amount ('final',
                // after per-tour promo + group discount); older ones don't, so
                // fall back to an equal split of the booking total.
                $fallbackShare = (float) $b->total / $n;
                foreach ($tours as $t) {
                    $name = $t['name'] ?? 'Unknown';
                    $revenue = isset($t['final']) ? (float) $t['final'] : $fallbackShare;
                    $tourStats[$name] ??= ['name' => $name, 'bookings' => 0, 'guests' => 0, 'revenue' => 0.0];
                    $tourStats[$name]['bookings']++;
                    $tourStats[$name]['guests'] += $b->adults + $b->children;
                    $tourStats[$name]['revenue'] += $revenue;
                }
            });
        $topTours = collect($tourStats)->sortByDesc('revenue')->take(6)->values()->all();

        return [
            'summary' => [
                'total_bookings' => $totalBookings,
                'revenue' => round($revenue, 2),
                'guests' => $guests,
                'avg_order_value' => $activeCount ? round($revenue / $activeCount, 2) : 0.0,
                'total_tours' => Tour::query()->count(),
            ],
            'by_status' => $byStatus,
            'payment' => $payment,
            'series' => $series,
            'granularity' => $granularity,
            'top_tours' => $topTours,
            'range' => ['from' => $start->toDateString(), 'to' => $end->toDateString()],
        ];
    }

    /**
     * Build a revenue/booking time series bucketed by hour, day, or month
     * depending on the span of the range.
     *
     * @return array{0: array<int, array{label: string, revenue: float, bookings: int}>, 1: string}
     */
    private function buildSeries(Carbon $start, Carbon $end): array
    {
        $days = $start->diffInDays($end);
        $base = fn () => Booking::query()->where('status', '!=', 'cancelled')->whereBetween('created_at', [$start, $end]);

        if ($days <= 1) {
            // Hourly buckets for a single day.
            $rows = $base()->selectRaw('HOUR(created_at) as k, COUNT(*) as c, COALESCE(SUM(total),0) as t')
                ->groupBy('k')->get()->keyBy('k');
            $series = [];
            for ($h = 0; $h < 24; $h++) {
                $series[] = [
                    'label' => sprintf('%02d:00', $h),
                    'revenue' => (float) ($rows[$h]->t ?? 0),
                    'bookings' => (int) ($rows[$h]->c ?? 0),
                ];
            }

            return [$series, 'hour'];
        }

        if ($days <= 62) {
            // Daily buckets.
            $rows = $base()->selectRaw("DATE_FORMAT(created_at, '%Y-%m-%d') as k, COUNT(*) as c, COALESCE(SUM(total),0) as t")
                ->groupBy('k')->get()->keyBy('k');
            $series = [];
            $cursor = $start->copy()->startOfDay();
            while ($cursor <= $end) {
                $key = $cursor->format('Y-m-d');
                $series[] = [
                    'label' => $cursor->format('d/m'),
                    'revenue' => (float) ($rows[$key]->t ?? 0),
                    'bookings' => (int) ($rows[$key]->c ?? 0),
                ];
                $cursor->addDay();
            }

            return [$series, 'day'];
        }

        // Monthly buckets.
        $rows = $base()->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as k, COUNT(*) as c, COALESCE(SUM(total),0) as t")
            ->groupBy('k')->get()->keyBy('k');
        $series = [];
        $cursor = $start->copy()->startOfMonth();
        while ($cursor <= $end) {
            $key = $cursor->format('Y-m');
            $series[] = [
                'label' => $cursor->format('m/Y'),
                'revenue' => (float) ($rows[$key]->t ?? 0),
                'bookings' => (int) ($rows[$key]->c ?? 0),
            ];
            $cursor->addMonth();
        }

        return [$series, 'month'];
    }
}
