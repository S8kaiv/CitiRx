<?php

use App\Models\Level;
use App\Models\User;
use App\Services\LevelService;
use Database\Seeders\TierAndLevelSeeder;

beforeEach(function () {
    $this->seed(TierAndLevelSeeder::class);
});

it('syncs the level from total XP', function () {
    $user = User::factory()->create([
        'total_xp' => 700,
        'current_level' => 1,
    ]);

    $notice = app(LevelService::class)
        ->sync($user);

    expect($user->fresh()->current_level)
        ->toBe(4)
        ->and($notice)
        ->toBe([
            'level_number' => 4,
            'previous_level' => 1,
            'tier_name' => 'Intermediate',
        ]);
});

it('initializes an empty level cache without a false notification', function () {
    $user = User::factory()->create([
        'total_xp' => 0,
        'current_level' => null,
    ]);

    $notice = app(LevelService::class)
        ->sync($user);

    expect($user->fresh()->current_level)
        ->toBe(1)
        ->and($notice)
        ->toBeNull();
});

it('repairs a downward mismatch without a false level-up notification', function () {
    $user = User::factory()->create([
        'total_xp' => 100,
        'current_level' => 4,
    ]);

    $notice = app(LevelService::class)
        ->sync($user);

    expect($user->fresh()->current_level)
        ->toBe(2)
        ->and($notice)
        ->toBeNull();
});

it('redirects to the profile and shows progress toward the next level', function () {
    $this->withoutVite();
    $user = User::factory()->create([
        'role' => 'student',
        'total_xp' => 200,
        'current_level' => 2,
    ]);

    $profileUrl = route('profile.edit', ['progress' => 1]);

    $this->actingAs($user)
        ->get(route('progress.index'))
        ->assertRedirect($profileUrl.'#level-progression');

    $this->get($profileUrl)
        ->assertOk()
        ->assertViewIs('profile.edit')
        ->assertViewHas(
            'currentLevel',
            fn (Level $level) => $level->level_number === 2
        )
        ->assertViewHas(
            'nextLevel',
            fn (Level $level) => $level->level_number === 3
        )
        ->assertViewHas('xpToNext', 50)
        ->assertViewHas(
            'progressPercent',
            fn ($value) => $value === 66.7
        );
});

it('handles the maximum level', function () {
    $user = User::factory()->create([
        'total_xp' => 12000,
        'current_level' => 9,
    ]);

    $progress = app(LevelService::class)
        ->progress($user);

    expect($user->fresh()->current_level)
        ->toBe(10)
        ->and($progress['currentLevel']->level_number)
        ->toBe(10)
        ->and($progress['nextLevel'])
        ->toBeNull()
        ->and($progress['xpToNext'])
        ->toBe(0)
        ->and($progress['progressPercent'])
        ->toBe(100.0);
});

it('does not notify when the cached level already matches the XP', function () {
    $user = User::factory()->create([
        'total_xp' => 100,
        'current_level' => 2,
    ]);

    $notice = app(LevelService::class)
        ->sync($user);

    expect($user->fresh()->current_level)
        ->toBe(2)
        ->and($notice)
        ->toBeNull();
});

it('protects the progress page from guests', function () {
    $this
        ->get(route('progress.index'))
        ->assertRedirect(route('login'));
});

it('uses the configured XP threshold for the next dashboard theme', function () {
    Level::query()
        ->where('level_number', 10)
        ->update([
            'min_xp' => 12000,
        ]);

    $user = User::factory()->create([
        'role' => 'student',
        'total_xp' => 6000,
        'current_level' => 8,
        'is_diagnostic_completed' => false,
    ]);

    $this
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('Next theme')
        ->assertSeeText('Solar Gold')
        ->assertSeeText('6,000 XP to unlock')
        ->assertSee('aria-label="Progress toward Solar Gold"', escape: false)
        ->assertSee('aria-valuemax="100"', escape: false)
        ->assertSee('aria-valuenow="25"', escape: false);
});
