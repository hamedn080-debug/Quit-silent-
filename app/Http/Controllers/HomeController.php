<?php

namespace App\Http\Controllers;

use App\Support\EmployeeStudy;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        if ($request->user()->role !== 'employee') {
            return view('soon');                               // their screens arrive in phases 3 and 4
        }

        return view('home', ['study' => new EmployeeStudy($request->user())]);
    }
}
