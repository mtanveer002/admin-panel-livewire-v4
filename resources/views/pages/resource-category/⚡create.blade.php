<?php

use App\Models\ResourceCategory;
use Illuminate\Support\Str;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|string|max:255|unique:resource_categories,slug')]
    public string $slug = '';

    #[Validate('required|boolean')]
    public bool $status = true;

    public function updatedName(string $value): void
    {
        $this->slug = Str::slug($value);
    }

    public function store(): void
    {
        $this->validate();

        ResourceCategory::create([
            'name' => $this->name,
            'slug' => $this->slug,
            'status' => $this->status,
        ]);

        toast()->success(__('Resource category created successfully.'));

        $this->redirect(route('resources.categories'), navigate: true);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
    <x-slot:title>
        {{ __('Create Resource Category') }}
    </x-slot:title>
    <flux:card class="w-full space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Create Resource Category') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Add a new resource category') }}</flux:text>
        </div>

        <form wire:submit="store" class="space-y-6">
            <flux:input
                wire:model="name"
                :label="__('Name')"
                type="text"
                autofocus
                :error="$errors->first('name')"
            />

            <div class="space-y-4">
                <flux:field>
                    <flux:label>{{ __('Status') }}</flux:label>
                    <flux:switch wire:model.boolean="status" />
                    <flux:error name="status" />
                </flux:field>
            </div>

            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" :href="route('resources.categories')" wire:navigate class="min-w-24">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button variant="primary" type="submit" class="min-w-32">
                    {{ __('Create Category') }}
                </flux:button>
            </div>
        </form>
    </flux:card>
</div>
