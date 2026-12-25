<?php

namespace App\Http\Controllers;

use App\Support\EmployeeStudy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class PulseController extends Controller
{
    private const ALREADY = 'أجبت عن نبض هذا الأسبوع من قبل، وإجابتك محفوظة. كل أسبوع له إجابة واحدة.';

    /** The wording comes from the research plan. Do not change it without changing docs/research-plan.md. */
    public const QUESTIONS = [
        'energy' => ['كيف كانت طاقتك الذهنية والجسدية لإنجاز عملك؟', 'مستنزفة تماماً', 'عالية جداً'],
        'workload' => ['كيف كان عبء عملك مقارنة بالوقت المتاح؟', 'خفيف جداً', 'أثقل بكثير من الوقت المتاح'],
        'communication' => ['ما مدى وضوح التواصل مع مديرك المباشر حول أولويات عملك؟', 'غير واضح إطلاقاً', 'واضح تماماً'],
        'feeling' => ['كيف تصف شعورك العام تجاه عملك هذا الأسبوع؟', 'سلبي جداً', 'إيجابي جداً'],
    ];

    public function show(Request $request): View|RedirectResponse
    {
        $study = new EmployeeStudy($request->user());
        if (! $study->pulseIsOpen()) {
            return redirect('/');
        }
        if ($study->answeredThisWeek()) {
            return redirect('/')->with('notice', self::ALREADY);
        }

        return view('pulse', ['study' => $study, 'questions' => self::QUESTIONS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'week' => ['required', 'integer'],
            'energy' => ['required', 'integer', 'between:1,5'],
            'workload' => ['required', 'integer', 'between:1,5'],
            'communication' => ['required', 'integer', 'between:1,5'],
            'feeling' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);
        $study = new EmployeeStudy($request->user());
        if (! $study->pulseIsOpen()) {
            return redirect('/');
        }
        // The page was opened last week and sent this week: these answers describe another week.
        if ((int) $data['week'] !== $study->calendar->week) {
            return redirect('/')->with('notice', 'بدأ أسبوع جديد بعد أن فتحت الصفحة، فلم نحفظ الإجابة. افتح النبض من جديد.');
        }

        try {
            DB::transaction(function () use ($data, $study): void {
                DB::table('pulse_responses')->insert([
                    'participant_id' => $study->participant->id, 'week_number' => $study->calendar->week,
                    'energy' => $data['energy'], 'workload' => $data['workload'],
                    'communication' => $data['communication'], 'feeling' => $data['feeling'], 'submitted_at' => now(),
                ]);
                if ($data['comment'] ?? null) {
                    $this->storeComment($study, $data['comment']);
                }
            });
        } catch (UniqueConstraintViolationException) {
            return redirect('/')->with('notice', self::ALREADY);
        }

        return redirect('/')->with('notice', 'حفظنا إجابتك. شكراً لك.');
    }

    /** Only the team and the week. Nothing here may lead back to the person. */
    private function storeComment(EmployeeStudy $study, string $body): void
    {
        try {
            DB::table('pulse_comments')->insert([
                'id' => (string) Str::uuid(), 'team_id' => $study->teamId,
                'week_number' => $study->calendar->week, 'body' => $body,
            ]);
        } catch (Throwable) {
            // The original error contains the text of the comment, and the log adds the user id to it.
            throw new RuntimeException('Saving a pulse comment failed.');
        }
    }
}
