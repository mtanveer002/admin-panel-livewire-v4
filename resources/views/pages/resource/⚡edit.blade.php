<?php

use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\ResourceFaq;
use App\Models\ResourceLearnMoreLink;
use App\Models\ResourceSection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Resource $resource;

    #[Validate('required|string|max:255')]
    public string $title = '';

    #[Validate('required|string|max:255')]
    public string $slug = '';

    #[Validate('nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048')]
    public $thumbnail = null;

    #[Validate('required|exists:resource_categories,id')]
    public ?int $primary_category_id = null;

    /** @var array<int> */
    public array $secondary_category_ids = [];

    /** @var array<int, bool> */
    public array $secondary_category_featured = [];

    public string $secondaryCategorySearch = '';

    /** @var array<int> */
    public array $related_resource_ids = [];

    public bool $is_featured = false;

    /** When true = published, when false = draft. */
    public bool $isPublished = true;

    /** @var array<int, array{heading: string, content: string}> */
    public array $sections = [];

    /** @var array<int, array{name: string, url: string}> */
    public array $learnMoreLinks = [];

    /** @var array<int, array{question: string, answer: string}> */
    public array $faqs = [];

    public bool $sectionModalOpen = false;

    public ?int $editingSectionIndex = null;

    public string $sectionHeading = '';

    public string $sectionContent = '';

    public string $sectionModalAction = 'save';

    /** Incremented on Save and Next so the modal form (and TinyMCE) is recreated and re-initialized. */
    public int $sectionFormKey = 0;

    public function mount(Resource $resource): void
    {
        $this->resource = $resource;
        $this->title = $resource->title;
        $this->slug = $resource->slug;
        $this->primary_category_id = $resource->primary_category_id;
        $this->is_featured = $resource->is_featured;
        $this->isPublished = $resource->status === 'published';

        $this->secondary_category_ids = $resource->secondaryCategories->pluck('id')->all();
        $this->secondary_category_featured = $resource->secondaryCategories->pluck('pivot.is_featured', 'id')->all();

        $this->related_resource_ids = $resource->relatedResources->pluck('id')->all();

        $this->sections = $resource->sections->map(fn ($s) => [
            'heading' => $s->heading,
            'content' => $s->content,
        ])->all();

        $this->learnMoreLinks = $resource->learnMoreLinks->map(fn ($l) => [
            'name' => $l->name,
            'url' => $l->url,
        ])->all();

        $this->faqs = $resource->faqs->map(fn ($f) => [
            'question' => $f->question,
            'answer' => $f->answer,
        ])->all();
    }


    #[Computed]
    public function categories(): Collection
    {
        return ResourceCategory::where('status', true)->orderBy('name')->get();
    }

    #[Computed]
    public function filteredSecondaryCategories(): Collection
    {
        $search = trim($this->secondaryCategorySearch);
        return $this->categories
            ->when($this->primary_category_id !== null, fn ($c) => $c->where('id', '!=', $this->primary_category_id))
            ->when($search !== '', fn ($c) => $c->filter(fn ($cat) => str_contains(strtolower($cat->name), strtolower($search)) || str_contains(strtolower($cat->slug ?? ''), strtolower($search))))
            ->values();
    }

    #[Computed]
    public function relatedResourcesOptions(): Collection
    {
        $primary = $this->primary_category_id ? [$this->primary_category_id] : [];
        $secondary = is_array($this->secondary_category_ids) ? $this->secondary_category_ids : [];

        $categoryIds = array_values(array_filter(array_merge($primary, $secondary)));

        if (empty($categoryIds)) {
            return collect();
        }

        try {
            return Resource::query()
                ->where('id', '!=', $this->resource->id)
                ->where(function ($q) use ($categoryIds) {
                    $q->whereIn('primary_category_id', $categoryIds)
                        ->orWhereHas('secondaryCategories', fn ($q) => $q->whereIn('resource_categories.id', $categoryIds));
                })
                ->orderBy('title')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    public function openSectionModal(?int $index = null): void
    {
        if ($index === null) {
            $this->sectionHeading = '';
            $this->sectionContent = '';
            $this->editingSectionIndex = null;
        } else {
            $section = $this->sections[$index] ?? ['heading' => '', 'content' => ''];
            $this->sectionHeading = $section['heading'] ?? '';
            $this->sectionContent = $section['content'] ?? '';
            $this->editingSectionIndex = $index;
        }

        $this->sectionFormKey++;
        $this->sectionModalOpen = true;
        $this->dispatch('refresh-tinymce');
    }

    public function closeSectionModal(): void
    {
        $this->sectionModalOpen = false;
        $this->editingSectionIndex = null;
    }

    public function handleSectionSubmit(): void
    {
        $this->validate([
            'sectionHeading' => 'required|string',
            'sectionContent' => 'required|string',
        ]);

        $heading = $this->sectionHeading;
        $content = $this->sectionContent;

        if ($this->editingSectionIndex !== null) {
            $this->sections[$this->editingSectionIndex] = [
                'heading' => $heading,
                'content' => $content,
            ];

            $this->closeSectionModal();
        } else {
            $this->sections[] = [
                'heading' => $heading,
                'content' => $content,
            ];

            if ($this->sectionModalAction === 'save_and_next') {
                $this->sectionHeading = '';
                $this->sectionContent = '';
                $this->sectionFormKey++;
                $this->dispatch('refresh-tinymce');
            } else {
                $this->closeSectionModal();
            }
        }

        $this->sectionModalAction = 'save';
    }

    public function addSection(): void
    {
        $this->openSectionModal();
    }

    public function removeSection(int $index): void
    {
        array_splice($this->sections, $index, 1);
    }

    public function addFaq(): void
    {
        $this->faqs[] = ['question' => '', 'answer' => ''];
    }

    public function removeFaq(int $index): void
    {
        array_splice($this->faqs, $index, 1);
    }

    public function addLearnMoreLink(): void
    {
        $this->learnMoreLinks[] = ['name' => '', 'url' => ''];
    }

    public function removeLearnMoreLink(int $index): void
    {
        array_splice($this->learnMoreLinks, $index, 1);
    }

    public function removeSecondaryCategory(int $id): void
    {
        $this->secondary_category_ids = array_values(array_filter(
            $this->secondary_category_ids,
            fn ($cid) => (int) $cid !== $id
        ));
        unset($this->secondary_category_featured[$id]);
    }

    public function toggleSecondaryCategoryFeatured(int $id): void
    {
        $this->secondary_category_featured[$id] = !($this->secondary_category_featured[$id] ?? false);
    }

    public function selectAllRelatedResources(): void
    {
        $this->related_resource_ids = $this->relatedResourcesOptions->pluck('id')->all();
    }

    public function clearRelatedResources(): void
    {
        $this->related_resource_ids = [];
    }

    public function update(): void
    {
        $this->slug = Str::slug($this->title);

        $this->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:resources,slug,' . $this->resource->id,
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'primary_category_id' => 'required|exists:resource_categories,id',
            'secondary_category_ids' => 'array',
            'secondary_category_ids.*' => 'integer|exists:resource_categories,id',
            'related_resource_ids' => 'array',
            'related_resource_ids.*' => 'exists:resources,id',
        ]);

        $this->resource->update([
            'title' => $this->title,
            'slug' => $this->slug,
            'primary_category_id' => $this->primary_category_id,
            'is_featured' => $this->is_featured,
            'status' => $this->isPublished ? 'published' : 'draft',
        ]);

        if ($this->thumbnail) {
            $this->resource->clearMediaCollection('thumbnail');
            $this->resource->addMedia($this->thumbnail->getRealPath())
                ->usingName($this->thumbnail->getClientOriginalName())
                ->usingFileName($this->thumbnail->getClientOriginalName())
                ->toMediaCollection('thumbnail');
        }

        $syncData = [];
        foreach ($this->secondary_category_ids as $categoryId) {
            $syncData[$categoryId] = ['is_featured' => $this->secondary_category_featured[$categoryId] ?? false];
        }
        $this->resource->secondaryCategories()->sync($syncData);

        $this->resource->relatedResources()->sync(array_values($this->related_resource_ids));
        $this->resource->sections()->delete();
        foreach ($this->sections as $i => $section) {
            if (trim($section['heading'] ?? '') !== '' || trim($section['content'] ?? '') !== '') {
                ResourceSection::create([
                    'resource_id' => $this->resource->id,
                    'heading' => $section['heading'] ?? '',
                    'content' => $section['content'] ?? '',
                    'sort_order' => $i,
                ]);
            }
        }

        $this->resource->faqs()->delete();
        foreach ($this->faqs as $i => $faq) {
            if (trim($faq['question'] ?? '') !== '' || trim($faq['answer'] ?? '') !== '') {
                ResourceFaq::create([
                    'resource_id' => $this->resource->id,
                    'question' => $faq['question'] ?? '',
                    'answer' => $faq['answer'] ?? '',
                    'sort_order' => $i,
                ]);
            }
        }

        $this->resource->learnMoreLinks()->delete();
        foreach ($this->learnMoreLinks as $i => $link) {
            if (trim($link['name'] ?? '') !== '' || trim($link['url'] ?? '') !== '') {
                ResourceLearnMoreLink::create([
                    'resource_id' => $this->resource->id,
                    'name' => $link['name'] ?? '',
                    'url' => $link['url'] ?? '',
                    'sort_order' => $i,
                ]);
            }
        }

        toast()->success(__('Resource updated successfully.'));

        $this->redirect(route('resources'), navigate: true);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
    <x-slot:title>
        {{ __('Edit Resource') }}
    </x-slot:title>
    <div>
        <flux:heading size="lg">{{ __('Edit Resource') }}</flux:heading>
        <flux:text class="mt-2">{{ __('Update resource information') }}</flux:text>
    </div>

    <form wire:submit="update" data-tinymce-submit="update" class="space-y-6">
        {{-- Card 1: Basic Information --}}
        <flux:card class="w-full">
            <flux:heading size="lg" class="mb-4">{{ __('Basic Information') }}</flux:heading>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <flux:input
                    wire:model="title"
                    :label="__('Title')"
                    type="text"
                    required
                    autofocus
                    :error="$errors->first('title')"
                />
                <flux:field>
                    <flux:label>{{ __('Primary Category') }}</flux:label>
                    <flux:select wire:model.live="primary_category_id" :placeholder="__('Select primary category')" class="w-full">
                        @foreach($this->categories as $category)
                            <flux:select.option :value="$category->id">{{ $category->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="primary_category_id" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Thumbnail Image') }}</flux:label>
                    <flux:input
                        wire:model="thumbnail"
                        type="file"
                        accept="image/jpeg,image/png,image/jpg,image/gif,image/webp"
                        :error="$errors->first('thumbnail')"
                    />
                    <flux:description>{{ $thumbnail ? __('New thumbnail preview below') : __('Upload a new thumbnail to replace the current one (max 2MB)') }}</flux:description>
                    @if($thumbnail)
                        <div class="mt-2">
                            <img src="{{ $thumbnail->temporaryUrl() }}" alt="Preview" class="h-32 w-32 rounded-lg object-cover" />
                            <flux:text variant="subtle" class="mt-1 text-sm">{{ __('New thumbnail preview') }}</flux:text>
                        </div>
                    @endif
                    @if($this->resource->getFirstMediaUrl('thumbnail') && !$thumbnail)
                        <div class="mb-2">
                            <img
                                src="{{ $this->resource->getFirstMediaUrl('thumbnail', 'thumb') }}"
                                alt="{{ $this->resource->title }}"
                                class="h-32 w-32 rounded-lg object-cover"
                            />
                            <flux:text variant="subtle" class="mt-1 text-sm">{{ __('Current thumbnail') }}</flux:text>
                        </div>
                    @endif
                </flux:field>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <flux:field style="align-content: start;">
                        <flux:label>{{ __('Featured') }}</flux:label>
                        <flux:switch wire:model.boolean="is_featured" />
                        <flux:description>{{ __('Show as featured globally') }}</flux:description>
                    </flux:field>
                    <flux:field style="align-content: start;">
                        <flux:label>{{ __('Status') }}</flux:label>
                        <flux:switch wire:model.boolean="isPublished" />
                        <flux:description>{{ $isPublished ? __('Published') : __('Draft') }}</flux:description>
                    </flux:field>
                </div>
            </div>
        </flux:card>

        {{-- Card 2: Secondary Categories --}}
        <flux:card class="w-full">
            <flux:heading size="lg" class="mb-4">{{ __('Secondary Categories') }}</flux:heading>
            <flux:description class="mb-4">{{ __('Optionally add this resource to more categories. Search and select multiple.') }}</flux:description>
            <x-secondary-category-picker
                :filteredCategories="$this->filteredSecondaryCategories"
                :categories="$this->categories"
                :selectedIds="$secondary_category_ids"
                :featuredMap="$secondary_category_featured"
            />
        </flux:card>

        {{-- Card 3: Sections --}}
        <flux:card class="w-full">
            <flux:heading size="lg" class="mb-4">{{ __('Sections') }}</flux:heading>
            <div class="space-y-4">
                @if(count($sections) > 0)
                    <div class="flex flex-wrap gap-2">
                        @foreach($sections as $index => $section)
                            <div class="inline-flex items-center gap-1">
                                <button
                                    type="button"
                                    class="inline-flex items-center rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-sm font-medium text-zinc-800 hover:bg-zinc-100 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
                                    wire:click="openSectionModal({{ $index }})"
                                >
                                    {{ \Illuminate\Support\Str::limit($section['heading'] ?? __('Untitled section'), 40) }}
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex items-center rounded-full border border-transparent px-1 py-0.5 text-sm text-red-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/40"
                                    wire:click.stop="removeSection({{ $index }})"
                                    aria-label="{{ __('Remove section') }}"
                                >
                                    ✕
                                </button>
                            </div>
                        @endforeach
                    </div>
                @else
                    <flux:text variant="subtle" class="text-sm">{{ __('No sections added yet.') }}</flux:text>
                @endif

                <flux:button type="button" variant="outline" size="sm" icon="plus" wire:click="openSectionModal">
                    {{ __('Add section') }}
                </flux:button>
            </div>
        </flux:card>

        {{-- Card 4: Learn More --}}
        <flux:card class="w-full">
            <flux:heading size="lg" class="mb-4">{{ __('Learn More') }}</flux:heading>
            <div class="space-y-4">
                @foreach($learnMoreLinks as $index => $link)
                    <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700" wire:key="learn-more-{{ $index }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                                <flux:input
                                    wire:model="learnMoreLinks.{{ $index }}.name"
                                    :label="__('Name')"
                                    type="text"
                                />
                                <flux:input
                                    wire:model="learnMoreLinks.{{ $index }}.url"
                                    :label="__('Link')"
                                    type="text"
                                />
                            </div>
                            <flux:button
                                type="button"
                                variant="ghost"
                                size="sm"
                                icon="trash"
                                wire:click="removeLearnMoreLink({{ $index }})"
                                class="shrink-0 text-red-600"
                            >
                                {{ __('Remove') }}
                            </flux:button>
                        </div>
                    </div>
                @endforeach
                <flux:button type="button" variant="outline" size="sm" icon="plus" wire:click="addLearnMoreLink">
                    {{ __('+Add Link') }}
                </flux:button>
            </div>
        </flux:card>

        {{-- Card 5: FAQs --}}
        <flux:card class="w-full">
            <flux:heading size="lg" class="mb-4">{{ __('FAQs') }}</flux:heading>
            <div class="space-y-4">
                @foreach($faqs as $index => $faq)
                    <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700" wire:key="faq-{{ $index }}">
                        <div class="flex items-center justify-between gap-4">
                            <div class="min-w-0 flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                                <flux:input
                                    wire:model="faqs.{{ $index }}.question"
                                    :label="__('Question')"
                                    type="text"
                                />
                                <flux:textarea
                                    wire:model="faqs.{{ $index }}.answer"
                                    :label="__('Answer')"
                                    rows="3"
                                />
                            </div>
                            <flux:button
                                type="button"
                                variant="ghost"
                                size="sm"
                                icon="trash"
                                wire:click="removeFaq({{ $index }})"
                                class="shrink-0 text-red-600"
                            >
                                {{ __('Remove') }}
                            </flux:button>
                        </div>
                    </div>
                @endforeach
                <flux:button type="button" variant="outline" size="sm" icon="plus" wire:click="addFaq">
                    {{ __('Add FAQ') }}
                </flux:button>
            </div>
        </flux:card>

        {{-- Card 5: Related Resources & Publishing --}}
        <flux:card class="w-full">
            <flux:heading size="lg" class="mb-4">{{ __('Related & Publishing') }}</flux:heading>
            <div class="space-y-6">
                <flux:field>
                    <flux:label>{{ __('Related Resources') }}</flux:label>
                    @if($primary_category_id || !empty($secondary_category_ids))
                        <flux:description class="mb-2">{{ __('Resources in the same primary or secondary categories (excluding this one).') }}</flux:description>
                        @if($this->relatedResourcesOptions->isEmpty())
                            <flux:text variant="subtle" class="text-sm">{{ __('No other resources in selected categories.') }}</flux:text>
                        @else
                            @if(count($related_resource_ids) > 0)
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach($this->relatedResourcesOptions->whereIn('id', $related_resource_ids) as $res)
                                        <span class="inline-flex items-center rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-sm dark:border-zinc-600 dark:bg-zinc-800" title="{{ $res->title }}">{{ \Illuminate\Support\Str::limit($res->title, 40) }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <x-slide-over
                                title="{{ __('Related Resources') }}"
                                :items="$this->relatedResourcesOptions"
                                item-value="id"
                                item-label="title"
                                selected-ids-attribute="related_resource_ids"
                                select-all-action="selectAllRelatedResources"
                                unselect-all-action="clearRelatedResources"
                            >
                                <x-slot:trigger>
                                    <flux:button type="button" variant="outline" size="sm" icon="plus">
                                        {{ __('Update Related Resource') }}
                                    </flux:button>
                                </x-slot:trigger>
                            </x-slide-over>
                        @endif
                    @else
                        <flux:text variant="subtle" class="text-sm">{{ __('Select primary or secondary category to see related resources.') }}</flux:text>
                    @endif
                    <flux:error name="related_resource_ids" />
                </flux:field>
            </div>
        </flux:card>

        <div class="flex justify-end gap-2">
            <flux:button variant="ghost" :href="route('resources')" wire:navigate class="min-w-24">
                {{ __('Cancel') }}
            </flux:button>
            <flux:button variant="primary" type="submit" class="min-w-32">
                {{ __('Update Resource') }}
            </flux:button>
        </div>
    </form>

    <flux:modal 
        wire:model="sectionModalOpen" 
        name="section-modal" 
        class="w-[70vw] h-[71vh] max-w-[70vw] max-h-[71vh]"
        @close="closeSectionModal"
    >

        @if($sectionModalOpen)
            <form
                wire:key="section-form-{{ $sectionFormKey }}"
                wire:submit.prevent="handleSectionSubmit"
                data-tinymce-submit="handleSectionSubmit"
                class="space-y-6"
            >
                <div class="space-y-4">
                    <flux:heading size="lg">
                        {{ $editingSectionIndex === null ? __('Add section') : __('Edit section') }}
                    </flux:heading>

                    <flux:input
                        wire:model="sectionHeading"
                        :label="__('Heading')"
                        type="text"
                        required
                    />

                    <x-tinymce-editor
                        wireModel="sectionContent"
                        :label="__('Content')"
                        :value="$sectionContent"
                        :id="'section-modal-content-' . $sectionFormKey"
                    />
                </div>

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button type="button" variant="ghost">
                            {{ __('Cancel') }}
                        </flux:button>
                    </flux:modal.close>

                    @if($editingSectionIndex === null)
                        <flux:button
                            type="button"
                            variant="outline"
                            wire:target="handleSectionSubmit"
                            wire:loading.attr="disabled"
                            x-on:click="$wire.set('sectionModalAction', 'save_and_next'); $el.closest('form').requestSubmit();"
                        >
                            <span wire:loading.remove wire:target="handleSectionSubmit">
                                {{ __('Save and Next') }}
                            </span>
                            <span wire:loading wire:target="handleSectionSubmit">
                                {{ __('Preparing next editor...') }}
                            </span>
                        </flux:button>

                        <flux:button
                            type="button"
                            variant="primary"
                            wire:target="handleSectionSubmit"
                            wire:loading.attr="disabled"
                            x-on:click="$wire.set('sectionModalAction', 'save'); $el.closest('form').requestSubmit();"
                        >
                            <span wire:loading.remove wire:target="handleSectionSubmit">
                                {{ __('Save') }}
                            </span>
                            <span wire:loading wire:target="handleSectionSubmit">
                                {{ __('Saving...') }}
                            </span>
                        </flux:button>
                    @else
                        <flux:button
                            type="button"
                            variant="primary"
                            wire:target="handleSectionSubmit"
                            wire:loading.attr="disabled"
                            x-on:click="$wire.set('sectionModalAction', 'update'); $el.closest('form').requestSubmit();"
                        >
                            <span wire:loading.remove wire:target="handleSectionSubmit">
                                {{ __('Update') }}
                            </span>
                            <span wire:loading wire:target="handleSectionSubmit">
                                {{ __('Updating...') }}
                            </span>
                        </flux:button>
                    @endif
                </div>
            </form>
        @endif
    </flux:modal>
</div>
