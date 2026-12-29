<x-layout title="Profile">
    <h1 class="text-2xl font-semibold">Profile</h1>

    <form method="post" action="{{ route('profile') }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf
        @method('put')
        <p class="text-sm text-slate-500">{{ $user->email }}</p>
        <x-field name="name" label="Name" :value="old('name', $user->name)" required />
        <x-button>Save</x-button>
    </form>

    <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="font-semibold">Phone</h2>
        @if ($user->phone)
            <p class="text-sm text-slate-500">{{ $user->phone }} · verified</p>
        @endif
        @if (session('verifying_phone') || $errors->has('code'))
            <form method="post" action="{{ route('phone.verify') }}" class="space-y-4">
                @csrf
                <x-field name="code" label="Code from SMS" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required />
                <x-button>Verify</x-button>
            </form>
        @endif
        <form method="post" action="{{ route('phone.send') }}" class="space-y-4">
            @csrf
            <x-field name="phone" label="{{ $user->phone ? 'New number' : 'Number' }}" type="tel" autocomplete="tel" required />
            <x-field name="password" label="Your password" type="password" autocomplete="current-password" required />
            <x-button>Send code</x-button>
        </form>
    </section>

    <form method="post" action="{{ route('profile.password') }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf
        @method('put')
        <h2 class="font-semibold">Password</h2>
        <x-field name="current_password" label="Current password" type="password" autocomplete="current-password" required />
        <x-field name="password" label="New password" type="password" autocomplete="new-password" required />
        <x-field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
        <x-button>Change password</x-button>
    </form>

    <ul class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white text-sm font-medium">
        <li><a href="{{ route('activity') }}" class="flex justify-between px-5 py-4"><span>Security activity</span><span aria-hidden="true">→</span></a></li>
        <li><a href="{{ route('pin.edit') }}" class="flex justify-between px-5 py-4"><span>Transaction PIN</span><span aria-hidden="true">→</span></a></li>
        <li><a href="{{ route('two-factor') }}" class="flex justify-between px-5 py-4"><span>Two-factor login</span><span class="text-slate-500">{{ $user->two_factor_confirmed_at ? 'On' : 'Off' }} →</span></a></li>
    </ul>
</x-layout>
