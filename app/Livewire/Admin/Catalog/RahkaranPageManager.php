<?php

namespace App\Livewire\Admin\Catalog;

use App\Models\Content\RahkaranLanding;
use Packages\Catalog\Models\Product;
use App\Services\ActivityLogger;
use App\Services\Content\RahkaranPageContent;
use Livewire\Component;
use Livewire\WithFileUploads;

class RahkaranPageManager extends Component
{
    use WithFileUploads;

    public string $variant = 'cloud';

    public string $meta_title = '';

    public string $meta_description = '';

    public string $eyebrow = '';

    public string $title = '';

    public string $lead = '';

    public string $hero_alt = '';

    public string $intro_title = '';

    public string $intro_body_text = '';

    public string $problems_title = '';

    public string $problems_json = '';

    public string $benefits_title = '';

    public string $benefits_text = '';

    public string $modules_title = '';

    public string $modules_lead = '';

    public string $modules_json = '';

    public string $audience_title = '';

    public string $audience_text = '';

    public string $model_title = '';

    public string $model_points_json = '';

    public string $faqs_json = '';

    public string $cta_title = '';

    public string $cta_body = '';

    public $heroUpload = null;

    public bool $removeHero = false;

    public ?string $existingHeroUrl = null;

    public ?int $productId = null;

    public string $productName = '';

    public function mount(RahkaranPageContent $content, ?string $variant = null): void
    {
        $this->variant = in_array($variant, ['cloud', 'on-premise'], true)
            ? $variant
            : 'cloud';

        $this->loadVariant($content);
    }

    public function updatedVariant(string $value): void
    {
        $this->variant = in_array($value, ['cloud', 'on-premise'], true) ? $value : 'cloud';
        $this->loadVariant(app(RahkaranPageContent::class));
    }

    public function resetToDefaults(RahkaranPageContent $content): void
    {
        $defaults = $content->defaults($this->variant);
        $this->fillFromContent($defaults);
        session()->flash('success', 'مقادیر پیش‌فرض بارگذاری شد. برای اعمال، ذخیره کنید.');
    }

    public function save(RahkaranPageContent $content): void
    {
        $this->validate([
            'meta_title' => 'nullable|string|max:200',
            'meta_description' => 'nullable|string|max:500',
            'eyebrow' => 'nullable|string|max:120',
            'title' => 'required|string|max:200',
            'lead' => 'required|string|max:1000',
            'hero_alt' => 'nullable|string|max:200',
            'intro_title' => 'required|string|max:200',
            'intro_body_text' => 'required|string',
            'problems_title' => 'required|string|max:200',
            'problems_json' => 'required|json',
            'benefits_title' => 'required|string|max:200',
            'benefits_text' => 'required|string',
            'modules_title' => 'required|string|max:200',
            'modules_lead' => 'nullable|string|max:500',
            'modules_json' => 'required|json',
            'audience_title' => 'required|string|max:200',
            'audience_text' => 'required|string',
            'model_title' => 'required|string|max:200',
            'model_points_json' => 'required|json',
            'faqs_json' => 'required|json',
            'cta_title' => 'required|string|max:250',
            'cta_body' => 'required|string|max:1000',
            'heroUpload' => 'nullable|image|max:5120',
        ], [
            'problems_json.json' => 'ساختار JSON چالش‌ها نامعتبر است.',
            'modules_json.json' => 'ساختار JSON ماژول‌ها نامعتبر است.',
            'model_points_json.json' => 'ساختار JSON مدل استقرار نامعتبر است.',
            'faqs_json.json' => 'ساختار JSON سؤالات متداول نامعتبر است.',
        ]);

        $product = Product::query()
            ->where('slug', $this->variant === 'cloud' ? 'rahkaran-cloud' : 'rahkaran-on-premise')
            ->firstOrFail();

        $payload = [
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'eyebrow' => $this->eyebrow,
            'title' => $this->title,
            'lead' => $this->lead,
            'hero_alt' => $this->hero_alt,
            'intro_title' => $this->intro_title,
            'intro_body' => $this->paragraphsToArray($this->intro_body_text),
            'problems_title' => $this->problems_title,
            'problems' => json_decode($this->problems_json, true) ?: [],
            'benefits_title' => $this->benefits_title,
            'benefits' => $this->linesToArray($this->benefits_text),
            'modules_title' => $this->modules_title,
            'modules_lead' => $this->modules_lead,
            'modules' => json_decode($this->modules_json, true) ?: [],
            'audience_title' => $this->audience_title,
            'audience' => $this->linesToArray($this->audience_text),
            'model_title' => $this->model_title,
            'model_points' => json_decode($this->model_points_json, true) ?: [],
            'faqs' => json_decode($this->faqs_json, true) ?: [],
            'cta_title' => $this->cta_title,
            'cta_body' => $this->cta_body,
        ];

        $product->name = $this->title;
        $product->short_description = $this->lead;
        $product->meta_title = $this->meta_title ?: null;
        $product->meta_description = $this->meta_description ?: null;
        $product->save();

        $content->saveLanding($product, $this->variant, $payload, $this->heroUpload, $this->removeHero);

        ActivityLogger::log('update', 'ویرایش محتوای صفحه راهکاران ('.$this->variant.')', 'catalog', $product);
        session()->flash('success', 'محتوای صفحه ذخیره شد.');

        $this->heroUpload = null;
        $this->removeHero = false;
        $this->loadVariant($content);
    }

