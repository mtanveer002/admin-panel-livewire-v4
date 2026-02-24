<?php

use App\Models\Admin\Ebook;
use Illuminate\Support\Str;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Ebook $ebook;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('nullable|string')]
    public ?string $description = null;

    #[Validate('nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048')]
    public $thumbnail = null;

    #[Validate('nullable|file|mimes:pdf|max:10240')]
    public $file = null;
    
    #[Validate('required|boolean')]
    public bool $status;

    public function mount(Ebook $ebook): void
    {
        $this->ebook = $ebook;
        $this->name = $ebook->name;
        $this->description = $ebook->description;
        $this->status = $ebook->status;
    }

    public function update(): void
    {
        if ($this->description === '') {
            $this->description = null;
        }

        $this->validate();
        
        $this->ebook->update([
            'name' => $this->name,
            'description' => $this->description,
            'status' => (bool) $this->status,
        ]);

        // Handle thumbnail upload/replacement
        if ($this->thumbnail) {
            $this->ebook->clearMediaCollection('thumbnail');
            $this->ebook->addMedia($this->thumbnail->getRealPath())
                ->usingName($this->thumbnail->getClientOriginalName())
                ->usingFileName($this->thumbnail->getClientOriginalName())
                ->toMediaCollection('thumbnail');
        }

        // Handle file upload/replacement (random prefix so URL is not guessable, keep original name)
        if ($this->file) {
            $this->ebook->clearMediaCollection('file');
            $originalName = $this->file->getClientOriginalName();
            $randomFileName = Str::random(40) . '_' . $originalName;
            $this->ebook->addMedia($this->file->getRealPath())
                ->usingName($this->file->getClientOriginalName())
                ->usingFileName($randomFileName)
                ->toMediaCollection('file');
        }

        toast()->success(__('Ebook updated successfully.'));

        $this->redirect(route('ebooks'), navigate: true);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
    <x-slot:title>
        {{ __('Edit Ebook') }}
    </x-slot:title>

    <div class="flex items-center justify-between">
        <div>
            <flux:heading>{{ __('Edit Ebook') }}</flux:heading>
            <flux:subheading>{{ __('Update ebook information') }}</flux:subheading>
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

            <flux:textarea
                wire:model="description"
                :label="__('Description')"
                :error="$errors->first('description')"
                rows="4"
            />

            <flux:field>
                <flux:label>{{ __('Thumbnail Image') }}</flux:label>
                @if($this->ebook->getFirstMediaUrl('thumbnail'))
                    <div class="mb-2">
                        <img
                            src="{{ $this->ebook->getFirstMediaUrl('thumbnail', 'thumb') }}"
                            alt="{{ $this->ebook->name }}"
                            class="h-32 w-32 rounded-lg object-cover"
                        />
                        <flux:text variant="subtle" class="mt-1 text-sm">{{ __('Current thumbnail') }}</flux:text>
                    </div>
                @endif
                <flux:input
                    wire:model="thumbnail"
                    type="file"
                    accept="image/jpeg,image/png,image/jpg,image/gif,image/webp"
                    :error="$errors->first('thumbnail')"
                />
                <flux:description>{{ __('Upload a new thumbnail image to replace the current one (max 2MB)') }}</flux:description>
                @if($thumbnail)
                    <div class="mt-2">
                        <img src="{{ $thumbnail->temporaryUrl() }}" alt="Preview" class="h-32 w-32 rounded-lg object-cover" />
                        <flux:text variant="subtle" class="mt-1 text-sm">{{ __('New thumbnail preview') }}</flux:text>
                    </div>
                @endif
            </flux:field>

            <flux:field>
                <flux:label>{{ __('PDF File') }}</flux:label>
                @if($this->ebook->getFirstMedia('file'))
                    <div class="mb-2">
                        <a href="{{ $this->ebook->getFirstMediaUrl('file') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-sm font-medium text-zinc-700 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-zinc-100">
                            <flux:icon.document-text class="size-4" />
                            {{ $this->ebook->getFirstMedia('file')->name }}
                        </a>
                        <flux:text variant="subtle" class="mt-1 text-sm">{{ __('Current file') }}</flux:text>
                    </div>
                @endif
                <flux:input
                    wire:model="file"
                    type="file"
                    accept="application/pdf"
                    :error="$errors->first('file')"
                />
                <flux:description>{{ __('Upload a new PDF file to replace the current one (max 10MB)') }}</flux:description>
                @if($file)
                    <a href="{{ $file->temporaryUrl() }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-medium text-zinc-600 underline hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-200">
                        {{ $file->getClientOriginalName() }}
                    </a>
                @endif
            </flux:field>

            <div class="space-y-4">
                <flux:field>
                    <flux:label>{{ __('Status') }}</flux:label>
                    <flux:switch wire:model.boolean="status" />
                    <flux:error name="status" />
                </flux:field>
            </div>

            <div class="flex justify-end">
                <flux:button variant="ghost" :href="route('ebooks')" wire:navigate class="min-w-24 mr-2">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button variant="primary" type="submit" class="min-w-32">
                    {{ __('Update Ebook') }}
                </flux:button>
            </div>
        </form>
    </flux:card>
</div>
