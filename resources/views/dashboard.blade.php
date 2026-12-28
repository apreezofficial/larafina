<x-layout title="Dashboard">
    <section class="rounded-xl border border-slate-200 bg-white p-6">
        <p class="text-sm text-slate-500">Balance</p>
        <p class="text-3xl font-semibold">{{ \App\Support\Money::format($wallet->balance) }}</p>
        <div class="mt-4 flex gap-3 text-sm font-medium">
            <a href="{{ route('send') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-white">Send</a>
            <a href="{{ route('fund') }}" class="rounded-lg border border-slate-300 px-4 py-2">Add money</a>
            <a href="{{ route('withdraw') }}" class="rounded-lg border border-slate-300 px-4 py-2">Withdraw</a>
        </div>
    </section>
    <x-entries :entries="$entries" />
</x-layout>
