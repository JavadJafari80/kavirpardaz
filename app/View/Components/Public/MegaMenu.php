<?php

namespace App\View\Components\Public;

use Packages\Site\Services\PublicMenuService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Renders a database-driven mega menu. Same data feeds:
 *  - mega:   desktop full-width panel under the header
 *  - mobile: accordion inside the burger menu
 *  - footer: compact links
 *
 * $type: software (catalog products) | hardware (store categories)
 */
class MegaMenu extends Component
{
    /** @var array<int, array{title: string, icon: string, items: array<int, array{label: string, url: string, description: string|null}>}> */
    public array $groups;

    public string $menuId;

    public string $panelId;

    public string $ctaUrl;

    public string $ctaLabel;

    public function __construct(
        PublicMenuService $menu,
        public string $variant = 'mega',
        public string $type = 'software',
        public string $label = 'نرم‌افزار',
    ) {
        $isHardware = $this->type === 'hardware';

        $this->groups = $isHardware
            ? $menu->hardwareMegaMenuGroups()
            : $menu->megaMenuGroups();

        $suffix = $isHardware ? 'Hardware' : 'Software';
        $this->menuId = 'kpaMega'.$suffix;
        $this->panelId = 'kpaMegaPanel'.$suffix;
        $this->ctaUrl = $isHardware ? route('shop.index') : route('pricing');
        $this->ctaLabel = $isHardware ? 'مشاهده همه سخت‌افزار' : 'مشاهده همه نرم‌افزارها';
    }

    public function render(): View
    {
        return view('components.public.mega-menu');
    }
}
