@props(['entries'])
<ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white text-sm">
    @forelse ($entries as $entry)
        @php($other = $entry->transaction->entries->firstWhere('wallet_id', '!=', $entry->wallet_id)?->wallet->user)
        <li class="flex justify-between gap-4 px-4 py-3">
            <div class="min-w-0">
                <p class="truncate font-medium">{{ $other ? ($entry->amount < 0 ? 'To ' : 'From ').$other->name : $entry->transaction->description }}</p>
                <p class="truncate text-slate-500">{{ $entry->created_at->format('j M Y, H:i') }}@if ($other && $entry->transaction->description) · {{ $entry->transaction->description }}@endif</p>
            </div>
            <p class="shrink-0 font-medium {{ $entry->amount > 0 ? 'text-emerald-700' : '' }}">{{ $entry->amount > 0 ? '+' : '' }}{{ \App\Support\Money::format($entry->amount) }}</p>
        </li>
    @empty
        <li class="px-4 py-3 text-slate-500">No transactions yet.</li>
    @endforelse
</ul>
