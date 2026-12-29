@props(['title', 'wide' => false])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <nav class="mx-auto flex {{ $wide ? 'max-w-4xl' : 'max-w-2xl' }} flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 text-sm text-slate-600">
            <a href="{{ url('/') }}" class="mr-auto flex items-center gap-2 text-base font-semibold text-slate-900">
                <span class="grid size-7 place-items-center rounded-lg bg-emerald-600 text-sm text-white">{{ mb_substr(config('app.name'), 0, 1) }}</span>
                {{ config('app.name') }}
            </a>
            @auth
                @foreach (['dashboard' => 'Home', 'history' => 'History', 'profile' => 'Profile'] + (auth()->user()->is_admin ? ['admin' => 'Admin'] : []) as $route => $label)
                    <a href="{{ route($route) }}" @class(['font-semibold text-slate-900' => request()->routeIs($route)])>{{ $label }}</a>
                @endforeach
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="cursor-pointer">Log out</button>
                </form>
            @else
                <a href="{{ route('login') }}">Log in</a>
                <a href="{{ route('register') }}" class="rounded-lg bg-slate-900 px-3 py-1.5 text-white">Sign up</a>
            @endauth
        </nav>
    </header>
    <main class="mx-auto {{ $wide ? 'max-w-4xl' : 'max-w-2xl' }} space-y-6 px-4 py-8">
        @if (session('status'))
            <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
