<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Must run on an empty users table (php artisan migrate:fresh --seed).
        Schema::table('users', function (Blueprint $table) {
            // data_manager knows the names and never sees answers.
            // analyst sees coded answers and never sees names. One person must not hold both.
            $table->enum('role', ['employee', 'team_manager', 'hr_manager', 'data_manager', 'analyst'])->after('id');
            // The team an employee belongs to, or the team a manager leads.
            $table->foreignId('team_id')->nullable()->after('role')->constrained()->restrictOnDelete();
            $table->foreignId('company_id')->nullable()->after('team_id')->constrained()->restrictOnDelete();   // hr_manager only
            $table->enum('status', ['active', 'suspended'])->default('active')->after('company_id');
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_team_check
            CHECK ((role IN ('employee', 'team_manager')) = (team_id IS NOT NULL))");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_company_check
            CHECK ((role = 'hr_manager') = (company_id IS NOT NULL))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_team_check');
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_company_check');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_id');
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn(['role', 'status']);
        });
    }
};
