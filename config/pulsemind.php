<?php

// The rules of the study. Changing one of them changes the research plan too: docs/research-plan.md
return [
    'weeks' => 12,
    'min_respondents' => 8,           // below this nothing about the team is shown, not even one average
    'report_every_weeks' => 2,
    'decline_weeks' => 2,             // an indicator that gets worse this many times in a row raises an alert
    'prediction_weeks' => [1, 2, 3, 4],
    'join_weeks' => [0, 1],           // week 1 is a grace week: it is still before the first report
    'pre_weeks' => [0, 1],
    'post_weeks' => [12, 13],
    'consent_version' => '2026-12',   // change it whenever resources/views/consent.blade.php changes
    'contact' => env('PULSEMIND_CONTACT', ''),
];
