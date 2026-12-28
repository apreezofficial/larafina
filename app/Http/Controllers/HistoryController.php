<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('history', ['entries' => $request->user()->wallet->history()->paginate(20)]);
    }
}
