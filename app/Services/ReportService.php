<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Tour;
use Illuminate\Support\Carbon;

/**
 * Aggregates booking/tour data for the CMS reports dashboard.
 */
class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function tourReport(?string $from = null, ?string $to = null): array
    {
        $range = fn ($q) => $q
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to));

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

        // ---- Revenue by month (last 6 months) ----
        $months = [];
        $cursor = Carbon::now()->startOfMonth()->subMonths(5);
        for ($i = 0; $i < 6; $i++) {
            $months[$cursor->format('Y-m')] = ['month' => $cursor->format('m/Y'), 'revenue' => 0.0, 'bookings' => 0];
            $cursor->addMonth();
        }
        $monthRaw = Booking::query()
            ->where('status', '!=', 'cancelled')
            ->where('created_at', '>=', Carbon::now()->startOfMonth()->subMonths(5))
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as c, COALESCE(SUM(total),0) as t")
            ->groupBy('ym')->get();
        foreach ($monthRaw as $row) {
            if (isset($months[$row->ym])) {
                $months[$row->ym]['revenue'] = (float) $row->t;
                $months[$row->ym]['bookings'] = (int) $row->c;
            }
        }

        // ---- Top tours (split each booking's total across its tours) ----
        $tourStats = [];
        $active(Booking::query())->select('tours', 'total', 'adults', 'children')->get()
            ->each(function ($b) use (&$tourStats) {
                $tours = $b->tours ?? [];
                $n = max(1, count($tours));
                $share = (float) $b->total / $n;
                foreach ($tours as $t) {
                    $name = $t['name'] ?? 'Unknown';
                    $tourStats[$name] ??= ['name' => $name, 'bookings' => 0, 'guests' => 0, 'revenue' => 0.0];
                    $tourStats[$name]['bookings']++;
                    $tourStats[$name]['guests'] += $b->adults + $b->children;
                    $tourStats[$name]['revenue'] += $share;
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
            'revenue_by_month' => array_values($months),
            'top_tours' => $topTours,
            'range' => ['from' => $from, 'to' => $to],
        ];
    }
}
