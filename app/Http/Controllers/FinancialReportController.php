<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListFinancialReportsRequest;
use App\Models\User;
use App\Support\FinancialPeriod;
use App\Support\FinancialReportPresenter;
use App\Support\FinancialReportService;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialReportController extends Controller
{
    public function index(
        ListFinancialReportsRequest $request,
        FinancialReportService $reports,
        FinancialReportPresenter $presenter,
    ): View {
        $user = $request->user();
        $filters = $request->validated();
        $period = $this->period($user, $filters);
        $reportFilters = $this->reportFilters($filters);
        $report = $reports->report($user, $period, $reportFilters);
        $comparison = $reports->comparePeriods($user, $period, $reportFilters, currentReport: $report);
        $transferDetails = $presenter->formatTransferDetails($reports->transferDetails($user, $period, $reportFilters));

        return view('reports.index', [
            'report' => $report,
            'presentation' => $presenter->present($report, $comparison),
            'transferDetails' => $transferDetails,
            'accounts' => $user->accounts()->orderBy('name')->get(['id', 'name', 'currency']),
            'categories' => $user->categories()->orderBy('name')->get(['id', 'name', 'category_type']),
            'filters' => $filters,
            'period' => $period,
        ]);
    }

    public function export(
        ListFinancialReportsRequest $request,
        FinancialReportService $reports,
    ): StreamedResponse {
        $user = $request->user();
        $filters = $request->validated();
        $period = $this->period($user, $filters);

        return response()->streamDownload(function () use ($reports, $user, $period, $filters): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                throw new RuntimeException('Unable to open the CSV output stream.');
            }

            try {
                $reports->writeCsv($user, $period, $this->reportFilters($filters), $stream);
            } finally {
                fclose($stream);
            }
        }, 'financial-report-'.$period->startDate.'-to-'.$period->endDate.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function period(User $user, array $filters): FinancialPeriod
    {
        if (($filters['start_date'] ?? null) === null) {
            return FinancialPeriod::currentMonthToDate($user);
        }

        return FinancialPeriod::fromDates($user, $filters['start_date'], $filters['end_date']);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{account_id?: int|string|null, category_id?: int|string|null, transaction_type?: string|null, currency?: string|null}
     */
    private function reportFilters(array $filters): array
    {
        return array_intersect_key($filters, array_flip(['account_id', 'category_id', 'transaction_type', 'currency']));
    }
}
