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

    @if ($enabled || $pending)
        @if ($pending && $method === 'app')
            <p class="text-sm">Scan this with your authenticator app, then enter the code it shows.</p>
            <div class="w-fit rounded-xl border border-slate-200 bg-white p-2" role="img" aria-label="QR code">{!! $qr !!}</div>
            <p class="text-sm text-slate-500">Or enter this key:</p>
            <p class="break-all rounded-xl border border-slate-200 bg-white p-4 font-mono text-sm">{{ $secret }}</p>
            <p class="text-sm"><a class="underline" href="{{ $uri }}">Open in authenticator app</a></p>
        @endif

        @if ($method !== 'app')
            <form method="post" action="{{ route('two-factor.send') }}">
                @csrf
                <button class="cursor-pointer text-sm underline">{{ $pending ? 'Send again' : 'Send me a code' }}</button>
            </form>
        @endif

        <form method="post" action="{{ $enabled ? route('two-factor') : route('two-factor.confirm') }}" class="space-y-4">
            @csrf
            @if ($enabled)
                @method('delete')
                <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
            @endif
            <x-field name="code" :label="$enabled ? 'Code or recovery code' : 'Code'" autocomplete="one-time-code" required />
            <x-button>{{ $enabled ? 'Turn off' : 'Turn on' }}</x-button>
        </form>

        @if ($pending)
            <form method="post" action="{{ route('two-factor.cancel') }}">
                @csrf
                <button class="cursor-pointer text-sm underline">Use another method</button>
            </form>
        @endif
    @else
        <form method="post" action="{{ route('two-factor') }}" class="space-y-4">
            @csrf
            <fieldset class="space-y-2 text-sm">
                <legend class="font-medium">Get codes from</legend>
                @foreach ($methods as $value => $label)
                    <label class="flex items-center gap-2">
                        <input type="radio" name="method" value="{{ $value }}" @checked($value === 'app')>
                        {{ $label }}
                    </label>
                @endforeach
            </fieldset>
            <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
            <x-button>Set up</x-button>
        </form>
    @endif
</x-layout>
