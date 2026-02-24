@props([
    'name',
    'title',
    'cancelLabel' => __('Cancel'),
    'class' => 'min-w-[22rem]',
])

<flux:modal :name="$name" :class="$class">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ $title }}</flux:heading>
            @if($slot->isNotEmpty())
                <flux:text class="mt-2">
                    {{ $slot }}
                </flux:text>
            @endif
        </div>
        <div class="flex gap-2">
            <flux:spacer />
            <flux:modal.close>
                <flux:button variant="ghost">{{ $cancelLabel }}</flux:button>
            </flux:modal.close>
            {{ $confirm ?? '' }}
        </div>
    </div>
</flux:modal>
