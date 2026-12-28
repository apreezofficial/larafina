<x-layout title="Dashboard">
    <section class="rounded-xl border border-slate-200 bg-white p-6">
        <p class="text-sm text-slate-500">Balance</p>
        <p class="text-3xl font-semibold">{{ \App\Support\Money::format($wallet->balance) }}</p>
    </section>
</x-layout>
