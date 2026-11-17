<?php

namespace App\View\Components\Public;

use App\Services\PublicMenuService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Renders the database-driven product menu. The same data feeds three
 * presentations:
 *  - mega:   the desktop header mega menu
 *  - mobile: the expandable accordion inside the mobile menu
 *  - footer: the compact footer product links
 */
class MegaMenu extends Component
{
    public array $groups;

    public function __construct(PublicMenuService $menu, public string $variant = 'mega')
    {
        $this->groups = $menu->megaMenuGroups();
    }

    public function render(): View
    {
        return view('components.public.mega-menu');
    }
}
