<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $show = in_array($request->query('show'), ['in', 'out'], true) ? $request->query('show') : null;

        $entries = $request->user()->wallet->history()
            ->when($show, fn ($query) => $query->where('amount', $show === 'in' ? '>' : '<', 0))
            ->paginate(20)
            ->withQueryString();

        return view('history', ['entries' => $entries, 'show' => $show]);
    }
}
