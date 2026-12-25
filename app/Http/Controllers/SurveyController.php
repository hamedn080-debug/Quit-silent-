<?php

namespace App\Http\Controllers;

use App\Support\EmployeeStudy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SurveyController extends Controller
{
    private const ORDER = ['sqi' => 1, 'satisfaction' => 2, 'turnover' => 3];

    public function show(Request $request): View|RedirectResponse
    {
        $wave = (new EmployeeStudy($request->user()))->openSurvey();

        return $wave ? view('survey', ['wave' => $wave, 'items' => $this->items()]) : redirect('/');
    }

    public function store(Request $request): RedirectResponse
    {
        $items = $this->items();
        $rules = ['wave' => ['required', 'string'], 'answers' => ['required', 'array']];
        $names = [];
        foreach ($items as $i => $item) {
            $rules["answers.{$item->id}"] = ['required', 'integer', 'between:1,5'];
            $names["answers.{$item->id}"] = 'العبارة '.($i + 1);
        }
        $data = $request->validate($rules, [], $names);

        $study = new EmployeeStudy($request->user());
        $wave = $study->openSurvey();
        // A page of the first questionnaire that is sent weeks later must not be saved as the second one.
        if ($wave === null || $wave !== $data['wave']) {
            return redirect('/')->with('notice', 'هذا الاستبيان مغلق الآن، أو أجبت عنه من قبل.');
        }

        try {
            DB::transaction(function () use ($study, $wave, $items, $data): void {
                $survey = DB::table('surveys')->insertGetId([
                    'participant_id' => $study->participant->id, 'wave' => $wave, 'submitted_at' => now(),
                ]);
                foreach ($items as $item) {
                    DB::table('survey_answers')->insert([
                        'survey_id' => $survey, 'survey_item_id' => $item->id, 'value' => $data['answers'][$item->id],
                    ]);
                }
            });
        } catch (UniqueConstraintViolationException) {
            // Pressed twice: the first one is saved.
        }

        return redirect('/')->with('notice', 'حفظنا إجاباتك. شكراً لك.');
    }

    private function items(): Collection
    {
        return DB::table('survey_items')->orderBy('position')->get()
            ->sortBy(fn ($item) => self::ORDER[$item->scale] * 100 + $item->position)->values();
    }
}
