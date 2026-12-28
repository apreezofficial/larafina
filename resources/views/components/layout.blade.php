@props(['title'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <nav class="mx-auto flex max-w-2xl flex-wrap items-center gap-4 px-4 py-3 text-sm">
            <a href="{{ url('/') }}" class="mr-auto text-base font-semibold">{{ config('app.name') }}</a>
            @auth
                <a href="{{ route('history') }}">History</a>
                @if (auth()->user()->is_admin)
                    <a href="{{ route('admin') }}">Admin</a>
                @endif
                <a href="{{ route('pin.edit') }}">PIN</a>
                <a href="{{ route('two-factor') }}">2FA</a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="cursor-pointer">Log out</button>
                </form>
            @endauth
        </nav>
    </header>
    <main class="mx-auto max-w-2xl space-y-6 px-4 py-8">
        @if (session('status'))
            <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
