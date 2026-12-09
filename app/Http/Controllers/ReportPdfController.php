<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ReportFilterService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReportPdfController extends Controller
{
    public function __construct(
        private readonly ReportFilterService $reportService,
    ) {}

    public function export(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $report = $this->reportService->buildReportData($user, $request);

        $pdf = Pdf::loadView('pdf.laporan-bulanan', $report)
            ->setPaper('a4', 'portrait')
            ->setOption([
                'defaultFont' => 'DejaVu Sans',
                'isHtml5ParserEnabled' => true,
                // Nonaktifkan remote URL & eksekusi PHP di dalam HTML untuk mencegah SSRF/RCE
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'dpi' => 96,
            ]);

        if ($request->query('mode') === 'stream') {
            return $pdf->stream($report['filename']);
        }

        return $pdf->download($report['filename']);
    }
}