<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnostic_makeups', function (Blueprint $table) {
            $table->foreignUuid('student_id')->primary()->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignUuid('granted_by')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->foreignUuid('session_id')->nullable()->constrained('assessment_sessions', 'session_id')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnostic_makeups');
    }
};
