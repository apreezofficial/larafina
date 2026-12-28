<x-layout title="New password">
    <h1 class="text-2xl font-semibold">New password</h1>
    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" :value="old('email', $email)" autocomplete="email" required />
        <x-field name="password" label="New password" type="password" autocomplete="new-password" required />
        <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />
        <x-button>Save</x-button>
    </form>
</x-layout>
