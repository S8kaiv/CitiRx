<?php

use App\Models\AssessmentSession;
use App\Models\Cohort;
use App\Models\User;
use Database\Seeders\TosSeeder;
use OpenSpout\Reader\XLSX\Reader;

it('forbids non-dean roles from exporting the dean student analysis report', function (string $role): void {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('dean.reports.student-analysis'))
        ->assertForbidden();
})->with(['student', 'faculty', 'admin']);

it('exports a 5-sheet excel student analysis report for the dean and respects cohort filtering', function (): void {
    $this->seed(TosSeeder::class);

    $dean = User::factory()->create(['role' => 'dean']);
    $cohortA = Cohort::query()->create(['cohort_name' => 'Batch Alpha', 'academic_year' => '2026-2027']);
    $cohortB = Cohort::query()->create(['cohort_name' => 'Batch Beta', 'academic_year' => '2026-2027']);

    $studentA = User::factory()->create([
        'role' => 'student',
        'student_id' => '22-QC00701',
        'first_name' => 'Maria',
        'last_name' => 'Santos',
        'cohort_id' => $cohortA->cohort_id,
        'is_diagnostic_completed' => true,
        'predicted_readiness_pct' => 42.5,
    ]);

    User::factory()->create([
        'role' => 'student',
        'student_id' => '22-QC00702',
        'first_name' => 'Carlos',
        'last_name' => 'Reyes',
        'cohort_id' => $cohortB->cohort_id,
        'is_diagnostic_completed' => true,
        'predicted_readiness_pct' => 81.0,
    ]);

    AssessmentSession::query()->create([
        'user_id' => $studentA->user_id,
        'session_type' => 'diagnostic',
        'research_phase' => 'pre_test',
        'target_length' => 60,
        'total_items' => 60,
        'correct_items' => 27,
        'started_at' => now()->subDays(3),
        'completed_at' => now()->subDays(3)->addMinutes(40),
    ]);

    $response = $this->actingAs($dean)
        ->get(route('dean.reports.student-analysis', ['cohort_id' => $cohortA->cohort_id]))
        ->assertOk();

    $filePath = $response->baseResponse->getFile()->getPathname();

    $reader = new Reader;
    $reader->open($filePath);

    $sheetNames = [];
    $rosterIds = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        $sheetNames[] = $sheet->getName();
        if ($sheet->getName() === 'Student Analysis Roster') {
            foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                if ($rowIndex > 1) {
                    $rosterIds[] = (string) ($row->toArray()[0] ?? '');
                }
            }
        }
    }

    $reader->close();

    expect($sheetNames)->toBe([
        'Executive Summary',
        'PhLE Subject Mastery',
        'Student Analysis Roster',
        'At-Risk Watchlist',
        'Sub-Topic Mastery',
    ])->and($rosterIds)->toBe(['22-QC00701']);
});

it('forbids non-faculty roles from exporting the faculty cohort student analysis report', function (string $role): void {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('faculty.reports.student-analysis'))
        ->assertForbidden();
})->with(['student', 'dean', 'admin']);

it('exports a 5-sheet excel report for faculty locked strictly to their assigned cohort', function (): void {
    $this->seed(TosSeeder::class);

    $cohortA = Cohort::query()->create(['cohort_name' => 'Batch Alpha', 'academic_year' => '2026-2027']);
    $cohortB = Cohort::query()->create(['cohort_name' => 'Batch Beta', 'academic_year' => '2026-2027']);

    $faculty = User::factory()->create([
        'role' => 'faculty',
        'cohort_id' => $cohortA->cohort_id,
    ]);

    User::factory()->create([
        'role' => 'student',
        'student_id' => '22-QC00801',
        'first_name' => 'Ana',
        'last_name' => 'Cruz',
        'cohort_id' => $cohortA->cohort_id,
        'is_diagnostic_completed' => true,
        'predicted_readiness_pct' => 64.0,
    ]);

    User::factory()->create([
        'role' => 'student',
        'student_id' => '22-QC00802',
        'first_name' => 'Marco',
        'last_name' => 'Lim',
        'cohort_id' => $cohortB->cohort_id,
        'is_diagnostic_completed' => true,
        'predicted_readiness_pct' => 88.0,
    ]);

    // Even if another cohort_id is passed in the query string, faculty stays locked to their own cohort
    $response = $this->actingAs($faculty)
        ->get(route('faculty.reports.student-analysis', ['cohort_id' => $cohortB->cohort_id]))
        ->assertOk();

    $filePath = $response->baseResponse->getFile()->getPathname();

    $reader = new Reader;
    $reader->open($filePath);

    $sheetNames = [];
    $rosterIds = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        $sheetNames[] = $sheet->getName();
        if ($sheet->getName() === 'Student Analysis Roster') {
            foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                if ($rowIndex > 1) {
                    $rosterIds[] = (string) ($row->toArray()[0] ?? '');
                }
            }
        }
    }

    $reader->close();

    expect($sheetNames)->toBe([
        'Executive Summary',
        'PhLE Subject Mastery',
        'Student Analysis Roster',
        'At-Risk Watchlist',
        'Sub-Topic Mastery',
    ])->and($rosterIds)->toBe(['22-QC00801']);
});

it('redirects unassigned faculty with an error when attempting to export', function (): void {
    $faculty = User::factory()->create([
        'role' => 'faculty',
        'cohort_id' => null,
    ]);

    $this->actingAs($faculty)
        ->get(route('faculty.reports.student-analysis'))
        ->assertRedirect(route('faculty.dashboard'))
        ->assertSessionHas('error');
});
