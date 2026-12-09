<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrolled_students', function (Blueprint $table): void {
            $table->uuid('enrolled_student_id')->primary();
            $table->string('student_id', 50)->unique();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100);
            $table->foreignUuid('cohort_id')
                ->nullable()
                ->constrained('cohorts', 'cohort_id')
                ->nullOnDelete();
            $table->foreignUuid('claimed_by_user_id')
                ->nullable()
                ->unique()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->timestamp('claimed_at')->nullable();
            $table->foreignUuid('uploaded_by')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrolled_students');
    }
};
