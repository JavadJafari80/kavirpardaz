<?php

namespace Packages\Site\Http\Livewire\Admin;

use Packages\Site\Models\AboutMilestone;
use Packages\Site\Models\AboutPartner;
use Packages\Site\Models\AboutStat;
use Packages\Site\Models\AboutTeamMember;
use Packages\Site\Models\AboutValue;
use Packages\Site\Services\AboutPageService;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class AboutPageManager extends Component
{
    use WithFileUploads;

    public string $tab = 'content';

    // Settings
    public string $hero_badge = '';

    public string $hero_title = '';

    public string $hero_subtitle = '';

    public string $hero_button_label = '';

    public string $hero_button_url = '';

    public string $intro_title = '';

    public string $intro_body = '';

    public $intro_image = null;

    public bool $remove_intro_image = false;

    public ?string $existing_intro_image = null;

    public string $mission = '';

    public string $vision = '';

    public bool $show_stats = true;

    public bool $show_values = true;

    public string $values_title = '';

    public string $values_subtitle = '';

    public bool $show_partners = true;

    public string $partners_title = '';

    public string $partners_subtitle = '';

    public bool $show_team = true;

    public string $team_title = '';

    public string $team_subtitle = '';

    public string $team_all_label = '';

    public string $team_all_url = '';

    public bool $show_org_chart = true;

    public string $org_chart_title = '';

    public bool $show_timeline = true;

    public string $timeline_title = '';

    public string $timeline_subtitle = '';

    public bool $show_cta = true;

    public string $cta_title = '';

    public string $cta_body = '';

    public string $cta_button_label = '';

    public string $cta_button_url = '';

    public $cta_image = null;

    public bool $remove_cta_image = false;

    public ?string $existing_cta_image = null;

    public string $meta_title = '';

    public string $meta_description = '';

    // Generic item form
    public bool $showItemForm = false;

    public string $itemType = '';

    public ?int $editingItemId = null;

    public string $item_title = '';

    public string $item_value = '';

    public string $item_label = '';

    public string $item_description = '';

    public string $item_icon = 'fas fa-gem';

    public string $item_name = '';

    public string $item_role = '';

    public string $item_department = '';

    public string $item_bio = '';

    public string $item_email = '';

    public string $item_phone = '';

    public string $item_linkedin = '';

    public string $item_telegram = '';

    public string $item_instagram = '';

    public string $item_year = '';

    public string $item_website = '';

    public string $item_parent_id = '';

    public string $item_level = '1';

    public string $item_sort = '0';

    public bool $item_active = true;

    public bool $item_show_in_chart = true;

    public $item_image = null;

    public bool $item_remove_image = false;

    public ?string $item_existing_image = null;

    protected $queryString = ['tab' => ['except' => 'content']];

    public function mount(AboutPageService $service): void
    {
        $this->fillFromSettings($service);
    }

    public function setTab(string $tab): void
    {
        $allowed = ['content', 'stats', 'values', 'partners', 'team', 'timeline', 'seo'];
        if (in_array($tab, $allowed, true)) {
            $this->tab = $tab;
            $this->closeItemForm();
        }
    }

    public function saveContent(AboutPageService $service): void
    {
        $this->validate([
            'hero_title' => 'required|string|max:255',
            'intro_image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
            'cta_button_url' => 'nullable|string|max:500',
        ]);

        $this->validate([
            'cta_image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
        ]);

        $service->saveSettings([
            'hero_badge' => $this->hero_badge,
            'hero_title' => $this->hero_title,
            'hero_subtitle' => $this->hero_subtitle,
            'hero_button_label' => $this->hero_button_label,
            'hero_button_url' => $this->hero_button_url,
            'intro_title' => $this->intro_title,
            'intro_body' => $this->intro_body,
            'mission' => $this->mission,
            'vision' => $this->vision,
            'show_stats' => $this->show_stats,
            'show_values' => $this->show_values,
            'values_title' => $this->values_title,
            'values_subtitle' => $this->values_subtitle,
            'show_partners' => $this->show_partners,
            'partners_title' => $this->partners_title,
            'partners_subtitle' => $this->partners_subtitle,
            'show_team' => false,
            'team_title' => $this->team_title,
            'team_subtitle' => $this->team_subtitle,
            'team_all_label' => $this->team_all_label,
            'team_all_url' => $this->team_all_url,
            'show_org_chart' => $this->show_org_chart,
            'org_chart_title' => $this->org_chart_title,
            'show_timeline' => $this->show_timeline,
            'timeline_title' => $this->timeline_title,
            'timeline_subtitle' => $this->timeline_subtitle,
            'show_cta' => $this->show_cta,
            'cta_title' => $this->cta_title,
            'cta_body' => $this->cta_body,
            'cta_button_label' => $this->cta_button_label,
            'cta_button_url' => $this->cta_button_url,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
        ], $this->intro_image ?: null, $this->remove_intro_image, $this->cta_image ?: null, $this->remove_cta_image);

        $this->intro_image = null;
        $this->remove_intro_image = false;
        $this->cta_image = null;
        $this->remove_cta_image = false;
        $this->fillFromSettings($service);
        session()->flash('success', 'محتوای صفحه درباره ما ذخیره شد.');
    }

    public function clearIntroImage(): void
    {
        $this->intro_image = null;
        $this->remove_intro_image = true;
        $this->existing_intro_image = null;
    }

    public function clearCtaImage(): void
    {
        $this->cta_image = null;
        $this->remove_cta_image = true;
        $this->existing_cta_image = null;
    }

    public function openItemForm(string $type, ?int $id = null): void
    {
        $this->resetValidation();
        $this->resetItemForm();
        $this->itemType = $type;
        $this->editingItemId = $id;
        $this->showItemForm = true;

        if (! $id) {
            return;
        }

        match ($type) {
            'stat' => $this->loadStat($id),
            'value' => $this->loadValue($id),
            'partner' => $this->loadPartner($id),
            'team' => $this->loadTeam($id),
            'milestone' => $this->loadMilestone($id),
            default => null,
        };
    }

    public function closeItemForm(): void
    {
        $this->showItemForm = false;
        $this->editingItemId = null;
        $this->resetItemForm();
    }

    public function saveItem(AboutPageService $service): void
    {
        match ($this->itemType) {
            'stat' => $this->persistStat(),
            'value' => $this->persistValue(),
            'partner' => $this->persistPartner(),
            'team' => $this->persistTeam(),
            'milestone' => $this->persistMilestone(),
            default => null,
        };

        $service->flushCache();
        $this->closeItemForm();
        session()->flash('success', 'مورد ذخیره شد.');
    }

    public function deleteItem(string $type, int $id, AboutPageService $service): void
    {
        match ($type) {
            'stat' => AboutStat::findOrFail($id)->delete(),
            'value' => AboutValue::findOrFail($id)->delete(),
            'partner' => $this->deletePartner($id),
            'team' => $this->deleteTeam($id),
            'milestone' => AboutMilestone::findOrFail($id)->delete(),
            default => null,
        };

        $service->flushCache();
        session()->flash('success', 'مورد حذف شد.');
    }

    public function render()
    {
        return view('livewire.admin.about.about-page-manager', [
            'stats' => AboutStat::query()->orderBy('sort_order')->orderBy('id')->get(),
            'values' => AboutValue::query()->orderBy('sort_order')->orderBy('id')->get(),
            'partners' => AboutPartner::query()->orderBy('sort_order')->orderBy('id')->get(),
            'teamMembers' => AboutTeamMember::query()->orderBy('level')->orderBy('sort_order')->orderBy('id')->get(),
            'milestones' => AboutMilestone::query()->orderBy('sort_order')->orderBy('id')->get(),
        ])->layout('admin.layouts.master');
    }

    private function fillFromSettings(AboutPageService $service): void
    {
        $s = $service->settings();
        $this->hero_badge = (string) $s->hero_badge;
        $this->hero_title = (string) $s->hero_title;
        $this->hero_subtitle = (string) $s->hero_subtitle;
        $this->hero_button_label = (string) ($s->hero_button_label ?? '');
        $this->hero_button_url = (string) ($s->hero_button_url ?? '');
        $this->intro_title = (string) $s->intro_title;
        $this->intro_body = (string) $s->intro_body;
        $this->existing_intro_image = $s->intro_image;
        $this->mission = (string) $s->mission;
        $this->vision = (string) $s->vision;
        $this->show_stats = (bool) $s->show_stats;
        $this->show_values = (bool) $s->show_values;
        $this->values_title = (string) $s->values_title;
        $this->values_subtitle = (string) $s->values_subtitle;
        $this->show_partners = (bool) $s->show_partners;
        $this->partners_title = (string) $s->partners_title;
        $this->partners_subtitle = (string) $s->partners_subtitle;
        $this->show_team = (bool) $s->show_team;
        $this->team_title = (string) $s->team_title;
        $this->team_subtitle = (string) $s->team_subtitle;
        $this->team_all_label = (string) ($s->team_all_label ?? '');
        $this->team_all_url = (string) ($s->team_all_url ?? '');
        $this->show_org_chart = (bool) $s->show_org_chart;
        $this->org_chart_title = (string) $s->org_chart_title;
        $this->show_timeline = (bool) $s->show_timeline;
        $this->timeline_title = (string) $s->timeline_title;
        $this->timeline_subtitle = (string) $s->timeline_subtitle;
        $this->show_cta = (bool) $s->show_cta;
        $this->cta_title = (string) $s->cta_title;
        $this->cta_body = (string) $s->cta_body;
        $this->cta_button_label = (string) $s->cta_button_label;
        $this->cta_button_url = (string) $s->cta_button_url;
        $this->existing_cta_image = $s->cta_image ?? null;
        $this->meta_title = (string) $s->meta_title;
        $this->meta_description = (string) $s->meta_description;
    }

    private function resetItemForm(): void
    {
        $this->item_title = '';
        $this->item_value = '';
        $this->item_label = '';
        $this->item_description = '';
        $this->item_icon = 'fas fa-gem';
        $this->item_name = '';
        $this->item_role = '';
        $this->item_department = '';
        $this->item_bio = '';
        $this->item_email = '';
        $this->item_phone = '';
        $this->item_linkedin = '';
        $this->item_telegram = '';
        $this->item_instagram = '';
        $this->item_year = '';
        $this->item_website = '';
        $this->item_parent_id = '';
        $this->item_level = '1';
        $this->item_sort = '0';
        $this->item_active = true;
        $this->item_show_in_chart = true;
        $this->item_image = null;
        $this->item_remove_image = false;
        $this->item_existing_image = null;
    }

    private function loadStat(int $id): void
    {
        $row = AboutStat::findOrFail($id);
        $this->item_icon = $row->icon;
        $this->item_value = $row->value;
        $this->item_label = $row->label;
        $this->item_sort = (string) $row->sort_order;
        $this->item_active = $row->is_active;
    }

    private function loadValue(int $id): void
    {
        $row = AboutValue::findOrFail($id);
        $this->item_title = $row->title;
        $this->item_description = (string) $row->description;
        $this->item_icon = $row->icon;
        $this->item_sort = (string) $row->sort_order;
        $this->item_active = $row->is_active;
    }

    private function loadPartner(int $id): void
    {
        $row = AboutPartner::findOrFail($id);
        $this->item_name = $row->name;
        $this->item_website = (string) $row->website_url;
        $this->item_description = (string) $row->description;
        $this->item_existing_image = $row->logo_path;
        $this->item_sort = (string) $row->sort_order;
        $this->item_active = $row->is_active;
    }

    private function loadTeam(int $id): void
    {
        $row = AboutTeamMember::findOrFail($id);
        $this->item_name = $row->name;
        $this->item_role = $row->role_title;
        $this->item_department = (string) $row->department;
        $this->item_bio = (string) $row->bio;
        $this->item_email = (string) $row->email;
        $this->item_phone = (string) $row->phone;
        $this->item_linkedin = (string) ($row->linkedin_url ?? '');
        $this->item_telegram = (string) ($row->telegram_url ?? '');
        $this->item_instagram = (string) ($row->instagram_url ?? '');
        $this->item_parent_id = $row->parent_id ? (string) $row->parent_id : '';
        $this->item_level = (string) $row->level;
        $this->item_existing_image = $row->photo_path;
        $this->item_sort = (string) $row->sort_order;
        $this->item_active = $row->is_active;
        $this->item_show_in_chart = $row->show_in_chart;
    }

    private function loadMilestone(int $id): void
    {
        $row = AboutMilestone::findOrFail($id);
        $this->item_year = $row->year_label;
        $this->item_title = $row->title;
        $this->item_description = (string) $row->description;
        $this->item_icon = (string) ($row->icon ?: 'fas fa-flag');
        $this->item_sort = (string) $row->sort_order;
        $this->item_active = $row->is_active;
    }

    private function persistStat(): void
    {
        $this->validate([
            'item_value' => 'required|string|max:50',
            'item_label' => 'required|string|max:120',
            'item_icon' => 'nullable|string|max:80',
        ]);

        $row = $this->editingItemId ? AboutStat::findOrFail($this->editingItemId) : new AboutStat;
        $row->fill([
            'icon' => $this->item_icon ?: 'fas fa-chart-line',
            'value' => $this->item_value,
            'label' => $this->item_label,
            'sort_order' => (int) $this->item_sort,
            'is_active' => $this->item_active,
        ])->save();
    }

    private function persistValue(): void
    {
        $this->validate([
            'item_title' => 'required|string|max:120',
            'item_description' => 'nullable|string|max:1000',
        ]);

        $row = $this->editingItemId ? AboutValue::findOrFail($this->editingItemId) : new AboutValue;
        $row->fill([
            'title' => $this->item_title,
            'description' => $this->item_description,
            'icon' => $this->item_icon ?: 'fas fa-gem',
            'sort_order' => (int) $this->item_sort,
            'is_active' => $this->item_active,
        ])->save();
    }

    private function persistPartner(): void
    {
        $this->validate([
            'item_name' => 'required|string|max:120',
            'item_website' => 'nullable|url|max:500',
            'item_image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif,svg|max:2048',
        ]);

        $row = $this->editingItemId ? AboutPartner::findOrFail($this->editingItemId) : new AboutPartner;
        $row->name = $this->item_name;
        $row->website_url = $this->item_website !== '' ? $this->item_website : null;
        $row->description = $this->item_description !== '' ? $this->item_description : null;
        $row->sort_order = (int) $this->item_sort;
        $row->is_active = $this->item_active;

        if ($this->item_image) {
            $path = $this->item_image->store('about/partners', 'public');
            if ($row->logo_path) {
                Storage::disk('public')->delete($row->logo_path);
            }
            $row->logo_path = $path;
        } elseif ($this->item_remove_image && $row->logo_path) {
            Storage::disk('public')->delete($row->logo_path);
            $row->logo_path = null;
        }

        $row->save();
    }

    private function persistTeam(): void
    {
        $this->validate([
            'item_name' => 'required|string|max:120',
            'item_role' => 'required|string|max:120',
            'item_parent_id' => 'nullable|exists:about_team_members,id',
            'item_image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
        ]);

        $parentId = $this->item_parent_id !== '' ? (int) $this->item_parent_id : null;
        if ($this->editingItemId && $parentId === $this->editingItemId) {
            $this->addError('item_parent_id', 'فرد نمی‌تواند مدیر خودش باشد.');

            return;
        }

        $row = $this->editingItemId ? AboutTeamMember::findOrFail($this->editingItemId) : new AboutTeamMember;
        $row->fill([
            'parent_id' => $parentId,
            'name' => $this->item_name,
            'role_title' => $this->item_role,
            'department' => $this->item_department !== '' ? $this->item_department : null,
            'bio' => $this->item_bio !== '' ? $this->item_bio : null,
            'email' => $this->item_email !== '' ? $this->item_email : null,
            'phone' => $this->item_phone !== '' ? $this->item_phone : null,
            'linkedin_url' => $this->item_linkedin !== '' ? $this->item_linkedin : null,
            'telegram_url' => $this->item_telegram !== '' ? $this->item_telegram : null,
            'instagram_url' => $this->item_instagram !== '' ? $this->item_instagram : null,
            'level' => max(1, min(5, (int) $this->item_level)),
            'sort_order' => (int) $this->item_sort,
            'is_active' => $this->item_active,
            'show_in_chart' => $this->item_show_in_chart,
        ]);

        if ($this->item_image) {
            $path = $this->item_image->store('about/team', 'public');
            if ($row->photo_path) {
                Storage::disk('public')->delete($row->photo_path);
            }
            $row->photo_path = $path;
        } elseif ($this->item_remove_image && $row->photo_path) {
            Storage::disk('public')->delete($row->photo_path);
            $row->photo_path = null;
        }

        $row->save();
    }

    private function persistMilestone(): void
    {
        $this->validate([
            'item_year' => 'required|string|max:30',
            'item_title' => 'required|string|max:180',
        ]);

        $row = $this->editingItemId ? AboutMilestone::findOrFail($this->editingItemId) : new AboutMilestone;
        $row->fill([
            'year_label' => $this->item_year,
            'title' => $this->item_title,
            'description' => $this->item_description !== '' ? $this->item_description : null,
            'icon' => $this->item_icon !== '' ? $this->item_icon : 'fas fa-flag',
            'sort_order' => (int) $this->item_sort,
            'is_active' => $this->item_active,
        ])->save();
    }

    private function deletePartner(int $id): void
    {
        $row = AboutPartner::findOrFail($id);
        if ($row->logo_path) {
            Storage::disk('public')->delete($row->logo_path);
        }
        $row->delete();
    }

    private function deleteTeam(int $id): void
    {
        $row = AboutTeamMember::findOrFail($id);
        AboutTeamMember::where('parent_id', $row->id)->update(['parent_id' => $row->parent_id]);
        if ($row->photo_path) {
            Storage::disk('public')->delete($row->photo_path);
        }
        $row->delete();
    }
}
