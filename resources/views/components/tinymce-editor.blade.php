@props([
    'wireModel',
    'label' => __('Content'),
    'value' => '',
    'id' => null,
    'rows' => 4,
])

@php
    $editorId = $id ?? 'tinymce-' . preg_replace('/[^a-z0-9_-]/i', '-', $wireModel);
@endphp

<flux:field>
    <flux:label>{{ $label }}</flux:label>
    {{-- Wrapper reserves height so layout doesn't shift when TinyMCE replaces the textarea --}}
    <div class="tinymce-editor-wrapper w-full" style="min-height: 400px; contain: none;">
        <textarea
            id="{{ $editorId }}"
            class="tinymce-editor w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-zinc-900 shadow-sm transition dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100"
            data-livewire-property="{{ $wireModel }}"
            wire:model="{{ $wireModel }}"
            rows="{{ $rows }}"
            {{ $attributes->except(['wireModel', 'wire-model', 'label', 'value', 'id', 'rows']) }}
        >{{ $value }}</textarea>
    </div>
</flux:field>
