<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFacultyInterventionRequest;
use App\Models\FacultyIntervention;
use App\Services\FacultyDashboardService;
use App\Services\FacultyInterventionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FacultyInterventionController extends Controller
{
    public function __construct(
        protected FacultyDashboardService $dashboard,
        protected FacultyInterventionService $interventions,
    ) {}

    public function index(
        Request $request,
    ): View|RedirectResponse {
        $faculty = $request->user();

        $validated = $request->validate([
            'status' => ['nullable', 'in:open,completed,all'],
            'type' => ['nullable', Rule::in(array_keys(FacultyIntervention::TYPE_LABELS))],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        if (
            $this->dashboard->cohortFor(
                $faculty,
            ) === null
        ) {
            return redirect()
                ->route(
                    'faculty.dashboard',
                )
                ->with(
                    'error',
                    'Your faculty account is not assigned to a cohort.',
                );
        }

        $status = $validated['status'] ?? 'open';
        $type = $validated['type'] ?? '';
        $search = trim((string) ($validated['search'] ?? ''));

        return view(
            'faculty.interventions',
            [
                'interventions' => $this->dashboard
                    ->paginatedInterventions(
                        $faculty,
                        status: $status,
                        search: $search !== '' ? $search : null,
                        type: $type !== '' ? $type : null,
                    ),
                'counts' => $this->dashboard->interventionCounts($faculty),
                'statusFilter' => $status,
                'typeFilter' => $type,
                'search' => $search,
                'interventionTypes' => FacultyIntervention::TYPE_LABELS,
            ],
        );
    }

    public function store(
        StoreFacultyInterventionRequest $request,
    ): RedirectResponse {
        $this->interventions->assign(
            $request->user(),
            $request->validated(),
        );

        return redirect()
            ->route(
                'faculty.dashboard',
            )
            ->with(
                'status',
                'Intervention assigned.',
            );
    }

    public function complete(
        Request $request,
        string $intervention,
    ): RedirectResponse {
        $completed =
            $this->interventions->complete(
                $request->user(),
                $intervention,
            );

        return redirect()
            ->route(
                'faculty.interventions.index',
            )
            ->with(
                'status',
                $completed
                    ? 'Intervention marked complete.'
                    : 'Intervention was already completed.',
            );
    }
}
