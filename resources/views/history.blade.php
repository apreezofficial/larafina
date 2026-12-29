<x-layout title="History">
    <h1 class="text-2xl font-semibold">History</h1>
    <nav class="flex gap-2 text-sm" aria-label="Filter">
        @foreach ([null => 'All', 'in' => 'Money in', 'out' => 'Money out'] as $value => $label)
            <a href="{{ route('history', $value ? ['show' => $value] : []) }}" @class(['rounded-full border px-3 py-1', 'border-slate-900 bg-slate-900 text-white' => $show === ($value ?: null), 'border-slate-200 bg-white' => $show !== ($value ?: null)])>{{ $label }}</a>
        @endforeach
    </nav>
    <x-entries :entries="$entries" />
    {{ $entries->links() }}
</x-layout>
