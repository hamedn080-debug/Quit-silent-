<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The demo company is in week 6. employee 1 has not answered this week, employee 7 has,
 * employee 13 is in the control team, and employee 21 has not joined the study.
 */
class EmployeeTest extends TestCase
{
    private function user(string $key): User
    {
        return User::where('email', "{$key}@example.com")->first();
    }

    private function week(int $week): void
    {
        DB::table('companies')->update(['study_starts_on' => now()->subDays(($week - 1) * 7 + 2)->toDateString()]);
    }

    private function participant(string $key): ?int
    {
        return DB::table('participant_links')->where('user_id', $this->user($key)->id)->value('participant_id');
    }

    private function pulses(string $key, int $week): int
    {
        return DB::table('pulse_responses')->where('participant_id', $this->participant($key))->where('week_number', $week)->count();
    }

    private function pulse(array $change = []): array
    {
        return $change + ['week' => 6, 'energy' => 2, 'workload' => 5, 'communication' => 3, 'feeling' => 2];
    }

    private function answers(int $value = 3): array
    {
        return DB::table('survey_items')->pluck('id')->mapWithKeys(fn ($id) => [$id => $value])->all();
    }

    public function test_every_page_needs_a_login_and_the_right_role(): void
    {
        foreach (['/', '/consent', '/pulse', '/survey', '/privacy'] as $page) {
            $this->get($page)->assertRedirect('/login');
        }
        foreach (['manager1', 'hr', 'data', 'analyst'] as $other) {
            $this->actingAs($this->user($other))->get('/')->assertOk();
            $this->actingAs($this->user($other))->get('/pulse')->assertForbidden();
            $this->actingAs($this->user($other))->post('/pulse', $this->pulse())->assertForbidden();
        }
    }

    public function test_only_an_active_account_with_the_right_password_gets_in(): void
    {
        $this->post('/login', ['email' => 'emp1@example.com', 'password' => 'wrong']);
        $this->get('/')->assertRedirect('/login');

        DB::table('users')->where('id', $this->user('emp2')->id)->update(['status' => 'suspended']);
        $this->post('/login', ['email' => 'emp2@example.com', 'password' => 'password']);
        $this->get('/')->assertRedirect('/login');

        $this->post('/login', ['email' => 'emp1@example.com', 'password' => 'password'])->assertRedirect('/');
        $this->get('/')->assertOk();
    }

    public function test_an_account_that_is_suspended_later_is_stopped_at_once(): void
    {
        $user = $this->user('emp1');
        DB::table('users')->where('id', $user->id)->update(['status' => 'suspended']);

        $this->actingAs($this->user('emp1'))->get('/pulse')->assertForbidden();
    }

    public function test_the_pulse_is_saved_once_a_week_and_the_first_answer_stays(): void
    {
        $this->actingAs($this->user('emp1'));
        $this->get('/pulse')->assertOk();
        $this->post('/pulse', $this->pulse())->assertRedirect('/');
        $this->post('/pulse', $this->pulse(['energy' => 5]))->assertRedirect('/');
        $this->get('/pulse')->assertRedirect('/');

        $this->assertSame(1, $this->pulses('emp1', 6));
        $this->assertSame(2, (int) DB::table('pulse_responses')->where('participant_id', $this->participant('emp1'))->where('week_number', 6)->value('energy'));
    }

    public function test_an_incomplete_or_impossible_pulse_is_not_saved(): void
    {
        $this->actingAs($this->user('emp1'));
        foreach ([['energy' => null], ['workload' => 6], ['feeling' => 0], ['communication' => 'x'], ['comment' => str_repeat('ا', 501)]] as $bad) {
            $this->post('/pulse', $this->pulse($bad));
        }

        $this->assertSame(0, $this->pulses('emp1', 6));
    }

    public function test_a_page_that_was_opened_last_week_is_not_saved_in_this_week(): void
    {
        $this->actingAs($this->user('emp1'))->post('/pulse', $this->pulse(['week' => 5]))->assertRedirect('/');

        $this->assertSame(0, $this->pulses('emp1', 6));
    }

    public function test_a_comment_is_saved_without_its_owner(): void
    {
        $before = DB::table('pulse_comments')->count();
        $this->actingAs($this->user('emp1'))->post('/pulse', $this->pulse(['comment' => 'ملاحظة للاختبار']));
        $comment = (array) DB::table('pulse_comments')->where('body', 'ملاحظة للاختبار')->first();

        $this->assertSame(['analyser', 'body', 'confidence', 'id', 'sentiment', 'team_id', 'week_number'], collect(array_keys($comment))->sort()->values()->all());

        $this->actingAs($this->user('emp2'))->post('/pulse', $this->pulse(['comment' => '   ']));
        $this->assertSame($before + 1, DB::table('pulse_comments')->count());
    }

    public function test_the_control_team_has_no_pulse(): void
    {
        $this->actingAs($this->user('emp13'));
        $this->get('/')->assertOk();
        $this->get('/pulse')->assertRedirect('/');
        $this->post('/pulse', $this->pulse())->assertRedirect('/');

        $this->assertSame(0, $this->pulses('emp13', 6));
    }

