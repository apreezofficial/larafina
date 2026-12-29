<x-layout title="Enter code">
    <h1 class="text-2xl font-semibold">Enter code</h1>
    <form method="post" action="{{ route('two-factor.challenge') }}" class="space-y-4">
        @csrf
        <x-field name="code" :label="['app' => 'App code', 'sms' => 'Code from SMS', 'email' => 'Code from email'][$method].' or recovery code'" autocomplete="one-time-code" required autofocus />
        <x-button>Log in</x-button>
    </form>
    @if ($method !== 'app')
        <form method="post" action="{{ route('two-factor.resend') }}">
            @csrf
            <button class="cursor-pointer text-sm underline">Send again</button>
        </form>
    @endif
</x-layout>
