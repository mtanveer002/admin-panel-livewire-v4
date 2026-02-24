<?php

namespace App\Helpers;

class Toast
{
    protected int $duration = 5000;

    protected ?string $heading = null;

    protected ?string $position = null;

    public function success(string $text, ?string $heading = null, ?int $duration = null): self
    {
        return $this->flash('success', $text, $heading, $duration);
    }

    public function info(string $text, ?string $heading = null, ?int $duration = null): self
    {
        return $this->flash('info', $text, $heading, $duration);
    }

    public function warning(string $text, ?string $heading = null, ?int $duration = null): self
    {
        return $this->flash('warning', $text, $heading, $duration);
    }

    public function danger(string $text, ?string $heading = null, ?int $duration = null): self
    {
        return $this->flash('danger', $text, $heading, $duration);
    }

    public function message(string $text, string $variant = 'success', ?string $heading = null, ?int $duration = null): self
    {
        return $this->flash($variant, $text, $heading, $duration);
    }

    protected function flash(string $variant, string $text, ?string $heading = null, ?int $duration = null): self
    {
        session()->flash('flux-toast', [
            'variant' => $variant,
            'text' => $text,
            'heading' => $heading ?? $this->heading,
            'duration' => $duration ?? $this->duration,
            'position' => $this->position,
        ]);

        return $this;
    }
}
