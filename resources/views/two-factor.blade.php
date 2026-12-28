<x-layout title="Two-factor login">
    <h1 class="text-2xl font-semibold">Two-factor login</h1>
    @if (session('recovery_codes'))
        <p class="text-sm">Save these recovery codes now. Each works once, and they are not shown again.</p>
        <ul class="grid grid-cols-2 gap-2 rounded-xl border border-slate-200 bg-white p-4 font-mono text-sm">
            @foreach (session('recovery_codes') as $code)
                <li>{{ $code }}</li>
            @endforeach
        </ul>
    @endif
    @if ($enabled)
        <form method="post" action="{{ route('two-factor') }}" class="space-y-4">
            @csrf
            @method('delete')
            <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
            <x-field name="code" label="App code or recovery code" autocomplete="one-time-code" required />
            <x-button>Turn off</x-button>
        </form>
    @elseif ($secret)
        <p class="text-sm">Scan this with your authenticator app, then enter the code it shows.</p>
        <div class="w-fit rounded-xl border border-slate-200 bg-white p-2" role="img" aria-label="QR code">{!! $qr !!}</div>
        <p class="text-sm text-slate-500">Or enter this key:</p>
        <p class="break-all rounded-xl border border-slate-200 bg-white p-4 font-mono text-sm">{{ $secret }}</p>
        <p class="text-sm"><a class="underline" href="{{ $uri }}">Open in authenticator app</a></p>
        <form method="post" action="{{ route('two-factor.confirm') }}" class="space-y-4">
            @csrf
            <x-field name="code" label="Code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required autofocus />
            <x-button>Turn on</x-button>
        </form>
    @else
        <form method="post" action="{{ route('two-factor') }}" class="space-y-4">
            @csrf
            <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
            <x-button>Set up</x-button>
        </form>
    @endif
</x-layout>
