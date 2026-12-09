<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('pilot_controls');
    }

    public function down(): void
    {
        // Pilot control workflow intentionally removed in favor of cohort-level post-test guardrails.
    }
};
