<x-layout title="Add money">
    <h1 class="text-2xl font-semibold">Add money</h1>
    @if ($gateways === [])
        <p class="text-sm text-slate-500">Payments are not set up yet.</p>
    @else
        <form method="post" action="{{ route('fund') }}" class="space-y-4">
            @csrf
            <x-field name="amount" label="Amount (₦)" inputmode="decimal" required autofocus />
            @if (count($gateways) === 1)
                <input type="hidden" name="gateway" value="{{ array_key_first($gateways) }}">
            @else
                <fieldset class="space-y-2 text-sm">
                    <legend class="font-medium">Pay with</legend>
                    @foreach ($gateways as $name => $gateway)
                        <label class="flex items-center gap-2">
                            <input type="radio" name="gateway" value="{{ $name }}" @checked(old('gateway', array_key_first($gateways)) === $name)>
                            {{ $gateway->label() }}
                        </label>
                    @endforeach
                </fieldset>
            @endif
            <x-button>Continue</x-button>
        </form>
    @endif
</x-layout>
