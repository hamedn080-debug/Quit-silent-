<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pulse_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('week_number');
            $table->unsignedTinyInteger('energy');            // 5 = best
            $table->unsignedTinyInteger('workload');          // 5 = WORST. See App\Support\PulseScore
            $table->unsignedTinyInteger('communication');     // 5 = best
            $table->unsignedTinyInteger('feeling');           // 5 = best
            $table->dateTime('submitted_at');

            // One answer per week, even when the button is pressed twice at the same moment.
            $table->unique(['participant_id', 'week_number']);
            $table->index('week_number');
        });
        DB::statement('ALTER TABLE pulse_responses ADD CONSTRAINT pulse_responses_values_check CHECK (
            week_number BETWEEN 1 AND 12 AND energy BETWEEN 1 AND 5 AND workload BETWEEN 1 AND 5
            AND communication BETWEEN 1 AND 5 AND feeling BETWEEN 1 AND 5)');

        // The comment is cut off from the person on purpose: no participant, no time, and a random
        // id, because a counter would show the order in which people answered.
        Schema::create('pulse_comments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('week_number');
            $table->string('body', 500);
            $table->enum('sentiment', ['positive', 'neutral', 'negative'])->nullable();   // null = not analysed yet
            $table->decimal('confidence', 4, 3)->nullable();
            $table->string('analyser', 40)->nullable();       // which version decided, for a fair comparison later

            $table->index(['team_id', 'week_number']);
        });
        DB::statement('ALTER TABLE pulse_comments ADD CONSTRAINT pulse_comments_analysis_check CHECK (
            week_number BETWEEN 1 AND 12 AND (sentiment IS NULL) = (confidence IS NULL)
            AND (confidence IS NULL OR confidence BETWEEN 0 AND 1))');

        // Human coding of at least 20% of the comments, to measure how right the machine is.
        Schema::create('comment_codings', function (Blueprint $table) {
            $table->foreignUuid('pulse_comment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coder_id')->constrained('users')->restrictOnDelete();
            $table->enum('sentiment', ['positive', 'neutral', 'negative']);
            $table->primary(['pulse_comment_id', 'coder_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comment_codings');
        Schema::dropIfExists('pulse_comments');
        Schema::dropIfExists('pulse_responses');
    }
};
