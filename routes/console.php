<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// Moves the DEMO company to any week of the study, to try every screen without waiting:
//   php artisan demo:week 1     joining and the first questionnaire are open
//   php artisan demo:week 6     the normal weekly pulse
//   php artisan demo:week 12    the last pulse and the second questionnaire
Artisan::command('demo:week {week}', function (): int {
    if (! app()->environment('local')) {
        $this->error('This command is for the local demo only.');

        return 1;
    }
    $week = (int) $this->argument('week');
    $moved = DB::table('companies')->where('name_ar', 'شركة تجريبية للاتصالات')
        ->update(['study_starts_on' => now()->subDays(($week - 1) * 7 + 2)->toDateString()]);
    $this->info($moved ? "The demo company is now in week {$week}." : 'Nothing changed.');

    return 0;
})->purpose('Move the demo company to a week of the study');
