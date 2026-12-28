<x-layout title="History">
    <h1 class="text-2xl font-semibold">History</h1>
    <x-entries :entries="$entries" />
    {{ $entries->links() }}
</x-layout>
