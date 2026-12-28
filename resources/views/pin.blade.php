<x-layout title="Change PIN">
    <h1 class="text-2xl font-semibold">Change PIN</h1>
    <form method="post" action="{{ route('pin.update') }}" class="space-y-4">
        @csrf
        @method('put')
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
        <x-field name="pin" label="New PIN" type="password" inputmode="numeric" maxlength="4" autocomplete="off" required />
        <x-field name="pin_confirmation" label="Confirm new PIN" type="password" inputmode="numeric" maxlength="4" autocomplete="off" required />
        <x-button>Save</x-button>
    </form>
</x-layout>
