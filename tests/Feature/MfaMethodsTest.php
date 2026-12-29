<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\OneTimeCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MfaMethodsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->freezeTime();
        Notification::fake();
        config(['sms.driver' => 'termii', 'sms.termii' => ['key' => 'k', 'sender' => 'App', 'url' => 'https://sms.test']]);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response(['code' => 'ok'])]);
    }

    private function lastCode(string $method, User $user): string
    {
        $text = $method === 'sms'
            ? Http::recorded()->last()[0]['sms']
            : Notification::sent($user, OneTimeCode::class)->last()->message;
        preg_match('/\d{6}/', $text, $found);

        return $found[0];
    }

    public static function methods(): array
    {
        return [['sms'], ['email']];
    }

    #[DataProvider('methods')]
    public function test_login_needs_the_sent_code(string $method): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => 'password']);
        $user->forceFill(['phone' => '+2348012345678'])->save();

        $this->actingAs($user)->post('/two-factor', ['password' => 'password', 'method' => $method])->assertRedirect('/two-factor');
        $this->get('/two-factor')->assertOk()->assertSee('Turn on');
        $this->post('/two-factor/confirm', ['code' => $this->lastCode($method, $user)])->assertSessionHas('recovery_codes');
        $this->post('/logout');
        $this->travel(2)->minutes();

        $this->post('/login', ['email' => 'ada@example.com', 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $code = $this->lastCode($method, $user);
        $this->post('/two-factor-challenge', ['code' => $code === '000000' ? '111111' : '000000'])->assertSessionHasErrors('code');
        $this->post('/two-factor-challenge', ['code' => $code])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_sms_needs_a_verified_phone(): void
    {
        $this->actingAs(User::factory()->create(['password' => 'password']))
            ->post('/two-factor', ['password' => 'password', 'method' => 'sms'])
            ->assertSessionHasErrors('method');
    }

    public function test_a_recovery_code_still_works_when_sms_is_down(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => 'password']);
        $user->forceFill(['phone' => '+2348012345678', 'two_factor_method' => 'sms', 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => [hash('sha256', 'abcde12345')]])->save();
        config(['sms.termii.url' => 'https://down.test']);
        Http::swap(new Factory);
        Http::fake(['*' => Http::response([], 500)]);

        $this->post('/login', ['email' => 'ada@example.com', 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->post('/two-factor-challenge', ['code' => 'abcde12345'])->assertRedirect('/dashboard');
    }
}
