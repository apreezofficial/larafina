<x-layout title="Verify your email">
    <h1 class="text-2xl font-semibold">Verify your email</h1>
    <p class="text-sm">Open the link sent to {{ auth()->user()->email }} to send or add money.</p>
    <form method="post" action="{{ route('verification.send') }}">
        @csrf
        <x-button>Send the link again</x-button>
    </form>
</x-layout>
