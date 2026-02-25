<?php

use App\Models\ResourceCategory;
use Illuminate\Support\Str;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    public ResourceCategory $category;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|string|max:255')]
    public string $slug = '';

    #[Validate('required|boolean')]
    public bool $status = true;

    public function mount(ResourceCategory $category): void
    {
        $this->category = $category;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->status = $category->status;
    }

    public function updatedName(string $value): void
    {
        $this->slug = Str::slug($value);
    }

    public function update(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:resource_categories,slug,' . $this->category->id,
            'status' => 'required|boolean',
        ]);

        $this->category->update([
            'name' => $this->name,
            'slug' => $this->slug,
            'status' => $this->status,
        ]);

        toast()->success(__('Resource category updated successfully.'));

        $this->redirect(route('resources.categories'), navigate: true);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
    <x-slot:title>
        {{ __('Edit Resource Category') }}
    </x-slot:title>

    <div class="flex items-center justify-between">
        <div>
            <flux:heading>{{ __('Edit Resource Category') }}</flux:heading>
            <flux:subheading>{{ __('Update category information') }}</flux:subheading>
        </div>
    </div>

    <flux:card class="w-full space-y-6">
        <form wire:submit="update" class="space-y-6">
            <flux:input
                wire:model="name"
                :label="__('Name')"
                type="text"
                required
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

            <div class="flex justify-end">
                <flux:button variant="ghost" :href="route('resources.categories')" wire:navigate class="min-w-24 mr-2">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button variant="primary" type="submit" class="min-w-32">
                    {{ __('Update Category') }}
                </flux:button>
            </div>
        </form>
    </flux:card>
</div>
