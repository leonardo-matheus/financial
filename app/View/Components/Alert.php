<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Alert extends Component
{
    public function __construct(public string $type = 'success') {}

    public function classes(): string
    {
        return match ($this->type) {
            'success' => 'bg-accent-success/10 border-accent-success/30 text-accent-success',
            'warning' => 'bg-yellow-500/10 border-yellow-500/30 text-yellow-300',
            'error'   => 'bg-accent-danger/10 border-accent-danger/30 text-accent-danger',
            default   => 'bg-bg-tertiary border-[color:var(--border-subtle)] text-text-secondary',
        };
    }

    public function render(): View
    {
        return view('components.alert');
    }
}
