<?php

namespace App\Livewire;

use Livewire\Component;

class ToastSessionBridge extends Component
{
    public function mount(): void
    {
        $data = session('flux-toast');

        if (! is_array($data)) {
            return;
        }

        $slots = [
            'text' => $data['text'] ?? '',
            'heading' => $data['heading'] ?? null,
        ];
        $dataset = array_filter([
            'variant' => $data['variant'] ?? null,
            'position' => $data['position'] ?? null,
        ]);
        $duration = (int) ($data['duration'] ?? 5000);

        $this->dispatch('toast-show', duration: $duration, slots: $slots, dataset: $dataset);

        session()->forget('flux-toast');
    }

    public function render()
    {
        return view('livewire.toast-session-bridge');
    }
}
