<x-layout title="Enter code">
    <h1 class="text-2xl font-semibold">Enter code</h1>
    <form method="post" action="{{ route('two-factor.challenge') }}" class="space-y-4">
        @csrf
        <x-field name="code" label="App code or recovery code" autocomplete="one-time-code" required autofocus />
        <x-button>Log in</x-button>
    </form>
</x-layout>
