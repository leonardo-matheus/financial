<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Input extends Component
{
    public function __construct(
        public string $name,
        public string $label,
        public string $type = 'text',
        public ?string $value = null,
        public bool $required = false,
        public ?string $autocomplete = null,
    ) {}

    public function id(): string
    {
        return 'input-'.str_replace(['[', ']', '.'], '-', $this->name);
    }

    public function render(): View
    {
        return view('components.input');
    }
}
