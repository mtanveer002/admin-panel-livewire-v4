<?php

use App\Models\Admin\Ebook;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('nullable|string')]
    public ?string $description = null;

    #[Validate('nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048')]
    public $thumbnail = null;

    #[Validate('required', 'file', 'mimes:pdf', 'Please provide a PDF file', 'max:10240')]


    public $file = null;

    #[Validate('required|boolean')]
    public bool $status = true;

    public function store(): void
    {
        if ($this->description === '') {
            $this->description = null;
        }

        $this->validate();

        $ebook = Ebook::create([
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
        ]);

        // Handle thumbnail upload
        if ($this->thumbnail) {
            $ebook->addMedia($this->thumbnail->getRealPath())
                ->usingName($this->thumbnail->getClientOriginalName())
                ->usingFileName($this->thumbnail->getClientOriginalName())
                ->toMediaCollection('thumbnail');
        }

        // Handle file upload (random prefix so URL is not guessable, keep original name)
        if ($this->file) {
            $originalName = $this->file->getClientOriginalName();
            $randomFileName = Str::random(40) . '_' . $originalName;
            $ebook->addMedia($this->file->getRealPath())
                ->usingName($this->file->getClientOriginalName())
                ->usingFileName($randomFileName)
                ->toMediaCollection('file');
        }

        toast()->success(__('Ebook created successfully.'));

        $this->redirect(route('ebooks'), navigate: true);
    }
}; ?>

    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <x-slot:title>
            {{ __('Create Ebook') }}
        </x-slot:title>
        <flux:card class="w-full space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Create Ebook') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Add a new ebook to your collection') }}</flux:text>
            </div>

            <form wire:submit="store" class="space-y-6">
                <flux:input
                    wire:model="name"
                    :label="__('Name')"
                    type="text"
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
                    <flux:input
                        wire:model="thumbnail"
                        type="file"
                        accept="image/jpeg,image/png,image/jpg,image/gif,image/webp"
                        :error="$errors->first('thumbnail')"
                    />
                    <flux:description>{{ __('Upload a thumbnail image for the ebook (max 2MB)') }}</flux:description>
                    @if($thumbnail)
                        <div class="mt-2">
                            <img src="{{ $thumbnail->temporaryUrl() }}" alt="Preview" class="h-32 w-32 rounded-lg object-cover" />
                            <flux:text variant="subtle" class="mt-1 text-sm">{{ __('Thumbnail preview') }}</flux:text>
                        </div>
                    @endif
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('PDF File') }}</flux:label>
                    <flux:input
                        wire:model="file"
                        type="file"
                        accept="application/pdf"
                        :error="$errors->first('file')"
                    />
                    <flux:description>{{ __('Upload the PDF file for the ebook (max 10MB)') }}</flux:description>
                    <flux:error name="file" />
                    @if($file)
                        <flux:text variant="subtle" class="mt-2 text-sm">{{ $file->getClientOriginalName() }}</flux:text>
                    @endif
                </flux:field>

                <div class="space-y-4">
                    <flux:field >
                        <flux:label>{{ __('Status') }}</flux:label>
                        <flux:switch wire:model.boolean="status" />
                        <flux:error name="status" />
                    </flux:field>
                </div>

                <div class="flex justify-end gap-2">
                    <flux:button variant="ghost" :href="route('ebooks')" wire:navigate class="min-w-24">
                        {{ __('Cancel') }}
                    </flux:button>
                    <flux:button variant="primary" type="submit" class="min-w-32">
                        {{ __('Create Ebook') }}
                    </flux:button>
                </div>
            </form>
        </flux:card>
    </div>
