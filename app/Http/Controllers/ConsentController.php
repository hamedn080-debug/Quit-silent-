<?php

namespace App\Http\Controllers;

use App\Support\EmployeeStudy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConsentController extends Controller
{
    private const EXPERIENCE = ['m6_y2', 'y2_y5', 'y5_y10', 'over_y10'];

    public function show(Request $request): View|RedirectResponse
    {
        $study = new EmployeeStudy($request->user());

        return $study->canJoin() ? view('consent', ['study' => $study]) : redirect('/');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'experience' => ['required', Rule::in(['under_m6', ...self::EXPERIENCE])],
            'agree' => ['accepted'],
        ]);
        $study = new EmployeeStudy($request->user());
        if (! $study->canJoin()) {
            return redirect('/');
        }
        if ($data['experience'] === 'under_m6') {              // nothing is saved about this person
            return redirect('/')->with('notice', 'شكراً لاهتمامك. الدراسة للموظفين الذين أكملوا 6 أشهر أو أكثر في الشركة، ولم نحفظ عنك أي شيء.');
        }

        try {
            DB::transaction(function () use ($request, $data, $study): void {
                $participant = DB::table('participants')->insertGetId([
                    'code' => $this->code(), 'team_id' => $study->teamId, 'experience' => $data['experience'],
                    'consent_version' => config('pulsemind.consent_version'), 'consented_at' => now(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('participant_links')->insert(['user_id' => $request->user()->id, 'participant_id' => $participant]);
            });
        } catch (UniqueConstraintViolationException) {
            // The button was pressed twice. The first press already did the work.
        }

        return redirect('/')->with('notice', 'سجّلنا موافقتك. يمكنك الانسحاب في أي وقت.');
    }

    /** Random, and without the characters people confuse on paper: 0 and O, 1 and I. */
    private function code(): string
    {
        $letters = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $letters[random_int(0, 31)];
        }

        return $code;
    }
}
