<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MariaDB and MySQL before 8.0.16 accept CHECK constraints and then ignore them (8.0.19 can also drop them).
        // Stop here with a clear message instead of storing impossible answers later.
        if (DB::getDriverName() === 'mysql') {
            $version = DB::selectOne('SELECT VERSION() AS v')->v;
            if (str_contains(strtolower($version), 'mariadb') || version_compare($version, '8.0.19', '<')) {
                throw new RuntimeException("PulseMind needs MySQL 8.0.19 or newer. This server is: {$version}");
            }
        }

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 150)->unique();
            $table->char('country', 2);                       // ISO code: SD, SA, AE ... a control variable
            $table->enum('sector', ['telecom', 'it']);
            $table->string('timezone', 40)->default('Africa/Khartoum');
            // First day of week 1. The weekday is free: the working week is not the same in every country.
            $table->date('study_starts_on')->nullable();
            $table->timestamps();
        });

        // The study assigns whole teams, not persons, to one of the two groups.
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name_ar', 150);
            $table->enum('study_group', ['experimental', 'control']);
            $table->timestamps();

            $table->unique(['company_id', 'name_ar']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
        Schema::dropIfExists('companies');
    }
};
