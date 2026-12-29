<?php

namespace App\Http\Controllers;

use App\Services\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate(['name' => ['required', 'string', 'max:255']]));

        return to_route('profile')->with('status', 'Saved.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // Other sessions and "remember me" cookies stop working.
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();

        app(SecurityLog::class)->record($request->user(), 'Password changed');

        return to_route('profile')->with('status', 'Password changed.');
    }
}
