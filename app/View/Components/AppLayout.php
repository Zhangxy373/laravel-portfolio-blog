<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public ?string $seoImage = null,
        public ?string $canonical = null,
        public ?string $robots = null
    ) {}

    public function render(): View
    {
        return view('layouts.app');
    }
}