    public function test_joining_is_closed_after_the_grace_week(): void
    {
        $this->actingAs($this->user('emp21'))->get('/consent')->assertRedirect('/');
        $this->post('/consent', ['experience' => 'y2_y5', 'agree' => '1']);
        $this->assertNull($this->participant('emp21'));

        $this->week(1);
        $this->get('/consent')->assertOk();
        $this->post('/consent', ['experience' => 'y2_y5', 'agree' => '1'])->assertRedirect('/');
        $this->post('/consent', ['experience' => 'y2_y5', 'agree' => '1'])->assertRedirect('/');
        $this->assertNotNull($this->participant('emp21'));
        $this->assertSame(21, DB::table('participants')->count());
    }

    public function test_nothing_is_saved_without_consent_or_before_six_months(): void
    {
        $this->week(0);
        $this->actingAs($this->user('emp21'));
        $this->post('/consent', ['experience' => 'y2_y5']);
        $this->post('/consent', ['experience' => 'under_m6', 'agree' => '1'])->assertRedirect('/');
        $this->post('/consent', ['experience' => 'something', 'agree' => '1']);

        $this->assertSame(20, DB::table('participants')->count());
    }

    public function test_the_first_questionnaire_comes_before_the_first_pulse(): void
    {
        $this->week(1);
        DB::table('surveys')->where('participant_id', $this->participant('emp1'))->delete();
        DB::table('pulse_responses')->where('participant_id', $this->participant('emp1'))->delete();
        $this->actingAs($this->user('emp1'));

        $this->post('/pulse', $this->pulse(['week' => 1]))->assertRedirect('/');
        $this->assertSame(0, $this->pulses('emp1', 1));

        $this->get('/survey')->assertOk();
        $this->post('/survey', ['wave' => 'pre', 'answers' => $this->answers()])->assertRedirect('/');
        $this->post('/pulse', $this->pulse(['week' => 1]))->assertRedirect('/');
        $this->assertSame(1, $this->pulses('emp1', 1));
    }

    public function test_a_questionnaire_is_complete_or_not_saved_at_all(): void
    {
        $this->week(12);
        $this->actingAs($this->user('emp1'));
        $answers = $this->answers();
        array_pop($answers);
        $this->post('/survey', ['wave' => 'post', 'answers' => $answers]);
        $this->post('/survey', ['wave' => 'post', 'answers' => $this->answers(6)]);
        $this->assertSame(0, DB::table('surveys')->where('wave', 'post')->count());

        $this->post('/survey', ['wave' => 'post', 'answers' => $this->answers()])->assertRedirect('/');
        $this->post('/survey', ['wave' => 'post', 'answers' => $this->answers(1)])->assertRedirect('/');
        $this->assertSame(1, DB::table('surveys')->where('wave', 'post')->count());
        $survey = DB::table('surveys')->where('wave', 'post')->value('id');
        $this->assertSame(14, DB::table('survey_answers')->where('survey_id', $survey)->where('value', 3)->count());
    }

    public function test_the_questionnaires_are_closed_between_the_two_measurements(): void
    {
        $this->actingAs($this->user('emp13'));
        $this->get('/survey')->assertRedirect('/');
        $this->post('/survey', ['wave' => 'post', 'answers' => $this->answers()])->assertRedirect('/');
        $this->assertSame(0, DB::table('surveys')->where('wave', 'post')->count());

        $this->week(12);
        $this->post('/survey', ['wave' => 'pre', 'answers' => $this->answers()])->assertRedirect('/');   // an old page
        $this->assertSame(0, DB::table('surveys')->where('wave', 'post')->count());
        $this->get('/survey')->assertOk();
    }

    public function test_withdrawing_stops_the_questions_and_keeps_the_answers(): void
    {
        $participant = $this->participant('emp1');
        $before = DB::table('pulse_responses')->where('participant_id', $participant)->count();
        $this->actingAs($this->user('emp1'));
        $this->post('/withdraw', ['answers' => 'keep']);                             // not confirmed
        $this->get('/pulse')->assertOk();

        $this->post('/withdraw', ['answers' => 'keep', 'sure' => '1'])->assertRedirect('/');
        $this->get('/pulse')->assertRedirect('/');
        $this->post('/pulse', $this->pulse());
        $this->get('/')->assertOk();
        $this->assertSame($before, DB::table('pulse_responses')->where('participant_id', $participant)->count());
    }

    public function test_withdrawing_with_deletion_leaves_nothing_but_the_ownerless_comments(): void
    {
        $participant = $this->participant('emp1');
        $comments = DB::table('pulse_comments')->count();
        $this->actingAs($this->user('emp1'))->post('/withdraw', ['answers' => 'delete', 'sure' => '1'])->assertRedirect('/');

        foreach (['pulse_responses', 'surveys', 'participant_links'] as $table) {
            $this->assertSame(0, DB::table($table)->where('participant_id', $participant)->count());
        }
        $this->assertSame(0, DB::table('participants')->where('id', $participant)->count());
        $this->assertSame($comments, DB::table('pulse_comments')->count());
        $this->get('/')->assertOk();
    }
}
