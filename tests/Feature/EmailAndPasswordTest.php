<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailAndPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
    }

    public function test_money_pages_need_a_verified_email(): void
    {
        $this->post('/register', [
            'name' => 'Ada', 'email' => 'ada@example.com', 'pin' => '4821',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ]);
        $user = User::sole();
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get('/dashboard')->assertOk();
        foreach (['/send', '/fund'] as $page) {
            $this->get($page)->assertRedirect('/email/verify');
            $this->post($page)->assertRedirect('/email/verify');
        }

        $this->get('/email/verify/'.$user->id.'/'.sha1($user->email))->assertForbidden();
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]))
            ->assertRedirect('/dashboard');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get('/send')->assertOk();
    }

    public function test_a_password_can_be_reset_once(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com']);
        $this->post('/forgot-password', ['email' => 'Ada@Example.com'])->assertSessionHas('status');

        $token = Notification::sent($user, ResetPassword::class)->sole()->token;
        $form = ['token' => $token, 'email' => $user->email, 'password' => 'new-secret-99', 'password_confirmation' => 'new-secret-99'];

        $this->get("/reset-password/{$token}?email={$user->email}")->assertOk()->assertSee('value="ada@example.com"', false);
        $this->post('/reset-password', $form)->assertRedirect('/login');
        $this->assertTrue(Hash::check('new-secret-99', $user->fresh()->password));
        $this->post('/reset-password', $form)->assertSessionHasErrors('email');
    }

    public function test_unknown_emails_get_the_same_answer(): void
    {
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHas('status', 'If that email has an account, a reset link is on its way.');

        Notification::assertNothingSent();
    }
}
