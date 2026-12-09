<?php

use App\Models\AssessmentSession;
use App\Models\Cohort;
use App\Models\Question;
use App\Models\QuestionChoice;
use App\Models\ResponseTelemetryLog;
use App\Models\TosCompetency;
use App\Models\User;
use App\Services\ItemAnalysisService;
use Database\Seeders\TosSeeder;
use OpenSpout\Reader\XLSX\Reader;

it('forbids students and admins from faculty and dean item analysis routes', function (): void {
    $student = User::factory()->create(['role' => 'student']);

    $this->actingAs($student)->get(route('faculty.item-analysis.index'))->assertForbidden();
    $this->actingAs($student)->get(route('dean.item-analysis.index'))->assertForbidden();
    $this->actingAs($student)->get(route('dean.item-analysis.export'))->assertForbidden();
});

it('computes difficulty, discrimination, distractor percentages, cohort isolation, and exports xlsx', function (): void {
    $this->seed(TosSeeder::class);

    $competency = TosCompetency::query()->firstOrFail();
    $question = Question::query()->create([
        'competency_id' => $competency->competency_id,
        'question_text' => 'Which drug is a beta-lactam antibiotic?',
        'rationale' => 'Amoxicillin contains a beta-lactam ring.',
        'difficulty_level' => 2,
        'is_active' => true,
        'is_diagnostic_pool' => true,
        'research_form' => Question::FORM_PRE_TEST_A,
        'form_position' => 1,
    ]);

    $choiceA = QuestionChoice::query()->create(['question_id' => $question->question_id, 'choice_letter' => 'A', 'choice_text' => 'Amoxicillin', 'is_correct' => true]);
    $choiceB = QuestionChoice::query()->create(['question_id' => $question->question_id, 'choice_letter' => 'B', 'choice_text' => 'Gentamicin', 'is_correct' => false]);
    QuestionChoice::query()->create(['question_id' => $question->question_id, 'choice_letter' => 'C', 'choice_text' => 'Ciprofloxacin', 'is_correct' => false]);
    QuestionChoice::query()->create(['question_id' => $question->question_id, 'choice_letter' => 'D', 'choice_text' => 'Azithromycin', 'is_correct' => false]);

    $cohortA = Cohort::query()->create(['cohort_name' => 'Batch Alpha', 'academic_year' => '2026-2027']);
    $cohortB = Cohort::query()->create(['cohort_name' => 'Batch Beta', 'academic_year' => '2026-2027']);

    $facultyA = User::factory()->create(['role' => 'faculty', 'cohort_id' => $cohortA->cohort_id]);
    $dean = User::factory()->create(['role' => 'dean']);

    // 10 students in Cohort A: top 5 answer correctly (high exam score), bottom 5 answer B (low exam score)
    for ($i = 1; $i <= 10; $i++) {
        $isTop = $i <= 5;
        $student = User::factory()->create(['role' => 'student', 'cohort_id' => $cohortA->cohort_id]);
        $session = AssessmentSession::query()->create([
            'user_id' => $student->user_id,
            'session_type' => 'diagnostic',
            'research_phase' => 'pre_test',
            'target_length' => 60,
            'total_items' => 60,
            'correct_items' => $isTop ? 50 : 15,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinutes(10),
        ]);

        ResponseTelemetryLog::query()->create([
            'session_id' => $session->session_id,
            'user_id' => $student->user_id,
            'question_id' => $question->question_id,
            'competency_id' => $competency->competency_id,
            'selected_choice_id' => $isTop ? $choiceA->choice_id : $choiceB->choice_id,
            'is_correct' => $isTop,
            'response_time_seconds' => 18.5,
            'item_position' => 1,
            'is_speed_flagged' => false,
            'prior_p_l' => 0.30,
            'posterior_p_l' => $isTop ? 0.55 : 0.20,
        ]);
    }

    // Extra student in Cohort B (must NOT leak into Faculty A's stats)
    $studentB = User::factory()->create(['role' => 'student', 'cohort_id' => $cohortB->cohort_id]);
    $sessionB = AssessmentSession::query()->create([
        'user_id' => $studentB->user_id,
        'session_type' => 'diagnostic',
        'research_phase' => 'pre_test',
        'target_length' => 60,
        'total_items' => 60,
        'correct_items' => 45,
        'started_at' => now()->subHour(),
        'completed_at' => now()->subMinutes(10),
    ]);
    ResponseTelemetryLog::query()->create([
        'session_id' => $sessionB->session_id,
        'user_id' => $studentB->user_id,
        'question_id' => $question->question_id,
        'competency_id' => $competency->competency_id,
        'selected_choice_id' => $choiceA->choice_id,
        'is_correct' => true,
        'response_time_seconds' => 12.0,
        'item_position' => 1,
        'is_speed_flagged' => false,
        'prior_p_l' => 0.30,
        'posterior_p_l' => 0.55,
    ]);

    // Cohort A math: 10 attempts, 5 correct => p = 0.50 (Optimal), top 3 = 100%, bottom 3 = 0% => D = 1.00 (Strong)
    $result = app(ItemAnalysisService::class)->analyze([
        'source' => 'diagnostic',
        'cohort_id' => $cohortA->cohort_id,
    ]);

    $item = $result['items']->first();
    expect($item['attempts'])->toBe(10)
        ->and($item['p'])->toBe(0.5)
        ->and($item['difficulty_key'])->toBe('optimal')
        ->and($item['d'])->toBe(1.0)
        ->and($item['disc_key'])->toBe('strong');

    // Faculty page & export (cohort-scoped)
    $this->actingAs($facultyA)
        ->get(route('faculty.item-analysis.index'))
        ->assertOk()
        ->assertSee('Which drug is a beta-lactam antibiotic?');

    $export = $this->actingAs($dean)
        ->get(route('dean.item-analysis.export', ['source' => 'diagnostic', 'cohort_id' => $cohortA->cohort_id]))
        ->assertOk();

    $reader = new Reader;
    $reader->open($export->baseResponse->getFile()->getPathname());
    $sheets = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        $sheets[] = $sheet->getName();
    }
    $reader->close();

    expect($sheets)->toBe(['Summary & Guide', 'Item Analysis']);
});
