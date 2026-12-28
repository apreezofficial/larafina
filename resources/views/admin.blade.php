<x-layout title="Admin">
    <h1 class="text-2xl font-semibold">Admin</h1>
    <p class="text-sm">{{ $userCount }} {{ Str::plural('user', $userCount) }} · {{ \App\Support\Money::format($totalBalance) }} held</p>

    <h2 class="font-semibold">Users</h2>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            @foreach ($users as $user)
                <tr class="border-b border-slate-100">
                    <td class="px-4 py-2">{{ $user->name }}</td>
                    <td class="px-4 py-2 text-slate-500">{{ $user->email }}</td>
                    <td class="px-4 py-2 text-right">{{ \App\Support\Money::format($user->wallet->balance) }}</td>
                </tr>
            @endforeach
        </table>
    </div>
    {{ $users->links() }}

    <h2 class="font-semibold">Latest transactions</h2>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            @foreach ($transactions as $transaction)
                <tr class="border-b border-slate-100">
                    <td class="px-4 py-2">{{ $transaction->entries->firstWhere('amount', '<', 0)?->wallet->user?->name ?? 'Funding' }} → {{ $transaction->entries->firstWhere('amount', '>', 0)?->wallet->user?->name }}</td>
                    <td class="px-4 py-2 text-slate-500">{{ $transaction->created_at->format('j M, H:i') }}</td>
                    <td class="px-4 py-2 text-right">{{ \App\Support\Money::format($transaction->amount) }}</td>
                </tr>
            @endforeach
        </table>
    </div>
</x-layout>
