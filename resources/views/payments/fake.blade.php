<x-layout title="Test checkout">
    <h1 class="text-2xl font-semibold">Test checkout</h1>
    <p class="text-sm text-slate-500">No real money moves.</p>
    <form method="post" action="{{ route('fake.pay', $payment) }}">
        @csrf
        <x-button>Pay {{ \App\Support\Money::format($payment->amount) }}</x-button>
    </form>
</x-layout>
