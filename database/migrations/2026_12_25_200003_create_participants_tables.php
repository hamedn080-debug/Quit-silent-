<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A person becomes a participant only by consenting. Every answer hangs on the code, not on the user.
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->char('code', 8)->unique();                // random, printed in the exported files
            $table->foreignId('team_id')->constrained()->restrictOnDelete();   // the team on the day of consent
            // A range, not a number: "17 years in team B" would point at one person.
            $table->enum('experience', ['m6_y2', 'y2_y5', 'y5_y10', 'over_y10']);
            $table->string('consent_version', 20);
            $table->dateTime('consented_at');
            $table->dateTime('withdrew_at')->nullable();
            $table->timestamps();
        });

        // The linking key. The only place where a name meets a code. Kept in its own table
        // so that it can be locked away from the analysis, and destroyed after the study.
        Schema::create('participant_links', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('participant_id')->unique()->constrained()->cascadeOnDelete();
            $table->primary('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participant_links');
        Schema::dropIfExists('participants');
    }
};
