<?php

use App\Models\EnrolledStudent;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('registration screen can be rendered', function () {
    $this
        ->get(
            route('register'),
        )
        ->assertOk();
});

test('new students receive a verification email upon registration', function () {
    Notification::fake();

    EnrolledStudent::query()->create([
        'student_id' => '22-QC00101',
        'first_name' => 'Test',
        'last_name' => 'Student',
    ]);

    $response = $this->post(route('register'), [
        'first_name' => 'Test',
        'middle_name' => null,
        'last_name' => 'Student',
        'email' => 'citirx.registration@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
        'student_id' => '22-QC00101',
    ]);

    $user = User::query()
        ->where('email', 'citirx.registration@gmail.com')
        ->firstOrFail();

    $this->assertAuthenticatedAs($user);
    expect($user->email_verified_at)->toBeNull();
    $response->assertRedirect(route('verification.notice'));

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('registration form uses the required name fields', function () {
    $this
        ->get(
            route('register'),
        )
        ->assertOk()
        ->assertSee(
            'name="first_name"',
            false,
        )
        ->assertSee(
            'name="middle_name"',
            false,
        )
        ->assertSee(
            'name="last_name"',
            false,
        )
        ->assertSee(
            'name="student_id"',
            false,
        );
});

test('registration normalizes names and email', function () {
    Notification::fake();

    EnrolledStudent::query()->create([
        'student_id' => '22-QC00102',
        'first_name' => 'Test',
        'middle_name' => 'Sample',
        'last_name' => 'Student',
    ]);

    $this
        ->post(
            route('register'),
            [
                'first_name' => '  Test  ',
                'middle_name' => '  Sample  ',
                'last_name' => '  Student  ',
                'email' => '  CitiRx.Student@GMAIL.COM  ',
                'password' => 'password',
                'password_confirmation' => 'password',
                'terms' => '1',
                'student_id' => '22-QC00102',
            ],
        )
        ->assertRedirect(
            route('verification.notice'),
        );

    $this->assertDatabaseHas(
        'users',
        [
            'first_name' => 'Test',
            'middle_name' => 'Sample',
            'last_name' => 'Student',
            'email' => 'citirx.student@gmail.com',
            'student_id' => '22-QC00102',
        ],
    );
});

test(
    'registration rejects disposable and reserved email domains',
    function (string $email): void {
        $this
            ->post(
                route('register'),
                [
                    'first_name' => 'Temporary',
                    'middle_name' => null,
                    'last_name' => 'Account',
                    'email' => $email,
                    'password' => 'password',
                    'password_confirmation' => 'password',
                ],
            )
            ->assertSessionHasErrors(
                'email',
            );

        $this->assertGuest();

        $this->assertDatabaseMissing(
            'users',
            [
                'email' => mb_strtolower(
                    trim($email),
                ),
            ],
        );
    },
)->with([
    'disposable domain' => 'student@mailinator.com',

    'disposable subdomain' => 'student@inbox.mailinator.com',

    'reserved domain' => 'student@example.com',
]);

test('registration rejects malformed email addresses', function () {
    $this
        ->post(
            route('register'),
            [
                'first_name' => 'Invalid',
                'middle_name' => null,
                'last_name' => 'Address',
                'email' => 'not-an-email',
                'password' => 'password',
                'password_confirmation' => 'password',
            ],
        )
        ->assertSessionHasErrors(
            'email',
        );

    $this->assertGuest();
});

test('strict allowlist rejects domains that are not approved', function () {
    config()->set(
        'registration.allowed_email_domains',
        [
            'gmail.com',
        ],
    );

    $this
        ->post(
            route('register'),
            [
                'first_name' => 'Unapproved',
                'middle_name' => null,
                'last_name' => 'Domain',
                'email' => 'student@yahoo.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ],
        )
        ->assertSessionHasErrors(
            'email',
        );

    $this->assertGuest();
});

test('registration requires accepting the terms of service and privacy policy', function () {
    $this->post(route('register'), [
        'first_name' => 'Test',
        'middle_name' => null,
        'last_name' => 'Student',
        'email' => 'citirx.noterms@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'student_id' => '22-QC00101',
    ])->assertSessionHasErrors('terms');

    $this->assertGuest();
});

test('registration rejects numbers in name fields', function () {
    $this->post(route('register'), [
        'student_id' => '22-QC00201',
        'first_name' => 'Juan123',
        'middle_name' => 'Santos2',
        'last_name' => 'Dela Cruz 9',
        'email' => 'juan.digits@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
    ])->assertSessionHasErrors(['first_name', 'middle_name', 'last_name']);

    $this->assertGuest();
});

test('registration requires valid YY-QCNNNNN student number and prevents duplicate student accounts', function () {
    $this->post(route('register'), [
        'student_id' => '2022-001',
        'first_name' => 'Juan',
        'middle_name' => null,
        'last_name' => 'Dela Cruz',
        'email' => 'bad.id@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
    ])->assertSessionHasErrors('student_id');

    User::factory()->create(['student_id' => '22-QC00301']);

    $this->post(route('register'), [
        'student_id' => '22-qc00301',
        'first_name' => 'Juan',
        'middle_name' => null,
        'last_name' => 'Dela Cruz',
        'email' => 'second.email@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
    ])->assertSessionHasErrors('student_id');
});

test('two students with the same last name can register with their own official student numbers', function () {
    Notification::fake();

    EnrolledStudent::query()->create([
        'student_id' => '22-QC00501',
        'first_name' => 'Maria',
        'last_name' => 'Santos',
    ]);

    EnrolledStudent::query()->create([
        'student_id' => '22-QC00502',
        'first_name' => 'Juan',
        'last_name' => 'Santos',
    ]);

    $this->post(route('register'), [
        'student_id' => '22-QC00501',
        'first_name' => 'Maria',
        'middle_name' => null,
        'last_name' => 'Santos',
        'email' => 'maria.santos@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
    ])->assertRedirect(route('verification.notice'));

    $this->post('/logout');

    $this->post(route('register'), [
        'student_id' => '22-QC00502',
        'first_name' => 'Juan',
        'middle_name' => null,
        'last_name' => 'Santos',
        'email' => 'juan.santos@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
    ])->assertRedirect(route('verification.notice'));

    expect(EnrolledStudent::query()->where('student_id', '22-QC00501')->firstOrFail()->isClaimed())->toBeTrue()
        ->and(EnrolledStudent::query()->where('student_id', '22-QC00502')->firstOrFail()->isClaimed())->toBeTrue();
});

test('registration rejects unlisted student numbers and mismatched names', function () {
    EnrolledStudent::query()->create([
        'student_id' => '22-QC00601',
        'first_name' => 'Maria',
        'last_name' => 'Santos',
    ]);

    // Unlisted student number
    $this->post(route('register'), [
        'student_id' => '22-QC99999',
        'first_name' => 'Fake',
        'middle_name' => null,
        'last_name' => 'Student',
        'email' => 'fake.student@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
    ])->assertSessionHasErrors('student_id');

    // Real student number, wrong first name
    $this->post(route('register'), [
        'student_id' => '22-QC00601',
        'first_name' => 'Juan',
        'middle_name' => null,
        'last_name' => 'Santos',
        'email' => 'wrong.person@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
    ])->assertSessionHasErrors('last_name');

    $this->assertGuest();
});
