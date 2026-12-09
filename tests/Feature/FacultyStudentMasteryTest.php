<?php

use App\Models\AssessmentSession;
use App\Models\Cohort;
use App\Models\TosCompetency;
use App\Models\User;
use App\Models\UserKnowledgeState;
use Database\Seeders\TosSeeder;

it('shows individual readiness, sub-topic mastery, and exam history to assigned cohort faculty without dean controls', function (): void {
    $this->seed(TosSeeder::class);

    $cohort = Cohort::query()->create(['cohort_name' => 'Batch Alpha', 'academic_year' => '2026-2027']);
    $faculty = User::factory()->create(['role' => 'faculty', 'cohort_id' => $cohort->cohort_id]);
    $student = User::factory()->create([
        'role' => 'student',
        'cohort_id' => $cohort->cohort_id,
        'student_id' => '26-QC10001',
        'is_diagnostic_completed' => true,
        'predicted_readiness_pct' => 62.5,
    ]);

    foreach (TosCompetency::query()->get() as $competency) {
        UserKnowledgeState::query()->create([
            'user_id' => $student->user_id,
            'competency_id' => $competency->competency_id,
            'current_mastery_p_l' => 0.45,
            'total_attempts' => 5,
            'total_correct' => 2,
        ]);
    }

    AssessmentSession::query()->create([
        'user_id' => $student->user_id,
        'session_type' => 'diagnostic',
        'research_phase' => 'pre_test',
        'target_length' => 60,
        'total_items' => 60,
        'correct_items' => 36,
        'started_at' => now()->subDays(2),
        'completed_at' => now()->subDays(2)->addMinutes(40),
    ]);

    $firstCompetency = TosCompetency::query()->orderBy('order_index')->firstOrFail();

    $this->actingAs($faculty)
        ->get(route('faculty.students.show', $student))
        ->assertOk()
        ->assertSee($student->fullName())
        ->assertSee('26-QC10001')
        ->assertSee('36/60')
        ->assertSee($firstCompetency->title)
        ->assertSee('Send Support')
        ->assertDontSee('Edit official name')
        ->assertDontSee('diagnostic-makeup');
});

it('forbids faculty from viewing students outside their cohort or non-students', function (): void {
    $cohortA = Cohort::query()->create(['cohort_name' => 'Batch Alpha', 'academic_year' => '2026-2027']);
    $cohortB = Cohort::query()->create(['cohort_name' => 'Batch Beta', 'academic_year' => '2026-2027']);

    $facultyA = User::factory()->create(['role' => 'faculty', 'cohort_id' => $cohortA->cohort_id]);
    $unassignedFaculty = User::factory()->create(['role' => 'faculty', 'cohort_id' => null]);

    $studentB = User::factory()->create(['role' => 'student', 'cohort_id' => $cohortB->cohort_id]);
    $unassignedStudent = User::factory()->create(['role' => 'student', 'cohort_id' => null]);
    $otherFaculty = User::factory()->create(['role' => 'faculty', 'cohort_id' => $cohortA->cohort_id]);

    $this->actingAs($facultyA)->get(route('faculty.students.show', $studentB))->assertForbidden();
    $this->actingAs($facultyA)->get(route('faculty.students.show', $unassignedStudent))->assertForbidden();
    $this->actingAs($facultyA)->get(route('faculty.students.show', $otherFaculty))->assertForbidden();
    $this->actingAs($unassignedFaculty)->get(route('faculty.students.show', $studentB))->assertForbidden();
});
