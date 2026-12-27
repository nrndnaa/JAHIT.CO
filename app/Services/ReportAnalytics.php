<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportAnalytics
{
    public function forMonth(Carbon $month): array
    {
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();
        $start = $from->copy()->subMonthsNoOverflow(11)->startOfMonth();

        $orders = DB::table('orders')->where('o_status', '!=', 'cancelled')
            ->whereBetween('o_createdAt', [$start, $to])
            ->selectRaw("DATE_FORMAT(o_createdAt, '%Y-%m') as period, COUNT(*) as total")
            ->groupBy('period')->pluck('total', 'period');

        $revenue = DB::table('payments')->where('p_status', 'confirmed')
            ->where('p_splitType', '!=', 'postage')
            ->whereBetween('p_confirmedAt', [$start, $to])
            ->selectRaw("DATE_FORMAT(p_confirmedAt, '%Y-%m') as period, SUM(p_amountPaid) as total")
            ->groupBy('period')->pluck('total', 'period');

        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $date = $start->copy()->addMonthsNoOverflow($i);
            $key = $date->format('Y-m');
            $months[] = ['label' => $date->locale('ms')->translatedFormat('M Y'),
                'orders' => (int) ($orders[$key] ?? 0), 'revenue' => (float) ($revenue[$key] ?? 0)];
        }

        $days = DB::table('bookings')->whereBetween('b_createdAt', [$from, $to])
            ->selectRaw('DAYOFWEEK(b_createdAt) as day_number, COUNT(*) as total')
            ->groupBy('day_number')->pluck('total', 'day_number');
        $hours = DB::table('bookings')->whereBetween('b_createdAt', [$from, $to])
            ->selectRaw('HOUR(b_createdAt) as hour_number, COUNT(*) as total')
            ->groupBy('hour_number')->pluck('total', 'hour_number');
        $dayLabels = [2 => 'Isnin', 3 => 'Selasa', 4 => 'Rabu', 5 => 'Khamis', 6 => 'Jumaat', 7 => 'Sabtu', 1 => 'Ahad'];
        $bookingDays = [];
        foreach ($dayLabels as $number => $label) {
            $bookingDays[] = ['label' => $label, 'total' => (int) ($days[$number] ?? 0)];
        }
        $bookingHours = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $bookingHours[] = ['label' => sprintf('%02d:00', $hour), 'total' => (int) ($hours[$hour] ?? 0)];
        }
        $peakDay = collect($bookingDays)->sortByDesc('total')->first();
        $peakHour = collect($bookingHours)->sortByDesc('total')->first();

        $active = DB::table('orders')->whereIn('o_status', ['awaiting_fabric_choice', 'awaiting_fabric', 'fabric_received', 'in_progress', 'finished', 'awaiting_collection'])
            ->selectRaw("COUNT(*) as active, COALESCE(SUM(CASE WHEN o_status = 'in_progress' THEN 1 ELSE 0 END), 0) as sewing,
                COALESCE(SUM(CASE WHEN o_status = 'in_progress' AND o_expectedCompletion < CURRENT_DATE THEN 1 ELSE 0 END), 0) as overdue,
                COALESCE(SUM(CASE WHEN o_status = 'in_progress' AND o_expectedCompletion BETWEEN CURRENT_DATE AND DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY) THEN 1 ELSE 0 END), 0) as due_soon")->first();

        $workload = DB::table('orders as o')->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->where('o.o_status', 'in_progress')
            ->selectRaw('s.sr_serviceName as service, COUNT(*) as orders, SUM(b.b_quantity) as pieces')
            ->groupBy('s.service_id', 's.sr_serviceName')->orderByDesc('pieces')->get();

        return compact('months', 'bookingDays', 'bookingHours', 'peakDay', 'peakHour', 'active', 'workload');
    }
}
