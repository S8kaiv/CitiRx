<?php

use App\Models\AdminAuditLog;
use App\Models\Cohort;
use App\Models\EnrolledStudent;
use App\Models\User;
use Illuminate\Http\UploadedFile;

it('allows the dean to upload, commit, and remove unclaimed roster entries and forbids faculty and students', function (): void {
    $cohort = Cohort::query()->create(['cohort_name' => 'Batch Alpha', 'academic_year' => '2026-2027']);
    $dean = User::factory()->create(['role' => 'dean']);
    $faculty = User::factory()->create(['role' => 'faculty', 'cohort_id' => $cohort->cohort_id]);
    $student = User::factory()->create(['role' => 'student', 'cohort_id' => $cohort->cohort_id]);

    $this->actingAs($faculty)->get(route('dean.roster.index'))->assertForbidden();
    $this->actingAs($student)->get(route('dean.roster.index'))->assertForbidden();

    $this->actingAs($dean)->get(route('dean.roster.index'))->assertOk()->assertSee('Official Student Roster');

    $csv = "student_id,first_name,middle_name,last_name,cohort_name\n26-QC12345,Maria,Santos,Reyes,Batch Alpha\n";
    $file = UploadedFile::fake()->createWithContent('roster.csv', $csv);

    $previewResponse = $this->actingAs($dean)
        ->post(route('dean.roster.preview'), ['file' => $file])
        ->assertRedirect();

    parse_str((string) parse_url((string) $previewResponse->headers->get('Location'), PHP_URL_QUERY), $query);
    expect($query['preview'] ?? null)->not->toBeNull();

    $this->actingAs($dean)
        ->post(route('dean.roster.commit'), ['preview_token' => $query['preview']])
        ->assertRedirect(route('dean.roster.index'))
        ->assertSessionHas('status');

    $entry = EnrolledStudent::query()->where('student_id', '26-QC12345')->sole();
    expect($entry->cohort_id)->toBe($cohort->cohort_id)
        ->and(AdminAuditLog::query()->where('admin_id', $dean->user_id)->exists())->toBeTrue();

    $this->actingAs($dean)
        ->delete(route('dean.roster.destroy', $entry))
        ->assertRedirect();

    expect(EnrolledStudent::query()->where('student_id', '26-QC12345')->exists())->toBeFalse();
});

test('deleting an unclaimed roster student records an admin audit log entry', function () {
    $dean = User::factory()->create(['role' => 'dean']);
    $entry = EnrolledStudent::query()->create([
        'student_id' => '22-QC00888',
        'first_name' => 'Maria',
        'last_name' => 'Santos',
    ]);

    $this
        ->actingAs($dean)
        ->delete(route('dean.roster.destroy', $entry))
        ->assertRedirect();

    $this->assertDatabaseMissing('enrolled_students', [
        'enrolled_student_id' => $entry->getKey(),
    ]);

    $this->assertDatabaseHas('admin_audit_logs', [
        'admin_id' => $dean->user_id,
        'action' => 'enrolled_students.deleted',
        'target_type' => EnrolledStudent::class,
        'target_id' => (string) $entry->getKey(),
    ]);
});
