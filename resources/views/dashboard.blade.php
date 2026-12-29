<x-layout title="Dashboard">
    <section class="rounded-3xl bg-slate-900 p-6 text-white">
        <p class="text-sm text-slate-400">Balance</p>
        <p class="text-4xl font-semibold tracking-tight">{{ \App\Support\Money::format($wallet->balance) }}</p>
        <div class="mt-6 grid grid-cols-3 gap-2 text-center text-sm font-medium">
            <a href="{{ route('fund') }}" class="rounded-lg bg-emerald-500 py-2.5 text-slate-900">Add money</a>
            <a href="{{ route('send') }}" class="rounded-lg bg-slate-700 py-2.5">Send</a>
            <a href="{{ route('withdraw') }}" class="rounded-lg bg-slate-700 py-2.5">Withdraw</a>
        </div>
    </section>

    <dl class="grid grid-cols-2 gap-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <dt class="text-sm text-slate-500">In this month</dt>
            <dd class="text-xl font-semibold text-emerald-700">{{ \App\Support\Money::format($moneyIn) }}</dd>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <dt class="text-sm text-slate-500">Out this month</dt>
            <dd class="text-xl font-semibold">{{ \App\Support\Money::format($moneyOut) }}</dd>
        </div>
    </dl>

    @if (auth()->user()->two_factor_confirmed_at === null)
        <a href="{{ route('two-factor') }}" class="flex justify-between rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900">
            <span>Turn on two-factor login</span><span aria-hidden="true">→</span>
        </a>
    @endif

    <section class="space-y-3">
        <div class="flex items-baseline justify-between">
            <h2 class="font-semibold">Recent</h2>
            <a href="{{ route('history') }}" class="text-sm text-slate-500">See all</a>
        </div>
        <x-entries :entries="$entries" />
    </section>
</x-layout>
