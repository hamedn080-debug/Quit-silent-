<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** What stays impossible even when the code above the database has a mistake. */
class DatabaseRulesTest extends TestCase
{
    private function refused(callable $write): bool
    {
        try {
            DB::transaction($write);
        } catch (QueryException) {
            return true;
        }

        return false;
    }

    private function team(string $group): int
    {
        return (int) DB::table('teams')->where('study_group', $group)->value('id');
    }

    private function pulse(array $change = []): array
    {
        return $change + [
            'participant_id' => DB::table('participants')->where('team_id', $this->team('experimental'))->value('id'),
            'week_number' => 9, 'energy' => 3, 'workload' => 3, 'communication' => 3, 'feeling' => 3, 'submitted_at' => now(),
        ];
    }

    public function test_the_same_week_cannot_be_answered_twice(): void
    {
        DB::table('pulse_responses')->insert($this->pulse());

        $this->assertTrue($this->refused(fn () => DB::table('pulse_responses')->insert($this->pulse(['energy' => 5]))));
        $this->assertFalse($this->refused(fn () => DB::table('pulse_responses')->insert($this->pulse(['week_number' => 10]))));
    }

    public function test_answers_stay_on_the_scale_and_inside_the_study(): void
    {
        foreach ([['energy' => 0], ['workload' => 6], ['communication' => 6], ['feeling' => 0], ['week_number' => 0], ['week_number' => 13]] as $bad) {
            $this->assertTrue($this->refused(fn () => DB::table('pulse_responses')->insert($this->pulse($bad))), json_encode($bad));
        }
    }

    public function test_each_survey_is_filled_once_before_and_once_after(): void
    {
        $participant = DB::table('surveys')->where('wave', 'pre')->value('participant_id');
        $add = fn (string $wave) => fn () => DB::table('surveys')->insert(['participant_id' => $participant, 'wave' => $wave, 'submitted_at' => now()]);

        $this->assertTrue($this->refused($add('pre')));
        $this->assertFalse($this->refused($add('post')));
        $this->assertTrue($this->refused($add('post')));
    }

    public function test_the_turnover_items_cannot_enter_the_sqi_score(): void
    {
        $this->assertSame(12, DB::table('survey_items')->where('scale', 'sqi')->count());
        $this->assertSame(2, DB::table('survey_items')->where('scale', 'turnover')->count());
        $this->assertTrue($this->refused(fn () => DB::table('survey_items')->insert([
            'scale' => 'turnover', 'dimension' => 'minimum_effort', 'position' => 9, 'text_ar' => 'x',
        ])));
        $this->assertTrue($this->refused(fn () => DB::table('survey_items')->insert(['scale' => 'sqi', 'position' => 13, 'text_ar' => 'x'])));
    }

    public function test_a_comment_cannot_be_traced_to_a_person(): void
    {
        $comment = (array) DB::table('pulse_comments')->first();

        foreach (['user_id', 'participant_id', 'created_at', 'submitted_at'] as $column) {
            $this->assertArrayNotHasKey($column, $comment);
        }
        $this->assertSame('4', $comment['id'][14]);            // a random id; other kinds carry the time
    }

    public function test_names_and_answers_meet_only_in_the_link_table(): void
    {
        $participant = (array) DB::table('participants')->first();

        $this->assertArrayNotHasKey('user_id', $participant);
        $this->assertArrayNotHasKey('name', $participant);
        $this->assertSame(DB::table('participants')->count(), DB::table('participant_links')->count());
    }

    public function test_deleting_a_participant_deletes_the_answers(): void
    {
        $id = DB::table('pulse_responses')->value('participant_id');
        DB::table('participants')->where('id', $id)->delete();

        $this->assertSame(0, DB::table('pulse_responses')->where('participant_id', $id)->count());
        $this->assertSame(0, DB::table('surveys')->where('participant_id', $id)->count());
        $this->assertSame(0, DB::table('participant_links')->where('participant_id', $id)->count());
    }

    public function test_every_role_has_exactly_the_place_it_needs(): void
    {
        $user = fn (array $change) => fn () => DB::table('users')->insert($change + ['name' => 'x', 'email' => Str::random(10).'@example.com', 'password' => 'x']);
        $team = $this->team('control');
        $company = (int) DB::table('companies')->value('id');

        $this->assertTrue($this->refused($user(['role' => 'employee'])));
        $this->assertTrue($this->refused($user(['role' => 'analyst', 'team_id' => $team])));
        $this->assertTrue($this->refused($user(['role' => 'hr_manager'])));
        $this->assertFalse($this->refused($user(['role' => 'employee', 'team_id' => $team])));
        $this->assertFalse($this->refused($user(['role' => 'hr_manager', 'company_id' => $company])));
    }

    public function test_an_intervention_belongs_to_a_report_and_other_needs_an_explanation(): void
    {
        $add = fn (array $change) => fn () => DB::table('interventions')->insert($change + [
            'team_id' => $this->team('experimental'), 'report_week' => 6, 'type' => 'recognition', 'performed_on' => now()->toDateString(),
            'performed_by' => 'x', 'recorded_by' => DB::table('users')->where('role', 'team_manager')->value('id'),
        ]);

        $this->assertFalse($this->refused($add([])));
        $this->assertTrue($this->refused($add(['report_week' => 3])));
        $this->assertTrue($this->refused($add(['type' => 'other'])));
        $this->assertFalse($this->refused($add(['type' => 'other', 'details' => 'يوم راحة للفريق'])));
    }
}
