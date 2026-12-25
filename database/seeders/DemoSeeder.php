<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * DEMO DATA. The company, the people and every answer are invented. Never mix them with real answers.
 *
 * One company in week 6 of the study: an experimental team of 12 and a control team of 9.
 * The difficult cases the project must handle are marked with CASE below.
 */
class DemoSeeder extends Seeder
{
    /** Week => how many of the 12 answered. */
    private const RESPONDENTS = [
        1 => 12,
        2 => 11,
        3 => 10,
        4 => 7,        // CASE: one too few, so week 4 must stay hidden
        5 => 8,        // CASE: exactly the minimum, so week 5 is shown
        6 => 4,        // CASE: the current week, still open
    ];

    /** Team averages to aim at. CASE: energy gets worse in weeks 2 and 3, and the workload rises. */
    private const LEVELS = [
        1 => [4, 3, 4, 4], 2 => [3, 4, 4, 4], 3 => [2, 5, 4, 3], 4 => [3, 4, 4, 3], 5 => [3, 4, 4, 4], 6 => [4, 3, 4, 4],
    ];

    /** Small differences between people. */
    private const SPREAD = [0, 1, 0, -1, 0, 0, 1, -1, 0, 0, -1, 1];

    private const COMMENTS = [
        1 => ['الفريق متعاون والمهام واضحة', 'بداية أسبوع كويسة', 'لا جديد'],
        2 => ['ضغط الشغل زاد شديد والوقت ما كفاية', 'المدير وضّح الأولويات وده ساعدني', 'الاجتماعات كتيرة وبتضيع الوقت'],
        3 => ['تعبت من كثرة المهام المستعجلة', 'ما قدرت آخد إجازة', 'الدعم من الزملاء خفف الضغط'],
        4 => ['الوضع عادي', 'لسه الضغط عالي'],
        5 => ['توزيع المهام اتحسن بعد المراجعة', 'شكر المدير للفريق فرق معانا'],
        6 => ['أسبوع هادئ'],
    ];

    private string $password = '';

    public function run(): void
    {
        $this->password = Hash::make('password');

        DB::transaction(function (): void {
            $start = now()->startOfDay()->subDays(37);         // today is the third day of week 6
            $company = DB::table('companies')->insertGetId([
                'name_ar' => 'شركة تجريبية للاتصالات', 'country' => 'SD', 'sector' => 'telecom',
                'study_starts_on' => $start->toDateString(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $experimental = $this->team($company, 'فريق الدعم الفني (تجريبي)', 'experimental');
            $control = $this->team($company, 'فريق الشبكات (تجريبي)', 'control');

            $manager = $this->user('manager1', 'مدير الدعم الفني', 'team_manager', $experimental);
            $this->user('manager2', 'مدير الشبكات', 'team_manager', $control);
            $this->user('hr', 'مدير الموارد البشرية', 'hr_manager', null, $company);
            $this->user('data', 'مدير بيانات الدراسة', 'data_manager');
            $this->user('analyst', 'محلل البيانات', 'analyst');

            $members = [];
            for ($i = 1; $i <= 12; $i++) {
                $members[] = $this->participant($this->user("emp{$i}", "موظف تجريبي {$i}", 'employee', $experimental), $experimental, $i, $start);
            }
            $others = [];
            for ($i = 13; $i <= 21; $i++) {
                $user = $this->user("emp{$i}", "موظف تجريبي {$i}", 'employee', $control);
                if ($i < 21) {                                  // CASE: employee 21 has not consented, so there are no answers
                    $others[] = $this->participant($user, $control, $i, $start);
                }
            }

            foreach ([...$members, ...$others] as $i => $participant) {
                $this->survey($participant, 'pre', $i, $start);
            }
            foreach (self::RESPONDENTS as $week => $count) {
                $this->pulseWeek($members, $week, $count, $start);
                foreach (self::COMMENTS[$week] as $body) {
                    DB::table('pulse_comments')->insert(['id' => (string) Str::uuid(), 'team_id' => $experimental, 'week_number' => $week, 'body' => $body]);
                }
            }
            $this->intervention($experimental, 2, 'recognition', $start->copy()->addDays(16), $manager);
            $this->intervention($experimental, 4, 'workload_review', $start->copy()->addDays(29), $manager);
        });
    }

    private function team(int $company, string $name, string $group): int
    {
        return DB::table('teams')->insertGetId([
            'company_id' => $company, 'name_ar' => $name, 'study_group' => $group, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function user(string $key, string $name, string $role, ?int $team = null, ?int $company = null): int
    {
        return DB::table('users')->insertGetId([
            'role' => $role, 'team_id' => $team, 'company_id' => $company, 'name' => $name,
            'email' => "{$key}@example.com", 'password' => $this->password, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function participant(int $user, int $team, int $i, $start): int
    {
        $id = DB::table('participants')->insertGetId([
            'code' => strtoupper(Str::random(8)), 'team_id' => $team,
            'experience' => ['m6_y2', 'y2_y5', 'y5_y10', 'over_y10'][$i % 4],
            'consent_version' => '2026-12', 'consented_at' => $start->copy()->subDays(5),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('participant_links')->insert(['user_id' => $user, 'participant_id' => $id]);

        return $id;
    }

    private function survey(int $participant, string $wave, int $i, $start): void
    {
        $survey = DB::table('surveys')->insertGetId(['participant_id' => $participant, 'wave' => $wave, 'submitted_at' => $start->copy()->subDays(3)]);
        foreach (DB::table('survey_items')->pluck('position', 'id') as $item => $position) {
            DB::table('survey_answers')->insert([
                'survey_id' => $survey, 'survey_item_id' => $item, 'value' => 2 + ($i + $position) % 3,
            ]);
        }
    }

    private function pulseWeek(array $members, int $week, int $count, $start): void
    {
        for ($k = 0; $k < $count; $k++) {
            $person = ($k + $week) % 12;                       // other people are missing every week
            $day = $week === 6 ? $k % 2 : $k % 5;
            [$energy, $workload, $communication, $feeling] = array_map(
                static fn (int $level) => max(1, min(5, $level + self::SPREAD[$k])), self::LEVELS[$week]
            );
            DB::table('pulse_responses')->insert([
                'participant_id' => $members[$person], 'week_number' => $week, 'energy' => $energy, 'workload' => $workload,
                'communication' => $communication, 'feeling' => $feeling,
                'submitted_at' => $start->copy()->addDays(($week - 1) * 7 + $day)->addMinutes(600 + $k * 11),
            ]);
        }
    }

    private function intervention(int $team, int $week, string $type, $on, int $manager): void
    {
        DB::table('interventions')->insert([
            'team_id' => $team, 'report_week' => $week, 'type' => $type, 'performed_on' => $on->toDateString(),
            'performed_by' => 'مدير الفريق', 'recorded_by' => $manager, 'created_at' => $on, 'updated_at' => $on,
        ]);
    }
}
