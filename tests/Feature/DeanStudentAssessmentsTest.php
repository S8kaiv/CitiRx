<?php

use App\Models\Question;
use App\Models\User;
use Database\Seeders\ResearchQuestionSeeder;
use Database\Seeders\TosSeeder;

it('shows the dean recorded exam scores and distinguishes incomplete submissions from timeouts', function (): void {
    $this->withoutVite();
    $this->seed([TosSeeder::class, ResearchQuestionSeeder::class]);

    $student = User::factory()->create(['role' => 'student']);
    $timedOut = User::factory()->create(['role' => 'student']);
    $finished = User::factory()->create(['role' => 'student']);
    $inProgress = User::factory()->create(['role' => 'student']);
    $dean = User::factory()->create(['role' => 'dean']);

    $student->assessmentSessions()->create([
        'session_type' => 'diagnostic',
        'research_phase' => 'pre_test',
        'total_items' => 60,
        'correct_items' => 54,
        'completed_at' => now(),
    ]);

    $questions = Question::query()->where('research_form', Question::FORM_POST_TEST_B)
        ->with('choices')->orderBy('form_position')->limit(2)->get();

    foreach ([
        [$student, 'manual', 1],
        [$timedOut, 'expired', 1],
        [$finished, 'manual', 2],
        [$inProgress, null, 0],
    ] as [$owner, $reason, $answered]) {
        $attempt = $owner->assessmentSessions()->create([
            'session_type' => 'mock_board',
            'research_phase' => 'post_test',
            'total_items' => 2,
            'correct_items' => $answered,
            'completed_at' => $reason === null ? null : now(),
            'submission_reason' => $reason,
        ]);

        foreach ($questions as $index => $question) {
            $choice = $index < $answered ? $question->choices->firstWhere('is_correct', true) : null;

            $attempt->responses()->create([
                'question_id' => $question->question_id,
                'selected_choice_id' => $choice?->choice_id,
                'item_position' => $index + 1,
                'is_correct' => $choice === null ? null : true,
            ]);
        }
    }

    $this->actingAs($dean)->get(route('dean.students.index', ['view' => 'students']))->assertOk()
        ->assertSeeText('54/60')->assertSeeText('Submitted incomplete')
        ->assertSeeText('50.00%')->assertSeeText('1 of 2 answered')
        ->assertSeeText('Timed out')->assertSeeText('2/2')
        ->assertSeeText('In progress')->assertSeeText('Not started');

    $this->actingAs($student)->get(route('dean.dashboard'))->assertForbidden();
});
