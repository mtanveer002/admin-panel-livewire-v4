<?php

use App\Models\Admin\Ebook;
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

    public function mount(Ebook $ebook): void
    {
        $this->ebook = $ebook;
        $this->name = $ebook->name;
        $this->description = $ebook->description;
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
        ]);

        // Handle thumbnail upload/replacement
        if ($this->thumbnail) {
            $this->ebook->clearMediaCollection('thumbnail');
            $this->ebook->addMedia($this->thumbnail->getRealPath())
                ->usingName($this->thumbnail->getClientOriginalName())
                ->usingFileName($this->thumbnail->getClientOriginalName())
                ->toMediaCollection('thumbnail');
        }

        // Handle file upload/replacement
        if ($this->file) {
            $this->ebook->clearMediaCollection('file');
            $this->ebook->addMedia($this->file->getRealPath())
                ->usingName($this->file->getClientOriginalName())
                ->usingFileName($this->file->getClientOriginalName())
                ->toMediaCollection('file');
        }

        session()->flash('message', __('Ebook updated successfully.'));

        $this->redirect(route('ebooks'), navigate: true);
    }
}; ?>

    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <flux:card class="w-full max-w-2xl space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Edit Ebook') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Update ebook information') }}</flux:text>
            </div>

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
                            <flux:badge variant="subtle" icon="document-text">
                                {{ $this->ebook->getFirstMedia('file')->name }}
                            </flux:badge>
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
                        <flux:text variant="subtle" class="mt-2 text-sm">{{ $file->getClientOriginalName() }}</flux:text>
                    @endif
                </flux:field>

                <div class="flex justify-end gap-2">
                    <flux:button variant="ghost" :href="route('ebooks')" wire:navigate class="min-w-24">
                        {{ __('Cancel') }}
                    </flux:button>
                    <flux:button variant="primary" type="submit" class="min-w-32">
                        {{ __('Update Ebook') }}
                    </flux:button>
                </div>
            </form>
        </flux:card>
    </div>
