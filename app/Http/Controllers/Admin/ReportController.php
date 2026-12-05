<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ReportExport;
use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);
        $channels = $this->reports->channelTotals($from, $to);
        $profit = $this->reports->build('profit', $from, $to);
        $daily = $this->reports->dailyRevenue($from, $to);

        return view('reports.index', [
            'reportTypes' => ReportService::REPORTS,
            'channels' => $channels,
            'profit' => $profit,
            'daily' => $daily,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function show(Request $request, string $type)
    {
        abort_unless(array_key_exists($type, ReportService::REPORTS), 404);
        [$from, $to] = $this->range($request);

        return view('reports.show', [
            'type' => $type,
            'report' => $this->reports->build($type, $from, $to),
            'reportTypes' => ReportService::REPORTS,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function export(Request $request, string $type, string $format)
    {
        abort_unless(array_key_exists($type, ReportService::REPORTS), 404);
        [$from, $to] = $this->range($request);
        $report = $this->reports->build($type, $from, $to);
        $name = str($report['title'])->slug().'-'.$from->format('Ymd').'-'.$to->format('Ymd');

        if ($format === 'xlsx') {
            return Excel::download(new ReportExport($report), $name.'.xlsx');
        }

        abort_unless($format === 'pdf', 404);

        return Pdf::loadView('reports.pdf', compact('report', 'from', 'to'))
            ->setPaper('a4', count($report['headings']) > 5 ? 'landscape' : 'portrait')
            ->download($name.'.pdf');
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(Request $request): array
    {
        $from = $request->from ? Carbon::parse($request->from) : now()->startOfMonth();
        $to = $request->to ? Carbon::parse($request->to) : now();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from->startOfDay(), $to->startOfDay()];
    }
}
