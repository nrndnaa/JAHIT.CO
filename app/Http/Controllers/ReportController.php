<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use ZipArchive;

/** Kewangan: monthly report (Laporan) + payment history (Sejarah transaksi). */
class ReportController extends Controller
{
    private function onlyTailor(): void
    {
        abort_unless(Auth::user()->u_role === 'tailor', 403, 'Akses tukang jahit sahaja.');
    }

    /* ---------------- Laporan ---------------- */

    public function index(Request $request)
    {
        $this->onlyTailor();

        $bulan = (string) $request->query('bulan', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $month = Carbon::createFromFormat('Y-m-d', $bulan . '-01')->startOfMonth();
        $from  = $month->copy()->startOfMonth()->toDateTimeString();
        $to    = $month->copy()->endOfMonth()->toDateTimeString();

        $firstYear = (int) (DB::table('orders')->selectRaw('MIN(YEAR(o_createdAt)) as y')->value('y') ?: now()->year);
        $earliest  = Carbon::create($firstYear, 1, 1)->startOfMonth();
        $latest    = now()->startOfMonth();

        $summary = DB::table('orders')
            ->whereNotIn('o_status', ['cancelled'])
            ->whereBetween('o_createdAt', [$from, $to])
            ->selectRaw("COUNT(*) as orders,
                         COALESCE(SUM(CASE WHEN o_status = 'completed' THEN 1 ELSE 0 END), 0) as completed,
                         COALESCE(SUM(o_totalPrice), 0) as sales,
                         COALESCE(SUM(o_amountPaid), 0) as received,
                         COALESCE(AVG(o_totalPrice), 0) as average_order")
            ->first();

        $trendStart = $month->copy()->subMonths(11)->startOfMonth();
        $trendEnd = $month->copy()->endOfMonth();
        $trendRows = DB::table('orders')
            ->whereNotIn('o_status', ['cancelled'])
            ->whereBetween('o_createdAt', [$trendStart->toDateTimeString(), $trendEnd->toDateTimeString()])
            ->selectRaw("DATE_FORMAT(o_createdAt, '%Y-%m') as month_key, SUM(o_totalPrice) as total")
            ->groupBy('month_key')
            ->orderBy('month_key')
            ->get()
            ->keyBy('month_key');

        $trendLabels = [];
        $trendSales = [];
        for ($i = 0; $i < 12; $i++) {
            $cursor = $trendStart->copy()->addMonths($i);
            $trendLabels[] = $cursor->locale('ms')->translatedFormat('M y');
            $trendSales[] = (float) ($trendRows[$cursor->format('Y-m')]->total ?? 0);
        }

        $paymentCounts = DB::table('orders')
            ->whereNotIn('o_status', ['cancelled'])
            ->whereBetween('o_createdAt', [$from, $to])
            ->selectRaw('o_paymentStatus, COUNT(*) as total')
            ->groupBy('o_paymentStatus')
            ->pluck('total', 'o_paymentStatus');
        $paymentChart = [
            'labels' => ['Dibayar penuh', 'Deposit dibayar', 'Belum bayar'],
            'values' => [(int) ($paymentCounts['fully_paid'] ?? 0), (int) ($paymentCounts['deposit_paid'] ?? 0), (int) ($paymentCounts['unpaid'] ?? 0)],
        ];

        $statusCounts = DB::table('orders')
            ->whereNotIn('o_status', ['cancelled'])
            ->selectRaw('o_status, COUNT(*) as total')
            ->groupBy('o_status')
            ->pluck('total', 'o_status');
        $orderChart = [
            'labels' => ['Menunggu kain', 'Kain diterima', 'Dalam jahitan', 'Siap', 'Menunggu pengambilan', 'Selesai'],
            'values' => [
                (int) ($statusCounts['awaiting_fabric_choice'] ?? 0) + (int) ($statusCounts['awaiting_fabric'] ?? 0),
                (int) ($statusCounts['fabric_received'] ?? 0),
                (int) ($statusCounts['in_progress'] ?? 0),
                (int) ($statusCounts['finished'] ?? 0),
                (int) ($statusCounts['awaiting_collection'] ?? 0),
                (int) ($statusCounts['completed'] ?? 0),
            ],
        ];

        $services = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->whereNotIn('o.o_status', ['cancelled'])
            ->whereBetween('o.o_createdAt', [$from, $to])
            ->selectRaw('s.sr_serviceName, COUNT(*) as orders, SUM(o.o_totalPrice) as sales')
            ->groupBy('s.sr_serviceName')
            ->orderByDesc('orders')
            ->get();

        $sales = (float) $summary->sales;
        return view('finance.report', [
            'month'     => $month,
            'prev'      => $month->copy()->subMonth()->format('Y-m'),
            'next'      => $month->copy()->addMonth()->format('Y-m'),
            'canPrev'   => $month->gt($earliest),
            'canNext'   => $month->lt($latest),
            'summary'   => $summary,
            'analytics' => app(\App\Services\ReportAnalytics::class)->forMonth($month),
            'services'  => $services,
            'salesSum'  => $sales,
            'trendLabels' => $trendLabels,
            'trendSales' => $trendSales,
            'paymentChart' => $paymentChart,
            'orderChart' => $orderChart,
        ]);
    }

    /** Print-ready report; browser print dialog can save it as PDF. */
    public function print(Request $request)
    {
        $this->onlyTailor();
        [$month, $summary, $daily, $services, $charts] = $this->reportData($request);

        return view('finance.report-print', compact('month', 'summary', 'daily', 'services', 'charts'));
    }

    /** Download an Excel-compatible .xlsx workbook for the selected month. */
    public function xlsx(Request $request)
    {
        $this->onlyTailor();
        [$month, $summary, $daily, $services] = $this->reportData($request);

        $rows = [
            ['Laporan bulanan', $month->locale('ms')->translatedFormat('F Y')],
            [], ['Ringkasan', 'Nilai'],
            ['Jumlah pesanan', (int) $summary->orders],
            ['Pesanan selesai', (int) $summary->completed],
            ['Jumlah jualan (RM)', (float) $summary->sales],
            ['Bayaran diterima (RM)', (float) $summary->received],
            ['Purata nilai pesanan (RM)', (float) $summary->average_order],
            [], ['Bayaran diterima mengikut hari', 'Jumlah (RM)'],
        ];
        foreach ($daily as $item) $rows[] = [$item->day, (float) $item->total];
        $rows[] = [];
        $rows[] = ['Jualan mengikut servis', 'Bilangan pesanan', 'Jualan (RM)'];
        foreach ($services as $item) $rows[] = [$item->sr_serviceName, (int) $item->orders, (float) $item->sales];

        $path = tempnam(sys_get_temp_dir(), 'jahit-report-');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) abort(500, 'Tidak dapat menyediakan fail Excel.');
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');

        $sheetRows = '';
        foreach ($rows as $r => $row) {
            $cells = '';
            foreach ($row as $c => $value) {
                $ref = $this->columnName($c + 1) . ($r + 1);
                if (is_int($value) || is_float($value)) $cells .= '<c r="'.$ref.'"><v>'.$value.'</v></c>';
                elseif ($value !== null && $value !== '') $cells .= '<c r="'.$ref.'" t="inlineStr"><is><t>'.htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
            }
            $sheetRows .= '<row r="'.($r + 1).'">'.$cells.'</row>';
        }
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheetRows.'</sheetData></worksheet>');
        $zip->close();

        return response()->download($path, 'laporan-' . $month->format('Y-m') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function reportData(Request $request): array
    {
        $bulan = (string) $request->query('bulan', now()->format('Y-m'));
        if (!preg_match('/^\\d{4}-(0[1-9]|1[0-2])$/', $bulan)) $bulan = now()->format('Y-m');
        $month = Carbon::createFromFormat('Y-m-d', $bulan . '-01')->startOfMonth();
        $from = $month->copy()->startOfMonth()->toDateTimeString();
        $to = $month->copy()->endOfMonth()->toDateTimeString();
        $summary = DB::table('orders')->whereNotIn('o_status', ['cancelled'])->whereBetween('o_createdAt', [$from, $to])
            ->selectRaw("COUNT(*) as orders, COALESCE(SUM(CASE WHEN o_status = 'completed' THEN 1 ELSE 0 END), 0) as completed, COALESCE(SUM(o_totalPrice), 0) as sales, COALESCE(SUM(o_amountPaid), 0) as received, COALESCE(AVG(o_totalPrice), 0) as average_order")->first();
        $daily = DB::table('payments')->where('p_status', 'confirmed')->whereBetween('p_confirmedAt', [$from, $to])
            ->selectRaw('DATE(p_confirmedAt) as day, SUM(p_amountPaid) as total')->groupBy(DB::raw('DATE(p_confirmedAt)'))->orderBy('day')->get();
        $services = DB::table('orders as o')->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')->join('services as s', 's.service_id', '=', 'b.service_id')
            ->whereNotIn('o.o_status', ['cancelled'])->whereBetween('o.o_createdAt', [$from, $to])
            ->selectRaw('s.sr_serviceName, COUNT(*) as orders, SUM(o.o_totalPrice) as sales')->groupBy('s.sr_serviceName')->orderByDesc('orders')->get();

        $trendStart = $month->copy()->subMonths(11)->startOfMonth();
        $trendRows = DB::table('orders')->whereNotIn('o_status', ['cancelled'])
            ->whereBetween('o_createdAt', [$trendStart->toDateTimeString(), $month->copy()->endOfMonth()->toDateTimeString()])
            ->selectRaw("DATE_FORMAT(o_createdAt, '%Y-%m') as month_key, SUM(o_totalPrice) as total")
            ->groupBy('month_key')->get()->keyBy('month_key');
        $trendLabels = [];
        $trendSales = [];
        for ($i = 0; $i < 12; $i++) {
            $cursor = $trendStart->copy()->addMonths($i);
            $trendLabels[] = $cursor->locale('ms')->translatedFormat('M y');
            $trendSales[] = (float) ($trendRows[$cursor->format('Y-m')]->total ?? 0);
        }

        $paymentCounts = DB::table('orders')->whereNotIn('o_status', ['cancelled'])->whereBetween('o_createdAt', [$from, $to])
            ->selectRaw('o_paymentStatus, COUNT(*) as total')->groupBy('o_paymentStatus')->pluck('total', 'o_paymentStatus');
        $statusCounts = DB::table('orders')->whereNotIn('o_status', ['cancelled'])
            ->selectRaw('o_status, COUNT(*) as total')->groupBy('o_status')->pluck('total', 'o_status');
        $charts = [
            'trendLabels' => $trendLabels,
            'trendSales' => $trendSales,
            'paymentLabels' => ['Dibayar penuh', 'Deposit dibayar', 'Belum bayar'],
            'paymentValues' => [(int) ($paymentCounts['fully_paid'] ?? 0), (int) ($paymentCounts['deposit_paid'] ?? 0), (int) ($paymentCounts['unpaid'] ?? 0)],
            'orderLabels' => ['Menunggu kain', 'Kain diterima', 'Dalam jahitan', 'Siap', 'Menunggu pengambilan', 'Selesai'],
            'orderValues' => [
                (int) ($statusCounts['awaiting_fabric_choice'] ?? 0) + (int) ($statusCounts['awaiting_fabric'] ?? 0),
                (int) ($statusCounts['fabric_received'] ?? 0),
                (int) ($statusCounts['in_progress'] ?? 0),
                (int) ($statusCounts['finished'] ?? 0),
                (int) ($statusCounts['awaiting_collection'] ?? 0),
                (int) ($statusCounts['completed'] ?? 0),
            ],
        ];
        return [$month, $summary, $daily, $services, $charts];
    }

    private function columnName(int $column): string
    {
        $name = '';
        while ($column > 0) { $remainder = ($column - 1) % 26; $name = chr(65 + $remainder) . $name; $column = intdiv($column - 1, 26); }
        return $name;
    }

    /* ---------------- Sejarah transaksi ---------------- */

    public function transactions(Request $request)
    {
        $this->onlyTailor();

        $status = $request->query('status', 'semua');
        if (!in_array($status, ['semua', 'pending', 'confirmed', 'rejected'], true)) {
            $status = 'semua';
        }

        $q = DB::table('payments as p')
            ->join('orders as o', 'o.order_id', '=', 'p.order_id')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->orderByDesc('p.p_paidAt')
            ->orderByDesc('p.payment_id')
            ->select('p.*', 'o.o_orderNumber', 'u.u_name');

        if ($status !== 'semua') {
            $q->where('p.p_status', $status);
        }

        $totals = DB::table('payments')
            ->selectRaw("COUNT(*) AS count,
                         COALESCE(SUM(CASE WHEN p_status = 'confirmed' THEN p_amountPaid ELSE 0 END), 0) AS received,
                         COALESCE(SUM(CASE WHEN p_status = 'pending' THEN 1 ELSE 0 END), 0) AS pending")
            ->first();

        return view('finance.transactions', [
            'payments' => $q->paginate(20)->withQueryString(),
            'totals'   => $totals,
            'status'   => $status,
        ]);
    }
}
