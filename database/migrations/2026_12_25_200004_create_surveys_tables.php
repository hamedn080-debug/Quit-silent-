<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The wording lives here, so the supervisor's corrections need no change in the code.
        Schema::create('survey_items', function (Blueprint $table) {
            $table->id();
            $table->enum('scale', ['sqi', 'turnover', 'satisfaction']);
            $table->enum('dimension', ['minimum_effort', 'emotional_detachment', 'initiative_decline', 'behavioural_withdrawal'])->nullable();
            $table->unsignedTinyInteger('position');
            $table->string('text_ar', 300);
            $table->timestamps();

            $table->unique(['scale', 'position']);
        });
        // Only the twelve SQI items have a dimension. The two turnover items can never slip into the SQI score.
        DB::statement("ALTER TABLE survey_items ADD CONSTRAINT survey_items_dimension_check
            CHECK ((scale = 'sqi') = (dimension IS NOT NULL))");

        Schema::create('surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->enum('wave', ['pre', 'post']);
            $table->dateTime('submitted_at');

            $table->unique(['participant_id', 'wave']);       // once before and once after, never twice
        });

        Schema::create('survey_answers', function (Blueprint $table) {
            $table->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $table->foreignId('survey_item_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('value');
            $table->primary(['survey_id', 'survey_item_id']);
        });
        DB::statement('ALTER TABLE survey_answers ADD CONSTRAINT survey_answers_value_check CHECK (value BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_answers');
        Schema::dropIfExists('surveys');
        Schema::dropIfExists('survey_items');
    }
};
