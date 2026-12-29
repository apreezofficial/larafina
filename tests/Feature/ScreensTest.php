<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ScreensTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_get_a_front_page_and_users_their_dashboard(): void
    {
        $this->get('/')->assertOk()->assertSee('Create account');
        $this->actingAs(User::factory()->create())->get('/')->assertRedirect('/dashboard');
    }

    public function test_receipts_are_private_and_history_filters(): void
    {
        [$ada, $bola, $eve] = User::factory()->count(3)->create();
        $ledger = new Ledger;
        $ledger->move(Wallet::system(Wallet::FUNDING), $ada->wallet, 100_000, 'funding', 'f', 'Top up');
        $sent = $ledger->move($ada->wallet, $bola->wallet, 30_000, 'transfer', 't', 'Lunch');

        $this->actingAs($ada)->get('/dashboard')->assertSeeInOrder(['In this month', '₦1,000.00', 'Out this month', '₦300.00']);
        $this->get('/history?show=in')->assertSee('Top up')->assertDontSee('Lunch');
        $this->get('/history?show=out')->assertSee('Lunch')->assertDontSee('Top up');
        $this->get("/transactions/{$sent->id}")->assertOk()->assertSee($bola->name)->assertSee('₦700.00');
        $this->actingAs($bola)->get("/transactions/{$sent->id}")->assertOk()->assertSee($ada->name)->assertDontSee('₦700.00');
        $this->actingAs($eve)->get("/transactions/{$sent->id}")->assertNotFound();
    }

    public function test_name_and_password_can_be_changed(): void
    {
        $user = User::factory()->create(['password' => 'first-pass-1']);
        $this->actingAs($user)->put('/profile', ['name' => 'New Name'])->assertRedirect('/profile');

        $form = ['password' => 'second-pass-2', 'password_confirmation' => 'second-pass-2'];
        $this->put('/profile/password', $form + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->put('/profile/password', $form + ['current_password' => 'first-pass-1'])->assertRedirect('/profile');

        $this->assertSame('New Name', $user->fresh()->name);
        $this->assertTrue(Hash::check('second-pass-2', $user->fresh()->password));
        $this->get('/profile')->assertOk();
    }
}
