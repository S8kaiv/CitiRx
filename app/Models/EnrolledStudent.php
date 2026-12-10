<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnrolledStudent extends Model
{
    use HasUuids;

    protected $table = 'enrolled_students';

    protected $primaryKey = 'enrolled_student_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'student_id',
        'first_name',
        'middle_name',
        'last_name',
        'cohort_id',
        'claimed_by_user_id',
        'claimed_at',
        'uploaded_by',
    ];

    protected $casts = [
        'claimed_at' => 'datetime',
    ];

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class, 'cohort_id', 'cohort_id');
    }

    public function claimedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by_user_id', 'user_id')->withTrashed();
    }

    public function isClaimed(): bool
    {
        return $this->claimed_at !== null || $this->claimed_by_user_id !== null;
    }

    public function fullName(): string
    {
        return collect([$this->first_name, $this->middle_name, $this->last_name])
            ->filter(fn (?string $part): bool => filled($part))
            ->implode(' ');
    }

    public function matchesIdentity(string $firstName, string $lastName): bool
    {
        return self::normalizeNameForMatch($this->first_name) === self::normalizeNameForMatch($firstName)
            && self::normalizeNameForMatch($this->last_name) === self::normalizeNameForMatch($lastName);
    }

    private static function normalizeNameForMatch(string $value): string
    {
        $clean = str_replace('.', '', $value);
        $clean = preg_replace('/\s+/u', ' ', trim($clean)) ?? trim($clean);

        return mb_strtolower($clean);
    }
}
