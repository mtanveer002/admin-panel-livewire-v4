<?php

use App\Models\Resource;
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
    public function resources(): LengthAwarePaginator
    {
        return Resource::query()
            ->with('primaryCategory')
            ->when($this->search !== '', fn ($q) => $q->where(function ($q) {
                $q->where('title', 'like', '%' . $this->search . '%')
                    ->orWhere('slug', 'like', '%' . $this->search . '%');
            }))
            ->when($this->sortBy === 'title', fn ($q) => $q->orderBy('title', $this->sortDirection))
            ->when($this->sortBy === 'slug', fn ($q) => $q->orderBy('slug', $this->sortDirection))
            ->when($this->sortBy === 'status', fn ($q) => $q->orderBy('status', $this->sortDirection))
            ->when($this->sortBy === 'primary_category', fn ($q) => $q->join('resource_categories', 'resources.primary_category_id', '=', 'resource_categories.id')->orderBy('resource_categories.name', $this->sortDirection)->select('resources.*'))
            ->when($this->sortBy === 'created_at', fn ($q) => $q->orderBy('resources.created_at', $this->sortDirection))
            ->paginate(10);
    }

    public function delete(int $resourceId): void
    {
        $resource = Resource::findOrFail($resourceId);
        $resource->clearMediaCollection('thumbnail');
        $resource->delete();
        $this->dispatch('resource-deleted');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
    <x-slot:title>
        {{ __('Resources') }}
    </x-slot:title>

    <div class="flex items-center justify-between">
        <div>
            <flux:heading>{{ __('Resources') }}</flux:heading>
            <flux:subheading>{{ __('Manage resources') }}</flux:subheading>
        </div>
        <flux:button variant="primary" :href="route('resources.create')" wire:navigate icon="plus">
            {{ __('Create Resource') }}
        </flux:button>
    </div>

    <flux:input
        wire:model.live.debounce.300ms="search"
        type="search"
        :placeholder="__('Search by title...')"
        icon="magnifying-glass"
        class="max-w-md mb-4"
        autofocus
    />

    @if($this->resources->isEmpty())
        <div class="rounded-xl border border-zinc-200 bg-white p-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
            <flux:icon.document-text class="mx-auto mb-4 size-12 text-zinc-400" />
            <flux:heading size="sm">{{ __('No resources found') }}</flux:heading>
            <flux:text variant="subtle" class="mt-2">{{ __('Get started by creating your first resource.') }}</flux:text>
            <flux:button variant="primary" :href="route('resources.create')" wire:navigate class="mt-4" icon="plus">
                {{ __('Create Resource') }}
            </flux:button>
        </div>
    @else
        <flux:table :paginate="$this->resources">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortBy === 'title'" :direction="$sortDirection" wire:click="sort('title')">{{ __('Title') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'slug'" :direction="$sortDirection" wire:click="sort('slug')">{{ __('Slug') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'primary_category'" :direction="$sortDirection" wire:click="sort('primary_category')">{{ __('Primary Category') }}</flux:table.column>
                <flux:table.column>{{ __('Featured') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')">{{ __('Status') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">{{ __('Created') }}</flux:table.column>
                <flux:table.column>{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->resources as $resource)
                    <flux:table.row :key="$resource->id">
                        <flux:table.cell class="flex items-center gap-3">
                            @if($resource->getFirstMediaUrl('thumbnail'))
                                <flux:avatar size="xs" src="{{ $resource->getFirstMediaUrl('thumbnail', 'thumb') }}" />
                            @else
                                <div class="flex size-8 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800">
                                    <flux:icon.document-text class="size-4 text-zinc-400" />
                                </div>
                            @endif
                            <span class="font-medium">{{ $resource->title }}</span>
                        </flux:table.cell>

                        <flux:table.cell>
                            <flux:text variant="subtle" class="font-mono text-sm">{{ $resource->slug }}</flux:text>
                        </flux:table.cell>

                        <flux:table.cell>
                            @if($resource->primaryCategory)
                                <span class="text-sm">{{ $resource->primaryCategory->name }}</span>
                            @else
                                —
                            @endif
                        </flux:table.cell>

                        <flux:table.cell>
                            @if($resource->is_featured)
                                <flux:badge size="sm" color="amber" inset="top bottom">{{ __('Featured') }}</flux:badge>
                            @else
                                —
                            @endif
                        </flux:table.cell>

                        <flux:table.cell>
                            @if($resource->status === 'published')
                                <flux:badge size="sm" color="green" inset="top bottom">{{ __('Published') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="zinc" inset="top bottom">{{ __('Draft') }}</flux:badge>
                            @endif
                        </flux:table.cell>

                        <flux:table.cell class="whitespace-nowrap">{{ $resource->created_at->format('M j, Y') }}</flux:table.cell>

                        <flux:table.cell>
                            <flux:dropdown position="bottom" align="end">
                                <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" inset="top bottom" />
                                <flux:menu>
                                    <flux:menu.item :href="route('resources.edit', $resource)" wire:navigate icon="pencil">
                                        {{ __('Edit') }}
                                    </flux:menu.item>
                                    <flux:modal.trigger name="delete-resource-{{ $resource->id }}">
                                        <flux:menu.item icon="trash" class="text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300">
                                            {{ __('Delete') }}
                                        </flux:menu.item>
                                    </flux:modal.trigger>
                                </flux:menu>
                            </flux:dropdown>

                            <x-delete-confirmation-modal
                                :name="'delete-resource-' . $resource->id"
                                :title="__('Delete resource?')"
                                :cancel-label="__('Cancel')"
                            >
                                {{ __('You\'re about to delete this resource.') }}<br>
                                {{ __('This action cannot be reversed.') }}
                                <x-slot:confirm>
                                    <flux:button variant="danger" wire:click="delete({{ $resource->id }})">
                                        {{ __('Delete resource') }}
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
