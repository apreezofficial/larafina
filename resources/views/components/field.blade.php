@props(['name', 'label', 'type' => 'text'])
<label class="block text-sm font-medium">
    {{ $label }}
    <input name="{{ $name }}" type="{{ $type }}"
        {{ $attributes->merge(['value' => $type === 'password' ? null : old($name), 'class' => 'mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-normal']) }}>
    @error($name)
        <span class="mt-1 block font-normal text-red-700">{{ $message }}</span>
    @enderror
</label>
