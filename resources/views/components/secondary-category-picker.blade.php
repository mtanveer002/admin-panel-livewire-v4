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
    {{-- Two equal columns: search (6) + selected pills (6). items-start keeps search column from stretching so dropdown stays under search bar. --}}
    <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
        {{-- Column 1: Search input with dropdown (open on focus/click) --}}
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

        {{-- Column 2: Selected as pills --}}
        @if(count($selectedIds) > 0)
            <div class="flex flex-wrap items-center gap-2">
                @foreach($selectedIds as $id)
                    @php $category = $categories->firstWhere('id', $id); @endphp
                    @if($category)
                        <span
                            class="inline-flex items-center gap-2 rounded-full border border-zinc-200 bg-zinc-50 px-3 py-1.5 text-sm dark:border-zinc-600 dark:bg-zinc-800"
                            wire:key="pill-cat-{{ $id }}"
                        >
                            <span>{{ $category->name }}</span>
                            <button
                                type="button"
                                wire:click="toggleSecondaryCategoryFeatured({{ $id }})"
                                class="rounded p-0.5 text-amber-400/70 hover:text-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50"
                                title="{{ ($featuredMap[$id] ?? false) ? __('Featured') : __('Not featured') }}"
                                aria-label="{{ ($featuredMap[$id] ?? false) ? __('Unmark as featured') : __('Mark as featured') }}"
                            >
                                @if($featuredMap[$id] ?? false)
                                    {{-- Filled star (featured) --}}
                                    <svg class="size-4 shrink-0 fill-amber-500 text-amber-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                        <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.007 5.404.433c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.433 2.082-5.006z" clip-rule="evenodd" />
                                    </svg>
                                @else
                                    {{-- Outline star (not featured) --}}
                                    <svg class="size-4 shrink-0 text-zinc-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                                    </svg>
                                @endif
                            </button>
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
        @else
            <div class="min-h-[2.5rem]"></div>
        @endif
    </div>
</div>
