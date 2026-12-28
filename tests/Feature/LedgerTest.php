<?php

namespace Tests\Feature;

use App\Exceptions\LedgerException;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LedgerTest extends TestCase
{
    use RefreshDatabase;

    private Ledger $ledger;

    private Wallet $ada;

    private Wallet $bola;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ledger = new Ledger;
        $this->ada = User::factory()->create()->wallet;
        $this->bola = User::factory()->create()->wallet;
        $this->ledger->move(Wallet::system(Wallet::FUNDING), $this->ada, 1000, 'funding', 'fund-1');
    }

    public function test_a_transfer_debits_one_wallet_and_credits_the_other(): void
    {
        $transaction = $this->ledger->move($this->ada, $this->bola, 400, 'transfer', 'k1');

        $this->assertSame(600, $this->ada->fresh()->balance);
        $this->assertSame(400, $this->bola->fresh()->balance);
        $this->assertSame(0, (int) $transaction->entries()->sum('amount'));
        $this->assertSame([], $this->ledger->check());
    }

    public function test_overspending_changes_nothing(): void
    {
        try {
            $this->ledger->move($this->ada, $this->bola, 1001, 'transfer', 'k1');
            $this->fail('Expected a LedgerException.');
        } catch (LedgerException $e) {
            $this->assertSame('Insufficient balance.', $e->getMessage());
        }

        $this->assertSame(1000, $this->ada->fresh()->balance);
        $this->assertSame(0, $this->bola->fresh()->balance);
        $this->assertSame(1, Transaction::count());
        $this->assertSame([], $this->ledger->check());
    }

    public function test_the_same_key_moves_money_once(): void
    {
        $first = $this->ledger->move($this->ada, $this->bola, 400, 'transfer', 'k1');
        $second = $this->ledger->move($this->ada, $this->bola, 400, 'transfer', 'k1');

        $this->assertTrue($first->is($second));
        $this->assertSame(600, $this->ada->fresh()->balance);

        $this->expectException(LedgerException::class);
        $this->ledger->move($this->ada, $this->bola, 500, 'transfer', 'k1');
    }

    public function test_bad_moves_are_rejected(): void
    {
        foreach ([[$this->ada, 10], [$this->bola, 0], [$this->bola, -5]] as [$to, $amount]) {
            try {
                $this->ledger->move($this->ada, $to, $amount, 'transfer', "k{$amount}");
                $this->fail('Expected a LedgerException.');
            } catch (LedgerException) {
                $this->assertSame(1000, $this->ada->fresh()->balance);
            }
        }
    }

    public function test_the_check_command_reports_a_tampered_balance(): void
    {
        $this->artisan('ledger:check')->assertSuccessful();

        Wallet::query()->whereKey($this->ada->id)->update(['balance' => 999999]);

        $this->artisan('ledger:check')->assertFailed();
    }
}
