<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Sms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PhoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->freezeTime();
        config(['sms.driver' => 'termii', 'sms.termii' => ['key' => 'k', 'sender' => 'App', 'url' => 'https://sms.test']]);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response(['code' => 'ok'])]);
    }

    private function lastCode(): string
    {
        preg_match('/\d{6}/', Http::recorded()->last()[0]['sms'], $found);

        return $found[0];
    }

    private function ask(string $phone = '08012345678'): TestResponse
    {
        return $this->post('/phone', ['phone' => $phone, 'password' => 'password']);
    }

    public function test_a_number_is_saved_only_after_its_code(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $this->actingAs($user)->post('/phone', ['phone' => '08012345678', 'password' => 'wrong'])->assertSessionHasErrors('password');
        $this->ask()->assertSessionHasNoErrors();

        Http::assertSent(fn (Request $r) => $r->url() === 'https://sms.test/api/sms/send' && $r['to'] === '2348012345678');
        $code = $this->lastCode();
        $this->post('/phone/verify', ['code' => $code === '000000' ? '111111' : '000000'])->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->phone);

        $this->post('/phone/verify', ['code' => $code])->assertSessionHasNoErrors();
        $this->assertSame('+2348012345678', $user->fresh()->phone);
        $this->post('/phone/verify', ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_codes_cannot_be_spammed_guessed_or_used_late(): void
    {
        $this->actingAs(User::factory()->create(['password' => 'password']));
        $this->ask();
        $this->ask()->assertSessionHasErrors('code');
        Http::assertSentCount(1);

        $code = $this->lastCode();
        foreach (range(1, 5) as $ignored) {
            $this->post('/phone/verify', ['code' => $code === '000000' ? '111111' : '000000']);
        }
        $this->post('/phone/verify', ['code' => $code])->assertSessionHasErrors('code');

        $this->travel(2)->minutes();
        $this->ask();
        $this->travel(11)->minutes();
        $this->post('/phone/verify', ['code' => $this->lastCode()])->assertSessionHasErrors('code');
    }

    public function test_twilio_is_supported_and_the_log_driver_is_refused_in_production(): void
    {
        config(['sms.driver' => 'twilio', 'sms.twilio' => ['sid' => 'AC1', 'token' => 't', 'from' => '+15550000000']]);
        app(Sms::class)->send('+2348012345678', 'Hi');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/Accounts/AC1/Messages.json') && $r['To'] === '+2348012345678' && $r['Body'] === 'Hi');

        config(['sms.driver' => 'log']);
        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        app(Sms::class)->send('+2348012345678', 'Hi');
    }
}
