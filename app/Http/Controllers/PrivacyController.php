<?php

namespace App\Http\Controllers;

use App\Support\EmployeeStudy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrivacyController extends Controller
{
    public function show(Request $request): View
    {
        return view('privacy', ['study' => new EmployeeStudy($request->user())]);
    }

    public function withdraw(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'answers' => ['required', Rule::in(['keep', 'delete'])],
            'sure' => ['accepted'],
        ]);
        $participant = (new EmployeeStudy($request->user()))->participant;
        if (! $participant) {
            return redirect('/');
        }

        if ($data['answers'] === 'delete') {
            // The answers and the link go with it. Comments stay: nobody can tell which ones are theirs.
            DB::table('participants')->where('id', $participant->id)->delete();

            return redirect('/')->with('notice', 'انسحبت من الدراسة، وحذفنا إجاباتك نهائياً.');
        }
        DB::table('participants')->where('id', $participant->id)->whereNull('withdrew_at')
            ->update(['withdrew_at' => now(), 'updated_at' => now()]);

        return redirect('/')->with('notice', 'انسحبت من الدراسة. لن تصلك أسئلة جديدة.');
    }
}
