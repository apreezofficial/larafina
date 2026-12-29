@props(['entries'])
<ul class="divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white text-sm">
    @forelse ($entries as $entry)
        @php($other = $entry->transaction->entries->firstWhere('wallet_id', '!=', $entry->wallet_id)?->wallet->user)
        <li>
            <a href="{{ route('transactions.show', $entry->transaction_id) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-50">
                <span aria-hidden="true" @class(['grid size-9 shrink-0 place-items-center rounded-full', 'bg-emerald-50 text-emerald-700' => $entry->amount > 0, 'bg-slate-100 text-slate-600' => $entry->amount < 0])>{{ $entry->amount > 0 ? '↓' : '↑' }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-medium">{{ $other ? ($entry->amount < 0 ? 'To ' : 'From ').$other->name : $entry->transaction->description }}</span>
                    <span class="block truncate text-slate-500">{{ $entry->created_at->format('j M Y, H:i') }}@if ($other && $entry->transaction->description) · {{ $entry->transaction->description }}@endif</span>
                </span>
                <span class="shrink-0 font-medium {{ $entry->amount > 0 ? 'text-emerald-700' : '' }}">{{ $entry->amount > 0 ? '+' : '' }}{{ \App\Support\Money::format($entry->amount) }}</span>
            </a>
        </li>
    @empty
        <li class="px-4 py-10 text-center text-slate-500">
            No transactions yet.
            <a href="{{ route('fund') }}" class="mt-1 block font-medium text-slate-900 underline">Add money</a>
        </li>
    @endforelse
</ul>
