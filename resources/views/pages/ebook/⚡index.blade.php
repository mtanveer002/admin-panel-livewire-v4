<?php

use App\Models\Admin\Ebook;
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
    public function ebooks(): LengthAwarePaginator
    {
        return Ebook::query()
            ->when($this->search !== '', fn ($q) => $q->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('description', 'like', '%' . $this->search . '%');
            }))
            ->when($this->sortBy === 'name', fn ($q) => $q->orderBy('name', $this->sortDirection))
            ->when($this->sortBy === 'created_at', fn ($q) => $q->orderBy('created_at', $this->sortDirection))
            ->paginate(10);
    }

    public function delete(int $ebookId): void
    {
        $ebook = Ebook::findOrFail($ebookId);

        $ebook->clearMediaCollection('thumbnail');
        $ebook->clearMediaCollection('file');

        $ebook->delete();

        $this->dispatch('ebook-deleted');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
    <x-slot:title>
        {{ __('E-Books') }}
    </x-slot:title>

    <div class="flex items-center justify-between">
        <div>
            <flux:heading>{{ __('E Books') }}</flux:heading>
            <flux:subheading>{{ __('Manage your ebooks collection') }}</flux:subheading>
        </div>
        <flux:button variant="primary" :href="route('ebooks.create')" wire:navigate icon="plus">
            {{ __('Create Ebook') }}
        </flux:button>
    </div>

    @if(session()->has('message'))
        <flux:callout variant="success" icon="check-circle">
            {{ session('message') }}
        </flux:callout>
    @endif


    @if($this->ebooks->isEmpty())
        <div class="rounded-xl border border-zinc-200 bg-white p-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
            <flux:icon.book-open class="mx-auto mb-4 size-12 text-zinc-400" />
            <flux:heading size="sm">{{ __('No ebooks found') }}</flux:heading>
            <flux:text variant="subtle" class="mt-2">{{ __('Get started by creating your first ebook.') }}</flux:text>
            <flux:button variant="primary" :href="route('ebooks.create')" wire:navigate class="mt-4" icon="plus">
                {{ __('Create Ebook') }}
            </flux:button>
        </div>
    @else
        <flux:input 
            wire:model.live.debounce.300ms="search" 
            type="search" 
            :placeholder="__('Search ebooks by name or description...')" 
            icon="magnifying-glass" 
            class="max-w-md mb-4" 
        />

        <flux:table :paginate="$this->ebooks">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortBy === 'name'" :direction="$sortDirection" wire:click="sort('name')">{{ __('Name') }}</flux:table.column>
                <flux:table.column>{{ __('PDF') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">{{ __('Created') }}</flux:table.column>
                <flux:table.column>{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->ebooks as $ebook)
                    <flux:table.row :key="$ebook->id">
                        <flux:table.cell class="flex items-center gap-3">
                            @if($ebook->getFirstMediaUrl('thumbnail'))
                                <flux:avatar size="xs" src="{{ $ebook->getFirstMediaUrl('thumbnail', 'thumb') }}" />
                            @else
                                <div class="flex size-8 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800">
                                    <flux:icon.book-open class="size-4 text-zinc-400" />
                                </div>
                            @endif
                            <div>
                                <span class="font-medium">{{ $ebook->name }}</span>
                                @if($ebook->description)
                                    <flux:text variant="subtle" class="line-clamp-1 block text-xs">{{ \Illuminate\Support\Str::limit($ebook->description, 60) }}</flux:text>
                                @endif
                            </div>
                        </flux:table.cell>

                        <flux:table.cell>
                            @if($ebook->getFirstMedia('file'))
                                <a href="{{ $ebook->getFirstMediaUrl('file') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-sm font-medium text-zinc-700 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-zinc-100">
                                    <flux:badge size="sm" color="green" inset="top bottom" icon="document-text">{{ __('Available') }}</flux:badge>
                                </a>
                                
                            @else
                                <flux:badge size="sm" variant="subtle" inset="top bottom">—</flux:badge>
                            @endif
                        </flux:table.cell>

                        <flux:table.cell>
                            @if($ebook->status)
                                <flux:badge size="sm" color="green" inset="top bottom">{{ __('Active') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="red" inset="top bottom">{{ __('Inactive') }}</flux:badge>
                            @endif
                        </flux:table.cell>

                        <flux:table.cell class="whitespace-nowrap">{{ $ebook->created_at->format('M j, Y') }}</flux:table.cell>

                        <flux:table.cell>
                            <flux:dropdown position="bottom" align="end">
                                <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" inset="top bottom" />
                                <flux:menu>
                                    <flux:menu.item :href="route('ebooks.edit', $ebook)" wire:navigate icon="pencil">
                                        {{ __('Edit') }}
                                    </flux:menu.item>
                                    <flux:modal.trigger name="delete-ebook-{{ $ebook->id }}">
                                        <flux:menu.item icon="trash" class="text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300">
                                            {{ __('Delete') }}
                                        </flux:menu.item>
                                    </flux:modal.trigger>
                                </flux:menu>
                            </flux:dropdown>

                            <x-delete-confirmation-modal
                                :name="'delete-ebook-' . $ebook->id"
                                :title="__('Delete ebook?')"
                                :cancel-label="__('Cancel')"
                            >
                                {{ __('You\'re about to delete this ebook.') }}<br>
                                {{ __('This action cannot be reversed.') }}
                                <x-slot:confirm>
                                    <flux:button variant="danger" wire:click="delete({{ $ebook->id }})">
                                        {{ __('Delete ebook') }}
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