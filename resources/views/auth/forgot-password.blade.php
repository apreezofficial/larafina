<x-layout title="Reset password">
    <h1 class="text-2xl font-semibold">Reset password</h1>
    <form method="post" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="email" required autofocus />
        <x-button>Send reset link</x-button>
    </form>
    <p class="text-sm"><a class="underline" href="{{ route('login') }}">Log in</a></p>
</x-layout>