    private function loadVariant(RahkaranPageContent $content): void
    {
        $product = $content->productFor($this->variant);
        $this->productId = $product?->id;
        $this->productName = $product?->name ?? '';
        $this->existingHeroUrl = $product?->heroImageUrl();

        $landing = RahkaranLanding::query()->where('variant', $this->variant)->first();
        $merged = array_replace_recursive(
            $content->defaults($this->variant),
            is_array($landing?->content) ? $landing->content : []
        );

        if ($product) {
            $merged['title'] = $landing?->content['title'] ?? $product->name;
            $merged['lead'] = $landing?->content['lead'] ?? ($product->short_description ?: $merged['lead']);
            $merged['meta_title'] = $landing?->content['meta_title'] ?? ($product->meta_title ?: $merged['meta_title']);
            $merged['meta_description'] = $landing?->content['meta_description'] ?? ($product->meta_description ?: $merged['meta_description']);
        }

        $this->fillFromContent($merged);
    }

    /**
     * @param  array<string, mixed>  $page
     */
    private function fillFromContent(array $page): void
    {
        $this->meta_title = (string) ($page['meta_title'] ?? '');
        $this->meta_description = (string) ($page['meta_description'] ?? '');
        $this->eyebrow = (string) ($page['eyebrow'] ?? '');
        $this->title = (string) ($page['title'] ?? '');
        $this->lead = (string) ($page['lead'] ?? '');
        $this->hero_alt = (string) ($page['hero_alt'] ?? '');
        $this->intro_title = (string) ($page['intro_title'] ?? '');
        $this->intro_body_text = implode("\n\n", $page['intro_body'] ?? []);
        $this->problems_title = (string) ($page['problems_title'] ?? '');
        $this->problems_json = json_encode($page['problems'] ?? [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $this->benefits_title = (string) ($page['benefits_title'] ?? '');
        $this->benefits_text = implode("\n", $page['benefits'] ?? []);
        $this->modules_title = (string) ($page['modules_title'] ?? '');
        $this->modules_lead = (string) ($page['modules_lead'] ?? '');
        $this->modules_json = json_encode($page['modules'] ?? [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $this->audience_title = (string) ($page['audience_title'] ?? '');
        $this->audience_text = implode("\n", $page['audience'] ?? []);
        $this->model_title = (string) ($page['model_title'] ?? '');
        $this->model_points_json = json_encode($page['model_points'] ?? [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $this->faqs_json = json_encode($page['faqs'] ?? [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $this->cta_title = (string) ($page['cta_title'] ?? '');
        $this->cta_body = (string) ($page['cta_body'] ?? '');
    }

    /**
     * @return list<string>
     */
    private function linesToArray(string $text): array
    {
        return collect(preg_split("/\r\n|\n|\r/", $text) ?: [])
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private function paragraphsToArray(string $text): array
    {
        return collect(preg_split("/\n\s*\n/u", str_replace("\r\n", "\n", $text)) ?: [])
            ->map(fn ($paragraph) => trim($paragraph))
            ->filter()
            ->values()
            ->all();
    }

    public function render()
    {
        return view('livewire.admin.catalog.rahkaran-page-manager')
            ->layout('admin.layouts.master');
    }
}
