<?php

use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\ResourceFaq;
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

    #[Validate('required|string|max:255')]
    public string $title = '';

    #[Validate('required|string|max:255|unique:resources,slug')]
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

    /** When true = published, when false = draft. Default published. */
    public bool $isPublished = true;

    /** @var array<int, array{heading: string, content: string}> */
    public array $sections = [];

    /** @var array<int, array{question: string, answer: string}> */
    public array $faqs = [];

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
        $categoryIds = array_values(array_filter(array_merge(
            $this->primary_category_id ? [$this->primary_category_id] : [],
            $this->secondary_category_ids
        )));

        if (empty($categoryIds)) {
            return collect();
        }

        try {
            return Resource::query()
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

    public function addSection(): void
    {
        $this->sections[] = ['heading' => '', 'content' => ''];
        $this->dispatch('refresh-tinymce');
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

    public function store(): void
    {
        $this->slug = Str::slug($this->title);

        $this->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:resources,slug',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'primary_category_id' => 'required|exists:resource_categories,id',
            'secondary_category_ids' => 'array',
            'secondary_category_ids.*' => 'integer|exists:resource_categories,id',
            'related_resource_ids' => 'array',
            'related_resource_ids.*' => 'exists:resources,id',
        ]);

        $resource = Resource::create([
            'title' => $this->title,
            'slug' => $this->slug,
            'primary_category_id' => $this->primary_category_id,
            'is_featured' => $this->is_featured,
            'status' => $this->isPublished ? 'published' : 'draft',
        ]);

        if ($this->thumbnail) {
            $resource->addMedia($this->thumbnail->getRealPath())
                ->usingName($this->thumbnail->getClientOriginalName())
                ->usingFileName($this->thumbnail->getClientOriginalName())
                ->toMediaCollection('thumbnail');
        }

        $syncData = [];
        foreach ($this->secondary_category_ids as $categoryId) {
            $syncData[$categoryId] = ['is_featured' => $this->secondary_category_featured[$categoryId] ?? false];
        }
        $resource->secondaryCategories()->sync($syncData);

        $resource->relatedResources()->sync(array_values($this->related_resource_ids));

        foreach ($this->sections as $i => $section) {
            if (trim($section['heading'] ?? '') !== '' || trim($section['content'] ?? '') !== '') {
                ResourceSection::create([
                    'resource_id' => $resource->id,
                    'heading' => $section['heading'] ?? '',
                    'content' => $section['content'] ?? '',
                    'sort_order' => $i,
                ]);
            }
        }

        foreach ($this->faqs as $i => $faq) {
            if (trim($faq['question'] ?? '') !== '' || trim($faq['answer'] ?? '') !== '') {
                ResourceFaq::create([
                    'resource_id' => $resource->id,
                    'question' => $faq['question'] ?? '',
                    'answer' => $faq['answer'] ?? '',
                    'sort_order' => $i,
                ]);
            }
        }

        toast()->success(__('Resource created successfully.'));

        $this->redirect(route('resources'), navigate: true);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
    <x-slot:title>
        {{ __('Create Resource') }}
    </x-slot:title>
    <div>
        <flux:heading size="lg">{{ __('Create Resource') }}</flux:heading>
        <flux:text class="mt-2">{{ __('Add a new resource') }}</flux:text>
    </div>

    <form wire:submit="store" data-tinymce-submit="store" class="space-y-6">
        {{-- Card 1: Basic Information --}}
        <flux:card class="w-full">
            <flux:heading size="lg" class="mb-4">{{ __('Basic Information') }}</flux:heading>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <flux:input
                    wire:model="title"
                    :label="__('Title')"
                    type="text"
                    autofocus
                    :error="$errors->first('title')"
                />
                <flux:field>
                    <flux:label>{{ __('Primary Category') }}</flux:label>
                    <flux:select wire:model.live="primary_category_id" class="w-full">
                            <flux:select.option :value="null">Select Category</flux:select.option>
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
                    <flux:description>{{ __('Upload a thumbnail image (max 2MB)') }}</flux:description>
                    @if($thumbnail)
                        <div class="mt-2">
                            <img src="{{ $thumbnail->temporaryUrl() }}" alt="Preview" class="h-32 w-32 rounded-lg object-cover" />
                            <flux:text variant="subtle" class="mt-1 text-sm">{{ __('Thumbnail preview') }}</flux:text>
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
                @foreach($sections as $index => $section)
                    <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700" wire:key="section-{{ $index }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1 space-y-2">
                                <flux:input wire:model="sections.{{ $index }}.heading" :label="__('Heading')" type="text" />
                                <x-tinymce-editor
                                    :wire-model="'sections.' . $index . '.content'"
                                    :value="$section['content'] ?? ''"
                                    :label="__('Content')"
                                    :id="'section-content-' . $index"
                                />
                            </div>
                            <flux:button type="button" variant="ghost" size="sm" icon="trash" wire:click="removeSection({{ $index }})" class="shrink-0 text-red-600">{{ __('Remove') }}</flux:button>
                        </div>
                    </div>
                @endforeach
                <flux:button type="button" variant="outline" size="sm" icon="plus" wire:click="addSection">{{ __('Add section') }}</flux:button>
            </div>
        </flux:card>

        {{-- Card 4: FAQs --}}
        <flux:card class="w-full">
            <flux:heading size="lg" class="mb-4">{{ __('FAQs') }}</flux:heading>
            <div class="space-y-4">
                @foreach($faqs as $index => $faq)
                    <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700" wire:key="faq-{{ $index }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1 space-y-2">
                                <flux:input wire:model="faqs.{{ $index }}.question" :label="__('Question')" type="text" />
                                <flux:textarea wire:model="faqs.{{ $index }}.answer" :label="__('Answer')" rows="3" />
                            </div>
                            <flux:button type="button" variant="ghost" size="sm" icon="trash" wire:click="removeFaq({{ $index }})" class="shrink-0 text-red-600">{{ __('Remove') }}</flux:button>
                        </div>
                    </div>
                @endforeach
                <flux:button type="button" variant="outline" size="sm" icon="plus" wire:click="addFaq">{{ __('Add FAQ') }}</flux:button>
            </div>
        </flux:card>

        {{-- Card 5: Related Resources & Publishing --}}
        <flux:card class="w-full">
            <flux:heading size="lg" class="mb-4">{{ __('Related & Publishing') }}</flux:heading>
            <div class="space-y-6">
                <flux:field>
                    <flux:label>{{ __('Related Resources') }}</flux:label>
                    @if($primary_category_id)
                        <flux:description class="mb-2">{{ __('Resources in the same primary or secondary categories.') }}</flux:description>
                        @if($this->relatedResourcesOptions->isEmpty())
                            <flux:text variant="subtle" class="text-sm">{{ __('No other resources in selected categories yet.') }}</flux:text>
                        @else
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
                                        {{ __('Add related Resource') }}
                                    </flux:button>
                                </x-slot:trigger>
                            </x-slide-over>
                            @if(count($related_resource_ids) > 0)
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach($this->relatedResourcesOptions->whereIn('id', $related_resource_ids) as $res)
                                        <span class="inline-flex items-center rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-xs dark:border-zinc-600 dark:bg-zinc-800" title="{{ $res->title }}">{{ \Illuminate\Support\Str::limit($res->title, 40) }}</span>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    @else
                        <flux:text variant="subtle" class="text-sm">{{ __('Select primary category to see related resources.') }}</flux:text>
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
                {{ __('Create Resource') }}
            </flux:button>
        </div>
    </form>
</div>

