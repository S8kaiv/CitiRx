<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('survey_responses');
        Schema::dropIfExists('survey_items');
        Schema::dropIfExists('iso_survey_evaluations');
        Schema::dropIfExists('pvp_matches');
    }

    public function down(): void
    {
        // Unused PvP and ISO survey tables intentionally removed from active scope.
    }
};
