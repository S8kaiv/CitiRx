<?php

use App\Models\EnrolledStudent;
use App\Models\StudentNameRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('student name changes create a pending request while email updates immediately', function () {
    $user = User::factory()->create();

    $officialNames = $user->only(['first_name', 'middle_name', 'last_name']);

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'first_name' => 'Test',
            'middle_name' => 'Middle',
            'last_name' => 'Student',
            'email' => 'test.student@gmail.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    expect($user->only(['first_name', 'middle_name', 'last_name']))->toBe($officialNames);
    $nameRequest = StudentNameRequest::query()->where('user_id', $user->user_id)->sole();
    expect($nameRequest->status)->toBe('pending')
        ->and($nameRequest->original_names)->toEqual($officialNames)
        ->and($nameRequest->requested_names)->toEqual([
            'first_name' => 'Test', 'middle_name' => 'Middle', 'last_name' => 'Student',
        ]);

    expect($user->email)
        ->toBe('test.student@gmail.com');

    /*
     * Changing the email should require
     * verification again.
     */
    expect($user->email_verified_at)
        ->toBeNull();
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $originalVerifiedAt =
        $user->email_verified_at;

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'first_name' => $user->first_name,
            'middle_name' => $user->middle_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    expect($user->email_verified_at)
        ->not->toBeNull();

    expect(
        $user->email_verified_at->timestamp
    )->toBe(
        $originalVerifiedAt->timestamp
    );
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'));

    $this->assertGuest();

    /*
     * CitiRx uses SoftDeletes.
     *
     * The record remains but deleted_at
     * must now contain a timestamp.
     */
    $this->assertSoftDeleted(
        'users',
        [
            'user_id' => $user->user_id,
        ]
    );

    expect(
        $user->fresh()->deleted_at
    )->not->toBeNull();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn(
            'userDeletion',
            ['password']
        )
        ->assertRedirect('/profile');

    expect(
        $user->fresh()->deleted_at
    )->toBeNull();
});

test('email can be reused after account deletion', function () {
    $email = 'reusable.account@gmail.com';

    $user = User::factory()->create([
        'email' => $email,
    ]);

    $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'));

    $this->assertGuest();

    EnrolledStudent::query()->create([
        'student_id' => '22-QC00999',
        'first_name' => 'New',
        'last_name' => 'Student',
    ]);

    $response = $this->post('/register', [
        'first_name' => 'New',
        'middle_name' => null,
        'last_name' => 'Student',
        'email' => $email,
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
        'student_id' => '22-QC00999',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('verification.notice', absolute: false));

    $this->assertAuthenticated();

    $this->assertDatabaseHas('users', [
        'email' => $email,
        'email_verified_at' => null,
        'deleted_at' => null,
    ]);
});

test('profile accurately describes account soft deletion as deactivation', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Deactivate Account')
        ->assertSee('may retain assessment, research, and audit records')
        ->assertDontSee('all of its resources and data will be permanently deleted');
});

test('profile update rejects disposable or blocked email domains', function () {
    $user = User::factory()->create([
        'email' => 'valid.student@gmail.com',
    ]);

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->patch('/profile', [
            'first_name' => $user->first_name,
            'middle_name' => $user->middle_name,
            'last_name' => $user->last_name,
            'email' => 'burner@mailinator.com',
        ]);

    $response
        ->assertSessionHasErrors('email')
        ->assertRedirect('/profile');

    expect($user->fresh()->email)->toBe('valid.student@gmail.com');
});

test('existing demo or legacy email can remain unchanged during profile update', function () {
    $user = User::factory()->create([
        'role' => 'admin',
        'email' => 'demo-admin@citirx.test',
    ]);

    $this
        ->actingAs($user)
        ->patch('/profile', [
            'first_name' => 'Updated',
            'middle_name' => null,
            'last_name' => 'Admin',
            'email' => 'demo-admin@citirx.test',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    expect($user->fresh()->first_name)->toBe('Updated');
});
