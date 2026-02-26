@props([
    'title' => '',
    'triggerLabel' => '',
    'items' => null,
    'itemValue' => 'id',
    'itemLabel' => 'title',
    'selectedIdsAttribute' => '',
    'selectAllAction' => '',
    'unselectAllAction' => '',
    'searchPlaceholder' => __('Search…'),
])

<div x-data="{ open: false, searchQuery: '' }" {{ $attributes }}>
    {{-- Trigger --}}
    @if(isset($trigger) && $trigger->isNotEmpty())
        <div @click="open = true">
            {{ $trigger }}
        </div>
    @else
        <flux:button type="button" variant="outline" size="sm" icon="plus" @click="open = true">
            {{ $triggerLabel ?: __('Open') }}
        </flux:button>
    @endif

    {{-- Overlay --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-40 bg-zinc-700/50 dark:bg-zinc-750/70"
        style="display: none;"
        @click="open = false"
        aria-hidden="true"
    ></div>

    {{-- Panel (slide from right) --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md flex-col border-e border-zinc-200 bg-white shadow-xl dark:border-zinc-700 dark:bg-zinc-800"
        style="display: none;"
        role="dialog"
        aria-modal="true"
        aria-label="{{ $title }}"
    >
        <div class="flex flex-1 flex-col overflow-hidden">
            <div class="flex shrink-0 items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
                <flux:heading size="lg">{{ $title }}</flux:heading>
                <button
                    type="button"
                    @click="open = false"
                    class="rounded p-2 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-600 dark:hover:bg-zinc-700 dark:hover:text-zinc-300"
                    aria-label="{{ __('Close') }}"
                >
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            @if($items !== null && $items->isNotEmpty())
                {{-- Search bar --}}
                <div class="flex shrink-0 border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
                    <flux:input
                        type="search"
                        placeholder="{{ $searchPlaceholder }}"
                        x-model.debounce.300ms="searchQuery"
                        class="w-full"
                        icon="magnifying-glass"
                    />
                </div>
            @endif

            <div class="flex-1 overflow-y-auto p-4">
                @if($items !== null && $items->isNotEmpty())
                    {{-- Select all / Unselect CTAs --}}
                    <div class="mb-4 flex flex-wrap gap-2">
                        @if($selectAllAction)
                            <flux:button type="button" variant="outline" size="sm" wire:click="{{ $selectAllAction }}">
                                {{ __('Select all') }}
                            </flux:button>
                        @endif
                        @if($unselectAllAction)
                            <flux:button type="button" variant="ghost" size="sm" wire:click="{{ $unselectAllAction }}">
                                {{ __('Unselect') }}
                            </flux:button>
                        @endif
                    </div>

                    {{-- Checkbox list --}}
                    <div class="space-y-2">
                        @foreach($items as $item)
                            @php
                                $value = is_object($item) ? $item->{$itemValue} : $item[$itemValue];
                                $label = is_object($item) ? $item->{$itemLabel} : $item[$itemLabel];
                                $labelLower = mb_strtolower($label);
                            @endphp
                            <label
                                class="flex cursor-pointer items-center gap-3 rounded-lg border border-zinc-200 px-3 py-2.5 text-sm hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800/50"
                                wire:key="slide-over-item-{{ $value }}"
                                x-show="!searchQuery || {{ json_encode($labelLower) }}.includes(searchQuery.toLowerCase())"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0"
                            >
                                <input
                                    type="checkbox"
                                    wire:model.live="{{ $selectedIdsAttribute }}"
                                    value="{{ $value }}"
                                    class="rounded border-zinc-300 text-zinc-600 focus:ring-zinc-500 dark:border-zinc-600 dark:bg-zinc-700"
                                />
                                <span title="{{ $label }}">{{ \Illuminate\Support\Str::limit($label, 50) }}</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    {{ $slot }}
                @endif
            </div>

            {{-- Footer: Cancel and Select --}}
            <div class="flex shrink-0 items-center justify-end gap-2 border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                <flux:button type="button" variant="ghost" @click="open = false">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button type="button" variant="primary" @click="open = false">
                    {{ __('Select') }}
                </flux:button>
            </div>
        </div>
    </div>
</div>
