<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use App\Notifications\SecurityAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
    }

    private function signIn(string $agent): void
    {
        $this->withHeader('User-Agent', $agent)->post('/login', ['email' => 'ada@example.com', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->post('/logout');
    }

    public function test_only_a_new_device_raises_a_sign_in_alert(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => 'password']);

        $this->signIn('Phone');
        $this->signIn('Phone');
        Notification::assertNothingSent();

        $this->signIn('Laptop');
        Notification::assertSentToTimes($user, SecurityAlert::class, 1);
        $this->assertSame(3, Activity::count());
    }

    public function test_security_changes_are_recorded_and_alerted(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'password', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, SecurityAlert::class, fn ($alert) => $alert->event === 'Password changed');
        $this->post('/activity/sign-out-others', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/activity/sign-out-others', ['password' => 'new-secret-1'])->assertRedirect('/activity');
        $this->get('/activity')->assertSee('Password changed')->assertSee('Other devices signed out');
    }

    public function test_pages_send_security_headers(): void
    {
        $this->get('/')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $this->actingAs(User::factory()->create())->get('/dashboard')->headers->get('Cache-Control'));
    }
}
