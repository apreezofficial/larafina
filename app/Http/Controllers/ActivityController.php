<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Services\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        return view('activity', [
            'activities' => Activity::query()->where('user_id', $request->user()->id)->latest('id')->limit(30)->get(),
        ]);
    }

    public function signOutOthers(Request $request, SecurityLog $log): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'current_password']]);

        Auth::logoutOtherDevices($data['password']);
        $request->user()->forceFill(['remember_token' => Str::random(60)])->save();
        $log->record($request->user(), 'Other devices signed out');

        return to_route('activity')->with('status', 'Other devices signed out.');
    }
}
