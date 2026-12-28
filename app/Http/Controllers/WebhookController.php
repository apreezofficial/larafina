<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Payments\Gateways;
use App\Services\FundWallet;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, Gateways $gateways, FundWallet $fund): Response
    {
        abort_if($gateway === 'fake', 404);

        $provider = $gateways->get($gateway);
        $reference = $provider->webhookReference($request);

        $payment = $reference === null ? null : Payment::query()->where('reference', $reference)->where('gateway', $gateway)->first();

        // The webhook only says where to look; the gateway's API says whether it was paid.
        if ($payment !== null && $payment->status === 'pending' && $provider->isPaid($payment)) {
            $fund->credit($payment);
        }

        return response()->noContent();
    }
}
