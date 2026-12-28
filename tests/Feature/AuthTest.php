<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TransactionPin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_signing_up_creates_a_wallet_and_logs_in(): void
    {
        $this->get('/register')->assertOk();

        $this->post('/register', [
            'name' => 'Ada', 'email' => 'Ada@Example.com', 'pin' => '4821', 'is_admin' => '1',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect('/dashboard');

        $user = User::firstWhere('email', 'ada@example.com');
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('4821', $user->pin));
        $this->assertSame(0, $user->wallet->balance);
        $this->get('/dashboard')->assertSee('₦0.00');
    }

    public function test_login_is_limited_after_five_wrong_passwords(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => $user->email, 'password' => 'nope'])->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_the_pin_locks_after_five_wrong_guesses(): void
    {
        $user = User::factory()->create();
        $pin = new TransactionPin;

        foreach (['0000', '0001', '0002', '0003', '0004', '1234'] as $guess) {
            try {
                $pin->verify($user, $guess);
                $this->fail("{$guess} should have been refused.");
            } catch (ValidationException) {
            }
        }

        $this->travel(TransactionPin::LOCK_SECONDS + 1)->seconds();
        $pin->verify($user, '1234');
        $this->assertTrue(true);
    }

    public function test_changing_the_pin_needs_the_password(): void
    {
        $user = User::factory()->create();
        $new = ['pin' => '9999', 'pin_confirmation' => '9999'];

        $this->actingAs($user)->put('/pin', $new + ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->put('/pin', $new + ['password' => 'password'])->assertRedirect('/dashboard');
        $this->assertTrue(Hash::check('9999', $user->fresh()->pin));
    }
}
