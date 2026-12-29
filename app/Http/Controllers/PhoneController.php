<?php

namespace App\Http\Controllers;

use App\Services\Otp;
use App\Services\SecurityLog;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PhoneController extends Controller
{
    public function send(Request $request, Otp $otp): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'current_password'],
        ]);
        $phone = Phone::normalize($data['phone'])
            ?? throw ValidationException::withMessages(['phone' => 'Enter a valid phone number.']);

        $otp->send($request->user(), 'phone', 'sms', $phone);

        return to_route('profile')->with('status', "Code sent to {$phone}.")->with('verifying_phone', true);
    }

    public function verify(Request $request, Otp $otp): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $phone = $otp->check($request->user(), 'phone', $data['code']);

        if ($phone === null) {
            $request->session()->flash('verifying_phone', true);

            throw ValidationException::withMessages(['code' => 'Wrong or expired code.']);
        }

        $request->user()->forceFill(['phone' => $phone])->save();

        app(SecurityLog::class)->record($request->user(), 'Phone number changed');

        return to_route('profile')->with('status', 'Phone verified.');
    }
}
