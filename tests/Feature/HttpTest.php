<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The parts that the framework does for us, checked because people depend on them. */
class HttpTest extends TestCase
{
    public function test_guessing_a_password_is_slowed_down_for_one_account_only(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => 'emp1@example.com', 'password' => 'wrong'])->assertRedirect();
        }
        $this->post('/login', ['email' => 'EMP1@example.com', 'password' => 'password'])->assertStatus(429)->assertSee('انتظر دقيقة');

        // A colleague behind the same company address is not affected.
        $this->post('/login', ['email' => 'emp2@example.com', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_a_comment_never_stays_in_the_session_next_to_the_user(): void
    {
        $user = User::where('email', 'emp1@example.com')->first();
        $this->actingAs($user)->post('/pulse', ['week' => 6, 'energy' => 9, 'comment' => 'سر'])->assertSessionHasErrors('energy');

        $this->assertArrayHasKey('energy', session()->getOldInput());
        $this->assertArrayNotHasKey('comment', session()->getOldInput());
    }

    public function test_pages_are_not_kept_by_a_shared_phone_and_errors_speak_arabic(): void
    {
        $user = User::where('email', 'emp1@example.com')->first();
        $this->assertStringContainsString('no-store', $this->actingAs($user)->get('/pulse')->headers->get('Cache-Control'));
        $this->get('/nothing-here')->assertNotFound()->assertSee('لا توجد صفحة بهذا العنوان');
        $this->actingAs(User::where('email', 'hr@example.com')->first())->get('/pulse')->assertForbidden()->assertSee('ليست ضمن صلاحيات حسابك');
    }

    public function test_the_forgotten_questions_are_marked_and_the_given_answers_stay(): void
    {
        $user = User::where('email', 'emp1@example.com')->first();
        DB::table('companies')->update(['study_starts_on' => now()->subDays(79)->toDateString()]);
        $items = DB::table('survey_items')->pluck('id');

        $this->actingAs($user)->from('/survey')->followingRedirects()
            ->post('/survey', ['wave' => 'post', 'answers' => [$items[0] => 4]])
            ->assertOk()->assertSee('لم تُجب عن هذا: العبارة 2')->assertSee('value="4" checked', false);
    }
}
