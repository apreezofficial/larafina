<x-layout title="Log in">
    <h1 class="text-2xl font-semibold">Log in</h1>
    <form method="post" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="email" required autofocus />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Remember me</label>
        <x-button>Log in</x-button>
    </form>
    <p class="text-sm"><a class="underline" href="{{ route('register') }}">Sign up</a> · <a class="underline" href="{{ route('password.request') }}">Forgot password?</a></p>
</x-layout>
