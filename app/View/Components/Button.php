<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Button extends Component
{
    public function __construct(
        public string $variant = 'primary',
        public string $type = 'button',
    ) {}

    public function classes(): string
    {
        $base = 'inline-flex items-center justify-center px-4 py-2 rounded-card font-display font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2';

        return match ($this->variant) {
            'primary'   => "{$base} bg-accent text-bg-primary hover:opacity-90 focus-visible:outline-accent",
            'secondary' => "{$base} bg-bg-tertiary text-text-primary hover:bg-bg-card focus-visible:outline-text-secondary",
            'danger'    => "{$base} bg-accent-danger text-white hover:opacity-90 focus-visible:outline-accent-danger",
            default     => $base,
        };
    }

    public function render(): View
    {
        return view('components.button');
    }
}
