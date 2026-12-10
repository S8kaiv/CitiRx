<?php

namespace App\Http\Controllers;

use App\Models\Cohort;
use App\Models\TosDomain;
use App\Services\ItemAnalysisExcelExporter;
use App\Services\ItemAnalysisService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ItemAnalysisController extends Controller
{
    public function index(Request $request, ItemAnalysisService $service): View
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['faculty', 'dean'], true), 403);

        $isFaculty = $user->role === 'faculty';
        $filters = $this->validatedFilters($request, $isFaculty);

        $analysis = ($isFaculty && $filters['cohort_id'] === null)
            ? $service->analyze(['source' => $filters['source'], 'cohort_id' => '00000000-0000-0000-0000-000000000000'])
            : $service->analyze($filters);

        // Manual pagination (10 items/page) over analyzed collection
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 10;
        $allItems = $analysis['items'];
        $paginator = new LengthAwarePaginator(
            $allItems->forPage($page, $perPage)->values(),
            $allItems->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('item-analysis.index', [
            'isFaculty' => $isFaculty,
            'routePrefix' => $isFaculty ? 'faculty' : 'dean',
            'unassignedFaculty' => $isFaculty && $user->cohort_id === null,
            'analysis' => $analysis,
            'items' => $paginator,
            'filters' => $filters,
            'sources' => ItemAnalysisService::SOURCES,
            'domains' => TosDomain::query()->orderBy('domain_number')->get(['domain_id', 'domain_number', 'domain_name']),
            'cohorts' => $isFaculty ? collect() : Cohort::query()->orderBy('cohort_name')->get(['cohort_id', 'cohort_name', 'academic_year']),
        ]);
    }

    public function export(
        Request $request,
        ItemAnalysisService $service,
        ItemAnalysisExcelExporter $exporter,
    ): BinaryFileResponse {
        $user = $request->user();
        abort_unless(in_array($user->role, ['faculty', 'dean'], true), 403);

        $isFaculty = $user->role === 'faculty';
        abort_if($isFaculty && $user->cohort_id === null, 403, 'You must be assigned to a cohort to export item analysis.');

        $filters = $this->validatedFilters($request, $isFaculty);
        $analysis = $service->analyze($filters);

        $path = $exporter->createTempWorkbook($user, $analysis);
        $slug = Str::slug($analysis['source_label'].'_'.$analysis['scope_label'], '_');
        $date = now('Asia/Manila')->format('Y-m-d');

        return response()
            ->download($path, "CitiRx_Item_Analysis_{$slug}_{$date}.xlsx")
            ->deleteFileAfterSend(true);
    }

    /**
     * @return array{source: string, cohort_id: ?string, domain_id: ?int, status: string, sort: string}
     */
    private function validatedFilters(Request $request, bool $isFaculty): array
    {
        $validated = $request->validate([
            'source' => ['nullable', 'in:diagnostic,mock_board,practice'],
            'cohort_id' => ['nullable', 'uuid', 'exists:cohorts,cohort_id'],
            'domain_id' => ['nullable', 'integer', 'exists:tos_domains,domain_id'],
            'status' => ['nullable', 'in:all,flagged,difficult,optimal,easy'],
            'sort' => ['nullable', 'in:hardest,lowest_d,most_attempted,position'],
        ]);

        return [
            'source' => $validated['source'] ?? 'diagnostic',
            'cohort_id' => $isFaculty ? $request->user()->cohort_id : ($validated['cohort_id'] ?? null),
            'domain_id' => isset($validated['domain_id']) ? (int) $validated['domain_id'] : null,
            'status' => $validated['status'] ?? 'all',
            'sort' => $validated['sort'] ?? 'hardest',
        ];
    }
}
