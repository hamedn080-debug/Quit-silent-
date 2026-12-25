<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Phase 1 has no screens yet. This page only proves that the site and the database work.
Route::get('/', fn () => view('status', ['counts' => app()->environment('local') ? [
    'شركات' => DB::table('companies')->count(),
    'فرق' => DB::table('teams')->count(),
    'موظفون' => DB::table('users')->where('role', 'employee')->count(),
    'وافقوا على المشاركة' => DB::table('participants')->count(),
    'إجابات النبض' => DB::table('pulse_responses')->count(),
    'بنود مقياس SQI' => DB::table('survey_items')->where('scale', 'sqi')->count(),
] : []]));
