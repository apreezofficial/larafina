<?php

namespace App\Http\Controllers;

use App\Services\SecurityLog;
use App\Services\TwoFactor;
use App\Support\Totp;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $enabled = $user->two_factor_confirmed_at !== null;
        $pending = ! $enabled && ($user->two_factor_secret !== null || $user->two_factor_method !== null);
        $secret = $pending ? $user->two_factor_secret : null;
        $uri = $secret === null ? null : 'otpauth://totp/'.rawurlencode(config('app.name').':'.$user->email)
            .'?secret='.$secret.'&issuer='.rawurlencode(config('app.name'));

        return view('two-factor', [
            'enabled' => $enabled,
            'pending' => $pending,
            'method' => $user->twoFactorMethod(),
            'methods' => ['app' => 'Authenticator app'] + ($user->phone ? ['sms' => "SMS to {$user->phone}"] : []) + ['email' => "Email to {$user->email}"],
            'secret' => $secret,
            'uri' => $uri,
            'qr' => $uri === null ? null : $this->qrCode($uri),
        ]);
    }

    /** Drawn here, so the secret never goes to a QR service. */
    private function qrCode(string $uri): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 4), new SvgImageBackEnd)))->writeString($uri);

        return substr($svg, strpos($svg, '<svg')); // without the XML declaration, to sit inside HTML
    }

    public function store(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'current_password'],
            'method' => ['nullable', Rule::in($request->user()->phone ? ['app', 'sms', 'email'] : ['app', 'email'])],
        ]);
        $user = $request->user();
        abort_if($user->two_factor_confirmed_at !== null, 403);
        $method = $data['method'] ?? 'app';

        // Sessions and "remember me" cookies from before this would skip the new step.
        Auth::logoutOtherDevices($data['password']);
        $user->forceFill(['two_factor_method' => $method, 'two_factor_secret' => $method === 'app' ? Totp::secret() : null])->save();
        $twoFactor->sendCode($user);

        return to_route('two-factor');
    }

    /** Sends a fresh code, for finishing setup or turning it off. */
    public function send(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        abort_if($request->user()->two_factor_method === null, 403);
        $twoFactor->sendCode($request->user());

        return to_route('two-factor')->with('status', 'Code sent.');
    }

    /** Drops an unfinished setup so another method can be picked. */
    public function cancel(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        abort_if($request->user()->two_factor_confirmed_at !== null, 403);
        $twoFactor->disable($request->user());

        return to_route('two-factor');
    }

    public function confirm(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $user = $request->user();
        abort_if(($user->two_factor_secret === null && $user->two_factor_method === null) || $user->two_factor_confirmed_at !== null, 403);

        $twoFactor->verify($user, $data['code']);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        app(SecurityLog::class)->record($request->user(), 'Two-factor login turned on');

        return to_route('two-factor')
            ->with('status', 'Two-factor login is on.')
            ->with('recovery_codes', $twoFactor->newRecoveryCodes($user));
    }

    public function destroy(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'current_password'],
            'code' => ['required', 'string', 'max:20'],
        ]);
        $twoFactor->verify($request->user(), $data['code']);
        $twoFactor->disable($request->user());

        app(SecurityLog::class)->record($request->user(), 'Two-factor login turned off');

        return to_route('two-factor')->with('status', 'Two-factor login is off.');
    }
}
