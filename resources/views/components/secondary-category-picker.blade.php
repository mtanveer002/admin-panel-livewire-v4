@props([
    'filteredCategories' => collect(),
    'categories' => collect(),
    'selectedIds' => [],
    'featuredMap' => [],
    'searchAttribute' => 'secondaryCategorySearch',
    'selectedIdsAttribute' => 'secondary_category_ids',
    'featuredAttribute' => 'secondary_category_featured',
    'searchPlaceholder' => null,
])

@php
    $searchPlaceholder = $searchPlaceholder ?? __('Search categories...');
@endphp

<div class="space-y-4" {{ $attributes }}>
    {{-- Selected as pills --}}
    @if(count($selectedIds) > 0)
        <div class="flex flex-wrap gap-2">
            @foreach($selectedIds as $id)
                @php $category = $categories->firstWhere('id', $id); @endphp
                @if($category)
                    <span
                        class="inline-flex items-center gap-2 rounded-full border border-zinc-200 bg-zinc-50 px-3 py-1.5 text-sm dark:border-zinc-600 dark:bg-zinc-800"
                        wire:key="pill-cat-{{ $id }}"
                    >
                        <span>{{ $category->name }}</span>
                        <label class="inline-flex cursor-pointer items-center gap-1 text-xs text-zinc-500">
                            <input
                                type="checkbox"
                                wire:model="{{ $featuredAttribute }}.{{ $id }}"
                                class="rounded border-zinc-300 text-zinc-600 focus:ring-zinc-500 dark:border-zinc-600 dark:bg-zinc-700"
                            />
                            {{ __('Featured') }}
                        </label>
                        <button
                            type="button"
                            wire:click="removeSecondaryCategory({{ $id }})"
                            class="rounded-full p-0.5 text-zinc-400 hover:bg-zinc-200 hover:text-zinc-600 dark:hover:bg-zinc-600 dark:hover:text-zinc-200"
                            aria-label="{{ __('Remove') }}"
                        >
                            <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </span>
                @endif
            @endforeach
        </div>
    @endif

    {{-- Search input with dropdown (open on focus/click) --}}
    <div
        class="relative"
        x-data="{ open: false }"
        @click.outside="open = false"
    >
        <div @focusin="open = true" @click="open = true">
            <flux:input
                type="search"
                wire:model.live.debounce.300ms="{{ $searchAttribute }}"
                :placeholder="$searchPlaceholder"
                icon="magnifying-glass"
                class="w-full"
            />
        </div>

        {{-- Dropdown list (visible when search is focused/clicked) --}}
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="absolute left-0 right-0 top-full z-10 mt-1 max-h-48 overflow-y-auto rounded-lg border border-zinc-200 bg-white shadow-lg dark:border-zinc-700 dark:bg-zinc-600"
            style="display: none;"
        >
            @forelse($filteredCategories as $category)
                @php $isSelected = in_array($category->id, $selectedIds); @endphp
                <label
                    class="flex cursor-pointer items-center gap-2 rounded-md px-3 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-700/50"
                    wire:key="opt-cat-{{ $category->id }}"
                >
                    <input
                        type="checkbox"
                        wire:model.live="{{ $selectedIdsAttribute }}"
                        value="{{ $category->id }}"
                        class="rounded border-zinc-300 text-zinc-600 focus:ring-zinc-500 dark:border-zinc-600 dark:bg-zinc-700"
                    />
                    <span>{{ $category->name }}</span>
                </label>
            @empty
                <p class="px-3 py-3 text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('No categories match your search.') }}
                </p>
            @endforelse
        </div>
    </div>
</div>
