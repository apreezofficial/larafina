<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use App\Payments\Gateways;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class WalletPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $ada;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ada = User::factory()->create(['name' => 'Ada']);
    }

    private function fund(User $user, string $amount): Payment
    {
        $this->actingAs($user)->post('/fund', ['amount' => $amount, 'gateway' => 'fake'])->assertRedirect();
        $payment = Payment::query()->latest('id')->first();
        $this->post(route('fake.pay', $payment))->assertRedirect(route('payments.callback', $payment));
        $this->get(route('payments.callback', $payment))->assertRedirect('/dashboard');

        return $payment;
    }

    public function test_adding_money_credits_once_and_only_after_payment(): void
    {
        $this->actingAs($this->ada)->post('/fund', ['amount' => '100', 'gateway' => 'fake']);
        $unpaid = Payment::first();
        $this->get(route('payments.callback', $unpaid));
        $this->assertSame(0, $this->ada->wallet->fresh()->balance);

        $paid = $this->fund($this->ada, '1500.50');
        $this->get(route('payments.callback', $paid));

        $this->assertSame(150050, $this->ada->wallet->fresh()->balance);
        $this->assertSame([], (new Ledger)->check());
    }

    public function test_one_user_cannot_touch_another_users_payment(): void
    {
        $payment = $this->fund($this->ada, '10');

        $this->actingAs(User::factory()->create());
        $this->get(route('payments.callback', $payment))->assertNotFound();
        $this->get(route('fake.checkout', $payment))->assertNotFound();
        $this->post(route('fake.pay', $payment))->assertNotFound();
    }

    public function test_the_fake_provider_is_refused_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        $this->app->make(Gateways::class)->get('fake');
    }

    public function test_sending_money_needs_the_pin_and_runs_once(): void
    {
        $bola = User::factory()->create(['name' => 'Bola']);
        $this->fund($this->ada, '50');
        $form = ['email' => $bola->email, 'amount' => '20', 'note' => 'Lunch', 'pin' => '1234', 'key' => (string) Str::uuid()];

        $this->post('/send', ['pin' => '0000'] + $form)->assertSessionHasErrors('pin');
        $this->assertNull(session()->getOldInput('pin'));
        $this->post('/send', ['amount' => '51'] + $form)->assertSessionHasErrors('amount');
        $this->post('/send', ['email' => $this->ada->email] + $form)->assertSessionHasErrors('amount');
        $this->post('/send', ['email' => 'nobody@example.com'] + $form)->assertSessionHasErrors('email');
        $this->assertSame(5000, $this->ada->wallet->fresh()->balance);

        $this->post('/send', $form)->assertRedirect('/dashboard');
        $this->post('/send', $form)->assertRedirect('/dashboard');

        $this->assertSame(3000, $this->ada->wallet->fresh()->balance);
        $this->assertSame(2000, $bola->wallet->fresh()->balance);
        $this->actingAs($this->ada->fresh())->get('/dashboard')->assertSee('To Bola')->assertSee('₦30.00');
        $this->actingAs($bola)->get('/history')->assertSee('From Ada')->assertSee('Lunch');
    }

    public function test_only_admins_see_the_admin_page(): void
    {
        $this->fund($this->ada, '5');
        $this->get('/admin')->assertForbidden();

        $this->artisan('user:admin', ['email' => $this->ada->email])->assertSuccessful();

        $this->actingAs($this->ada->fresh())->get('/admin')->assertOk()->assertSee('Funding → Ada', false);
        $this->get('/send')->assertOk();
        $this->get('/fund')->assertOk();
    }
}
