<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** The second step of logging in. The user is not signed in until it passes. */
class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        return $user ? view('auth.two-factor', ['method' => $user->twoFactorMethod()]) : to_route('login');
    }

    public function resend(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return to_route('login');
        }

        $twoFactor->sendCode($user);

        return back()->with('status', 'Code sent.');
    }

    public function store(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $user = $this->pendingUser($request);

        if ($user === null) {
            return to_route('login');
        }

        $twoFactor->verify($user, $data['code']);

        Auth::login($user, $request->session()->pull('login')['remember']);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /** Whoever entered the right password in the last five minutes. */
    private function pendingUser(Request $request): ?User
    {
        $login = $request->session()->get('login');

        if ($login === null || now()->timestamp - $login['at'] > 300) {
            return null;
        }

        $user = User::query()->find($login['id']);

        // A password changed in the meantime cancels the attempt.
        return $user?->password === $login['password'] ? $user : null;
    }
}
