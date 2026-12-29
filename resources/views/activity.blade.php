<x-layout title="Security activity">
    <h1 class="text-2xl font-semibold">Security activity</h1>
    <ul class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white text-sm">
        @forelse ($activities as $activity)
            <li class="px-4 py-3">
                <p class="font-medium">{{ $activity->event }}</p>
                <p class="truncate text-slate-500">{{ $activity->created_at->format('j M Y, H:i') }} · {{ $activity->ip }} · {{ $activity->agent }}</p>
            </li>
        @empty
            <li class="px-4 py-3 text-slate-500">Nothing yet.</li>
        @endforelse
    </ul>
    <form method="post" action="{{ route('activity.sign-out-others') }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
        <x-button>Sign out other devices</x-button>
    </form>
</x-layout>
