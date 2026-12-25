<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Proof that the protocol was really carried out. About the team, never about a named employee.
        Schema::create('interventions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('report_week');       // the two-weekly report that led to it: 2, 4 ... 12
            $table->enum('type', ['workload_review', 'supportive_meetings', 'recognition', 'other']);
            $table->string('details', 500)->nullable();
            $table->date('performed_on');
            $table->string('performed_by', 100);              // a job title or a department
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'report_week']);
        });
        DB::statement("ALTER TABLE interventions ADD CONSTRAINT interventions_check CHECK (
            report_week IN (2, 4, 6, 8, 10, 12) AND (type <> 'other' OR details IS NOT NULL))");

        // Who took research data out, when, and how much.
        Schema::create('data_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('dataset', ['pulse', 'surveys', 'comments', 'interventions']);
            $table->unsignedInteger('rows_count');
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_exports');
        Schema::dropIfExists('interventions');
    }
};
