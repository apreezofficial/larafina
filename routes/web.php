<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FakeCheckoutController;
use App\Http\Controllers\FundingController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\PhoneController;
use App\Http\Controllers\PinController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? to_route('dashboard') : view('welcome'))->name('home');

// Called by the gateways. Each request is checked by signature, not by session.
Route::post('webhooks/{gateway}', WebhookController::class)->whereIn('gateway', ['paystack', 'flutterwave', 'bachs', 'stripe'])->name('webhooks');

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:6,1');
    Route::get('login', [SessionController::class, 'create'])->name('login');
    Route::post('login', [SessionController::class, 'store']);
    Route::get('two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:10,1');
    Route::post('two-factor-challenge/resend', [TwoFactorChallengeController::class, 'resend'])->middleware('throttle:6,1')->name('two-factor.resend');
    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('email/verification-notification', [EmailVerificationController::class, 'send'])->middleware('throttle:6,1')->name('verification.send');

    Route::middleware('verified')->group(function () {
        Route::get('withdraw', [WithdrawalController::class, 'create'])->name('withdraw');
        Route::post('withdraw', [WithdrawalController::class, 'store'])->middleware('throttle:10,1');
        Route::get('send', [TransferController::class, 'create'])->name('send');
        Route::post('send', [TransferController::class, 'store'])->middleware('throttle:10,1');
        Route::get('fund', [FundingController::class, 'create'])->name('fund');
        Route::post('fund', [FundingController::class, 'store'])->middleware('throttle:10,1');
    });

    Route::post('logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('history', HistoryController::class)->name('history');
    Route::get('transactions/{transaction}', TransactionController::class)->name('transactions.show');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile');
    Route::get('activity', [ActivityController::class, 'index'])->name('activity');
    Route::post('activity/sign-out-others', [ActivityController::class, 'signOutOthers'])->middleware('throttle:6,1')->name('activity.sign-out-others');
    Route::post('phone', [PhoneController::class, 'send'])->middleware('throttle:6,1')->name('phone.send');
    Route::post('phone/verify', [PhoneController::class, 'verify'])->middleware('throttle:10,1')->name('phone.verify');
    Route::put('profile', [ProfileController::class, 'update']);
    Route::put('profile/password', [ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');
    Route::get('payments/{payment}/callback', [FundingController::class, 'callback'])->name('payments.callback');
    Route::get('payments/{payment}/fake', [FakeCheckoutController::class, 'show'])->name('fake.checkout');
    Route::post('payments/{payment}/fake', [FakeCheckoutController::class, 'pay'])->name('fake.pay');
    Route::middleware('admin')->group(function () {
        Route::get('admin', AdminController::class)->name('admin');
        Route::post('admin/withdrawals/{withdrawal}/paid', [WithdrawalController::class, 'paid'])->name('admin.withdrawals.paid');
        Route::post('admin/withdrawals/{withdrawal}/reject', [WithdrawalController::class, 'reject'])->name('admin.withdrawals.reject');
    });
    Route::get('two-factor', [TwoFactorController::class, 'show'])->name('two-factor');
    Route::post('two-factor', [TwoFactorController::class, 'store'])->middleware('throttle:6,1');
    Route::post('two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('two-factor.confirm');
    Route::delete('two-factor', [TwoFactorController::class, 'destroy'])->middleware('throttle:6,1');
    Route::post('two-factor/send', [TwoFactorController::class, 'send'])->middleware('throttle:6,1')->name('two-factor.send');
    Route::post('two-factor/cancel', [TwoFactorController::class, 'cancel'])->name('two-factor.cancel');
    Route::get('pin', [PinController::class, 'edit'])->name('pin.edit');
    Route::put('pin', [PinController::class, 'update'])->middleware('throttle:6,1')->name('pin.update');
});
