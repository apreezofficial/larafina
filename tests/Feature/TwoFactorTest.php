<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->freezeTime();
        $this->user = User::factory()->create(['email' => 'ada@example.com', 'password' => 'secret-pass-1']);
    }

    private function code(): string
    {
        return Totp::code($this->user->fresh()->two_factor_secret, intdiv(now()->timestamp, 30));
    }

    /** @return list<string> the recovery codes */
    private function enable(): array
    {
        $this->actingAs($this->user)->post('/two-factor', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/two-factor', ['password' => 'secret-pass-1'])->assertRedirect('/two-factor');
        $this->get('/two-factor')->assertSee($this->user->fresh()->two_factor_secret)->assertSee('<svg', false);
        $this->post('/two-factor/confirm', ['code' => $this->code()])->assertRedirect('/two-factor');
        $codes = session('recovery_codes');
        $this->post('/logout');
        $this->travel(1)->minutes();

        return $codes;
    }

    private function login(): void
    {
        $this->post('/login', ['email' => 'ada@example.com', 'password' => 'secret-pass-1'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
    }

    public function test_codes_match_the_published_test_vectors(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame('287082', Totp::code($secret, intdiv(59, 30)));
        $this->assertSame('081804', Totp::code($secret, intdiv(1111111109, 30)));
        $this->assertSame('279037', Totp::code($secret, intdiv(2000000000, 30)));
    }

    public function test_the_password_alone_does_not_log_in_and_a_code_works_once(): void
    {
        $this->enable();
        $this->login();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->post('/two-factor-challenge', ['code' => $this->code() === '000000' ? '111111' : '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = $this->code();
        $this->post('/two-factor-challenge', ['code' => $code])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->user);

        $this->post('/logout');
        $this->login();
        $this->post('/two-factor-challenge', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_recovery_code_works_once(): void
    {
        $code = $this->enable()[0];
        $this->login();
        $this->post('/two-factor-challenge', ['code' => $code])->assertRedirect('/dashboard');

        $this->post('/logout');
        $this->login();
        $this->post('/two-factor-challenge', ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_guessing_is_limited_and_the_step_expires(): void
    {
        $this->enable();
        $this->login();
        foreach (range(1, 5) as $ignored) {
            $this->post('/two-factor-challenge', ['code' => 'nope']);
        }
        $this->post('/two-factor-challenge', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->travel(6)->minutes();
        $this->post('/two-factor-challenge', ['code' => $this->code()])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_turning_it_off_needs_password_and_code(): void
    {
        $this->enable();
        $this->actingAs($this->user->fresh())->delete('/two-factor', ['password' => 'secret-pass-1', 'code' => 'nope'])->assertSessionHasErrors('code');
        $this->delete('/two-factor', ['password' => 'secret-pass-1', 'code' => $this->code()])->assertRedirect('/two-factor');

        $this->assertNull($this->user->fresh()->two_factor_secret);
    }
}
