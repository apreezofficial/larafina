<x-layout title="Admin">
    <h1 class="text-2xl font-semibold">Admin</h1>
    <p class="text-sm">{{ $userCount }} {{ Str::plural('user', $userCount) }} · {{ \App\Support\Money::format($totalBalance) }} held</p>

    @if ($withdrawals->isNotEmpty())
        <h2 class="font-semibold">Pending withdrawals</h2>
        <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white text-sm">
            @foreach ($withdrawals as $withdrawal)
                <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                    <div>
                        <p class="font-medium">{{ \App\Support\Money::format($withdrawal->amount) }} · {{ $withdrawal->user->name }}</p>
                        <p class="text-slate-500">{{ $withdrawal->bank_name }} · {{ $withdrawal->account_number }} · {{ $withdrawal->account_name }}</p>
                    </div>
                    <div class="flex gap-2">
                        <form method="post" action="{{ route('admin.withdrawals.paid', $withdrawal) }}">
                            @csrf
                            <button class="cursor-pointer rounded-lg bg-slate-900 px-3 py-1.5 text-white">Mark paid</button>
                        </form>
                        <form method="post" action="{{ route('admin.withdrawals.reject', $withdrawal) }}">
                            @csrf
                            <button class="cursor-pointer rounded-lg border border-slate-300 px-3 py-1.5">Reject</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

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
                    <td class="px-4 py-2">{{ $transaction->entries->firstWhere('amount', '<', 0)?->wallet->label() }} → {{ $transaction->entries->firstWhere('amount', '>', 0)?->wallet->label() }}</td>
                    <td class="px-4 py-2 text-slate-500">{{ $transaction->created_at->format('j M, H:i') }}</td>
                    <td class="px-4 py-2 text-right">{{ \App\Support\Money::format($transaction->amount) }}</td>
                </tr>
            @endforeach
        </table>
    </div>
</x-layout>
