<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WithdrawalTest extends TestCase
{
    use RefreshDatabase;

    private User $ada;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['wallet.fees.withdrawal' => '50']);
        $this->ada = User::factory()->create();
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();
        (new Ledger)->move(Wallet::system(Wallet::FUNDING), $this->ada->wallet, 100_000, 'funding', 'f');
    }

    private function form(array $changes = []): array
    {
        return $changes + [
            'amount' => '500', 'bank_name' => 'GTBank', 'account_number' => '0123456789',
            'account_name' => 'Ada Obi', 'pin' => '1234', 'key' => (string) Str::uuid(),
        ];
    }

    private function balance(): int
    {
        return $this->ada->wallet->fresh()->balance;
    }

    private function request(): Withdrawal
    {
        $form = $this->form();
        $this->actingAs($this->ada)->post('/withdraw', $form)->assertRedirect('/withdraw');
        $this->post('/withdraw', $form)->assertRedirect('/withdraw');

        return Withdrawal::sole();
    }

    public function test_a_request_holds_the_money_once(): void
    {
        $this->actingAs($this->ada)->post('/withdraw', $this->form(['pin' => '0000']))->assertSessionHasErrors('pin');
        $this->post('/withdraw', $this->form(['amount' => '960']))->assertSessionHasErrors('amount');
        $this->post('/withdraw', $this->form(['account_number' => '123']))->assertSessionHasErrors('account_number');
        $this->assertSame(0, Withdrawal::count());
        $this->assertSame(100_000, $this->balance());

        $this->request();

        $this->assertSame(100_000 - 50_000 - 5_000, $this->balance());
        $this->assertSame(55_000, Wallet::system(Wallet::HELD)->balance);
        $this->get('/withdraw')->assertOk()->assertSee('Pending');
        $this->get('/history')->assertSee('Withdrawal to GTBank ••••6789');
    }

    public function test_paying_sends_the_money_out_and_cannot_be_undone(): void
    {
        $withdrawal = $this->request();
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('0123456789');

        $this->post(route('admin.withdrawals.paid', $withdrawal))->assertRedirect('/admin');
        $this->post(route('admin.withdrawals.reject', $withdrawal))->assertSessionHas('status', 'This withdrawal is already paid.');

        $this->assertSame(45_000, $this->balance());
        $this->assertSame(0, Wallet::system(Wallet::HELD)->balance);
        $this->assertSame(50_000, Wallet::system(Wallet::BANK)->balance);
        $this->assertSame(5_000, Wallet::system(Wallet::FEES)->balance);
        $this->assertSame([], (new Ledger)->check());
    }

    public function test_rejecting_refunds_amount_and_fee_once(): void
    {
        $withdrawal = $this->request();
        $this->actingAs($this->admin)->post(route('admin.withdrawals.reject', $withdrawal));
        $this->post(route('admin.withdrawals.reject', $withdrawal));
        $this->post(route('admin.withdrawals.paid', $withdrawal));

        $this->assertSame(100_000, $this->balance());
        $this->assertSame('rejected', $withdrawal->fresh()->status);
        $this->assertSame([], (new Ledger)->check());
    }

    public function test_only_admins_can_decide(): void
    {
        $withdrawal = $this->request();

        $this->post(route('admin.withdrawals.paid', $withdrawal))->assertForbidden();
        $this->post(route('admin.withdrawals.reject', $withdrawal))->assertForbidden();
        $this->assertSame('pending', $withdrawal->fresh()->status);
    }
}
