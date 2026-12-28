<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GatewayTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret';

    private const HOOK = 'test-hook';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();

        config(['wallet.gateways' => ['paystack', 'flutterwave', 'bachs', 'stripe']]);
        foreach (config('wallet.gateways') as $name) {
            config(["services.{$name}" => ['secret' => self::SECRET, 'webhook_secret' => self::HOOK]]);
        }

        $this->user = User::factory()->create();
    }

    public static function gateways(): array
    {
        return [['paystack'], ['flutterwave'], ['bachs'], ['stripe']];
    }

    /** What the gateway's API says once ₦1,500.50 has been paid. */
    private function paidResponse(string $gateway, string $reference): array
    {
        return match ($gateway) {
            'paystack' => ['data' => ['status' => 'success', 'reference' => $reference, 'currency' => 'NGN', 'amount' => 150050]],
            'flutterwave' => ['data' => ['status' => 'successful', 'tx_ref' => $reference, 'currency' => 'NGN', 'amount' => 1500.5]],
            'bachs' => ['status' => 'completed', 'payment_status' => 'succeeded', 'reference' => $reference, 'currency' => 'NGN', 'amount' => '1500.50'],
            'stripe' => ['status' => 'complete', 'payment_status' => 'paid', 'client_reference_id' => $reference, 'currency' => 'ngn', 'amount_total' => 150050],
        };
    }

    private function start(string $gateway): Payment
    {
        Http::fake(['*' => Http::response([
            'data' => ['authorization_url' => 'https://pay.test/x', 'link' => 'https://pay.test/x'],
            'checkout_url' => 'https://pay.test/x', 'checkout_id' => 'chk_1', 'url' => 'https://pay.test/x', 'id' => 'cs_1',
        ])]);

        $this->actingAs($this->user)->post('/fund', ['amount' => '1500.50', 'gateway' => $gateway])->assertRedirect('https://pay.test/x');

        return Payment::sole();
    }

    private function fakeLookup(array $response, int $status = 200): void
    {
        // Laravel keeps earlier fakes, so start from a clean client.
        $this->app->forgetInstance(Factory::class);
        Http::clearResolvedInstances();
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response($response, $status)]);
    }

    private function webhook(string $gateway, string $reference, ?string $secret = null): TestResponse
    {
        $body = json_encode(match ($gateway) {
            'paystack' => ['event' => 'charge.success', 'data' => ['reference' => $reference]],
            'flutterwave' => ['event' => 'charge.completed', 'data' => ['tx_ref' => $reference]],
            'bachs' => ['type' => 'collection.succeeded', 'data' => ['reference' => $reference]],
            'stripe' => ['type' => 'checkout.session.completed', 'data' => ['object' => ['client_reference_id' => $reference]]],
        });
        $time = now()->timestamp;
        $signed = "t={$time},v1=".hash_hmac('sha256', "{$time}.{$body}", $secret ?? self::HOOK);

        $headers = match ($gateway) {
            'paystack' => ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, $secret ?? self::SECRET)],
            'flutterwave' => ['HTTP_VERIF_HASH' => $secret ?? self::HOOK],
            'bachs' => ['HTTP_X_BACHS_SIGNATURE_V2' => $signed],
            'stripe' => ['HTTP_STRIPE_SIGNATURE' => $signed],
        };

        return $this->call('POST', "/webhooks/{$gateway}", server: $headers + ['CONTENT_TYPE' => 'application/json'], content: $body);
    }

    private function balance(): int
    {
        return $this->user->wallet->fresh()->balance;
    }

    #[DataProvider('gateways')]
    public function test_checkout_sends_the_right_amount_and_reference(string $gateway): void
    {
        $payment = $this->start($gateway);

        Http::assertSent(function (Request $request) use ($gateway, $payment) {
            $data = $request->data();

            return $request->hasHeader('Authorization', 'Bearer '.self::SECRET) && match ($gateway) {
                'paystack' => $data['amount'] === 150050 && $data['reference'] === $payment->reference,
                'flutterwave' => $data['amount'] === '1500.50' && $data['tx_ref'] === $payment->reference,
                'bachs' => $data['pricing']['amount'] === '1500.50' && $data['reference'] === $payment->reference,
                'stripe' => (int) $data['line_items'][0]['price_data']['unit_amount'] === 150050 && $data['client_reference_id'] === $payment->reference,
            };
        });
    }

    #[DataProvider('gateways')]
    public function test_a_webhook_and_the_callback_credit_once(string $gateway): void
    {
        $payment = $this->start($gateway);
        $this->fakeLookup($this->paidResponse($gateway, $payment->reference));
        auth()->logout();

        $this->webhook($gateway, $payment->reference)->assertNoContent();
        $this->webhook($gateway, $payment->reference)->assertNoContent();
        $this->actingAs($this->user)->get(route('payments.callback', $payment))->assertRedirect('/dashboard');

        $this->assertSame(150050, $this->balance());
        $this->assertSame([], (new Ledger)->check());
    }

    #[DataProvider('gateways')]
    public function test_a_forged_webhook_is_refused(string $gateway): void
    {
        $payment = $this->start($gateway);
        $this->fakeLookup($this->paidResponse($gateway, $payment->reference));

        $this->webhook($gateway, $payment->reference, 'wrong')->assertUnauthorized();
        $this->assertSame(0, $this->balance());
    }

    #[DataProvider('gateways')]
    public function test_nothing_is_credited_unless_the_api_confirms_the_exact_amount(string $gateway): void
    {
        $payment = $this->start($gateway);
        $short = $this->paidResponse($gateway, $payment->reference);
        array_walk_recursive($short, function (&$value) {
            $value = match ($value) {
                150050 => 100, 1500.5, '1500.50' => 1, default => $value,
            };
        });

        foreach ([[$short, 200], [$this->paidResponse($gateway, 'someone-else'), 200], [[], 404]] as [$response, $status]) {
            $this->fakeLookup($response, $status);
            $this->webhook($gateway, $payment->reference)->assertNoContent();
            $this->assertSame(0, $this->balance());
        }

        // An outage is an error, so the gateway sends the webhook again.
        $this->fakeLookup([], 500);
        $this->webhook($gateway, $payment->reference)->assertServerError();
        $this->assertSame(0, $this->balance());
    }

    public function test_paystack_fees_paid_by_the_customer_do_not_block_credit(): void
    {
        $payment = $this->start('paystack');
        $response = $this->paidResponse('paystack', $payment->reference);
        $response['data']['requested_amount'] = 150050;
        $response['data']['amount'] = 152400;
        $this->fakeLookup($response);

        $this->webhook('paystack', $payment->reference)->assertNoContent();
        $this->assertSame(150050, $this->balance());
    }

    public function test_a_gateway_with_no_secret_cannot_be_forged(): void
    {
        config(['services.stripe.webhook_secret' => null]);

        $this->webhook('stripe', 'anything', '')->assertServerError();
    }

    public function test_only_enabled_gateways_are_offered(): void
    {
        config(['wallet.gateways' => ['paystack', 'fake']]);

        $this->actingAs($this->user)->get('/fund')->assertSee('Paystack')->assertSee('Test payment')->assertDontSee('Stripe');
        $this->post('/fund', ['amount' => '100', 'gateway' => 'stripe'])->assertSessionHasErrors('gateway');

        $this->app['env'] = 'production';
        $this->get('/fund')->assertDontSee('Test payment');
    }
}
