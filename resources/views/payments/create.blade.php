<x-layout title="Add money">
    <h1 class="text-2xl font-semibold">Add money</h1>
    <form method="post" action="{{ route('fund') }}" class="space-y-4">
        @csrf
        <x-field name="amount" label="Amount (₦)" inputmode="decimal" required autofocus />
        <x-button>Continue</x-button>
    </form>
</x-layout>
