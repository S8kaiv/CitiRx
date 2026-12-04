<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ResearchAnalyticsExcelExporter;
use App\Services\ResearchAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ResearchAnalyticsController extends Controller
{
    public function __construct(
        protected ResearchAnalyticsService $analytics,
        protected ResearchAnalyticsExcelExporter $exporter,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'dean'], true), 403);

        return view('admin.research-analytics.index', [
            'report' => $this->analytics->fullReport(),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'dean'], true), 403);

        $report = $this->analytics->fullReport();
        $path = $this->exporter->createTempWorkbook($report);

        return response()
            ->download(
                $path,
                'citirx-research-analytics-'.now()->format('Ymd-His').'.xlsx',
                [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'no-store, private',
                ],
            )
            ->deleteFileAfterSend(true);
    }
}
