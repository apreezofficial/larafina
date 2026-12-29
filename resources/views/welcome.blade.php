<x-layout title="Welcome" wide>
    <section class="rounded-3xl bg-slate-900 px-6 py-16 text-center text-white sm:py-24">
        <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">Your money, moving.</h1>
        <p class="mt-4 text-slate-300">Add money, send it and withdraw to your bank.</p>
        <div class="mt-8 flex justify-center gap-3 text-sm font-medium">
            <a href="{{ route('register') }}" class="rounded-lg bg-emerald-500 px-5 py-2.5 text-slate-900">Create account</a>
            <a href="{{ route('login') }}" class="rounded-lg border border-slate-600 px-5 py-2.5">Log in</a>
        </div>
    </section>
    <ul class="grid gap-4 sm:grid-cols-3">
        @foreach ([
            'Add money' => 'Pay by card or bank transfer.',
            'Send' => 'To anyone with an account, confirmed by your PIN.',
            'Stay safe' => 'Two-factor login and a receipt for every transaction.',
        ] as $heading => $line)
            <li class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-semibold">{{ $heading }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $line }}</p>
            </li>
        @endforeach
    </ul>
</x-layout>
