<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use App\Services\Ledger;
use App\Services\SendMoney;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_fee_is_charged_once_with_the_transfer(): void
    {
        config(['wallet.fees.transfer' => '10.50']);
        [$ada, $bola] = User::factory()->count(2)->create();
        (new Ledger)->move(Wallet::system(Wallet::FUNDING), $ada->wallet, 10_000, 'funding', 'f');
        $money = app(SendMoney::class);

        $money->send($ada->wallet, $bola->wallet, 5_000, 'k');
        config(['wallet.fees.transfer' => '20']);
        $money->send($ada->wallet, $bola->wallet, 5_000, 'k');

        $this->assertSame(10_000 - 5_000 - 1_050, $ada->wallet->fresh()->balance);
        $this->assertSame(5_000, $bola->wallet->fresh()->balance);
        $this->assertSame(1_050, Wallet::system(Wallet::FEES)->balance);

        // Enough for the amount but not the fee: nothing moves.
        $this->actingAs($ada)->post('/send', ['email' => $bola->email, 'amount' => '39.50', 'pin' => '1234', 'key' => (string) Str::uuid()])
            ->assertSessionHasErrors('amount');
        $this->assertSame(3_950, $ada->wallet->fresh()->balance);
        $this->assertSame([], (new Ledger)->check());
    }
}
