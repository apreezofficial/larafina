<x-layout title="Sign up">
    <h1 class="text-2xl font-semibold">Sign up</h1>
    <form method="post" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <x-field name="name" label="Name" autocomplete="name" required autofocus />
        <x-field name="email" label="Email" type="email" autocomplete="email" required />
        <x-field name="password" label="Password" type="password" autocomplete="new-password" required />
        <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />
        <x-field name="pin" label="4-digit transaction PIN" type="password" inputmode="numeric" maxlength="4" autocomplete="off" required />
        <x-button>Create account</x-button>
    </form>
    <p class="text-sm"><a class="underline" href="{{ route('login') }}">Log in</a></p>
</x-layout>
