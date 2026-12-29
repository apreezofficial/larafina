<x-layout title="Receipt">
    <section class="rounded-3xl border border-slate-200 bg-white p-6">
        <p class="text-center text-sm text-slate-500">{{ $entry->amount > 0 ? 'Received' : 'Paid' }}</p>
        <p class="text-center text-4xl font-semibold tracking-tight">{{ \App\Support\Money::format(abs($entry->amount)) }}</p>
        <dl class="mt-6 divide-y divide-slate-100 text-sm">
            @foreach (array_filter([
                $entry->amount > 0 ? 'From' : 'To' => $other?->name,
                'Details' => $entry->transaction->description,
                'Type' => ucfirst($entry->transaction->type),
                'Date' => $entry->created_at->format('j M Y, H:i'),
                'Balance after' => \App\Support\Money::format($entry->balance_after),
                'Reference' => 'TXN-'.str_pad((string) $entry->transaction_id, 8, '0', STR_PAD_LEFT),
            ]) as $label => $value)
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-slate-500">{{ $label }}</dt>
                    <dd class="text-right font-medium">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
    <p class="text-center text-sm"><a href="{{ route('history') }}" class="underline">History</a></p>
</x-layout>
