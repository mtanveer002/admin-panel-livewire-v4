<?php

use App\Models\ResourceCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public string $sortBy = 'created_at';

    public string $sortDirection = 'desc';

    public function sort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
    }

    #[Computed]
    public function categories(): LengthAwarePaginator
    {
        return ResourceCategory::query()
            ->when($this->search !== '', fn ($q) => $q->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('slug', 'like', '%' . $this->search . '%');
            }))
            ->when($this->sortBy === 'name', fn ($q) => $q->orderBy('name', $this->sortDirection))
            ->when($this->sortBy === 'slug', fn ($q) => $q->orderBy('slug', $this->sortDirection))
            ->when($this->sortBy === 'created_at', fn ($q) => $q->orderBy('created_at', $this->sortDirection))
            ->paginate(10);
    }

    public function delete(int $categoryId): void
    {
        ResourceCategory::findOrFail($categoryId)->delete();

        $this->dispatch('resource-category-deleted');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
    <x-slot:title>
        {{ __('Resource Categories') }}
    </x-slot:title>

    <div class="flex items-center justify-between">
        <div>
            <flux:heading>{{ __('Resource Categories') }}</flux:heading>
            <flux:subheading>{{ __('Manage resource categories') }}</flux:subheading>
        </div>
        <flux:button variant="primary" :href="route('resources.categories.create')" wire:navigate icon="plus">
            {{ __('Create Category') }}
        </flux:button>
    </div>

    <flux:input 
        wire:model.live.debounce.300ms="search" 
        type="search" 
        :placeholder="__('Search by name...')" 
        icon="magnifying-glass" 
        class="max-w-md mb-4" 
        autofocus
    />

    @if($this->categories->isEmpty())
        <div class="rounded-xl border border-zinc-200 bg-white p-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
            <flux:icon.folder class="mx-auto mb-4 size-12 text-zinc-400" />
            <flux:heading size="sm">{{ __('No categories found') }}</flux:heading>
            <flux:text variant="subtle" class="mt-2">{{ __('Get started by creating your first resource category.') }}</flux:text>
            <flux:button variant="primary" :href="route('resources.categories.create')" wire:navigate class="mt-4" icon="plus">
                {{ __('Create Category') }}
            </flux:button>
        </div>
    @else
        <flux:table :paginate="$this->categories">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortBy === 'name'" :direction="$sortDirection" wire:click="sort('name')">{{ __('Name') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'slug'" :direction="$sortDirection" wire:click="sort('slug')">{{ __('Slug') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">{{ __('Created') }}</flux:table.column>
                <flux:table.column>{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->categories as $category)
                    <flux:table.row :key="$category->id">
                        <flux:table.cell>
                            <span class="font-medium">{{ $category->name }}</span>
                        </flux:table.cell>

                        <flux:table.cell>
                            <flux:text variant="subtle" class="font-mono text-sm">{{ $category->slug }}</flux:text>
                        </flux:table.cell>

                        <flux:table.cell>
                            @if($category->status)
                                <flux:badge size="sm" color="green" inset="top bottom">{{ __('Active') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="red" inset="top bottom">{{ __('Inactive') }}</flux:badge>
                            @endif
                        </flux:table.cell>

                        <flux:table.cell class="whitespace-nowrap">{{ $category->created_at->format('M j, Y') }}</flux:table.cell>

                        <flux:table.cell>
                            <flux:dropdown position="bottom" align="end">
                                <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" inset="top bottom" />
                                <flux:menu>
                                    <flux:menu.item :href="route('resources.categories.edit', $category)" wire:navigate icon="pencil">
                                        {{ __('Edit') }}
                                    </flux:menu.item>
                                    <flux:modal.trigger name="delete-category-{{ $category->id }}">
                                        <flux:menu.item icon="trash" class="text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300">
                                            {{ __('Delete') }}
                                        </flux:menu.item>
                                    </flux:modal.trigger>
                                </flux:menu>
                            </flux:dropdown>

                            <x-delete-confirmation-modal
                                :name="'delete-category-' . $category->id"
                                :title="__('Delete category?')"
                                :cancel-label="__('Cancel')"
                            >
                                {{ __('You\'re about to delete this resource category.') }}<br>
                                {{ __('This action cannot be reversed.') }}
                                <x-slot:confirm>
                                    <flux:button variant="danger" wire:click="delete({{ $category->id }})">
                                        {{ __('Delete category') }}
                                    </flux:button>
                                </x-slot:confirm>
                            </x-delete-confirmation-modal>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif
</div>
