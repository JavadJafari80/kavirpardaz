<?php

namespace Packages\Articles\Http\Livewire;

use App\Helpers\GeneralHelper;
use Packages\Articles\Models\Article;
use Packages\Articles\Models\ArticleCategory;
use Packages\Articles\Models\ArticleMedia;
use Packages\Articles\Models\ArticleTag;
use Packages\Articles\Services\ArticleService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class ArticleForm extends Component
{
    use WithFileUploads;

    public ?int $articleId = null;

    public string $title = '';

    public string $slug = '';

    public bool $slugManual = false;

    public string $excerpt = '';

    public string $body = '';

    public string $categoryId = '';

    /** @var list<int|string> */
    public array $tagIds = [];

    public string $status = Article::STATUS_DRAFT;

    public string $publishedAt = '';

    public string $metaTitle = '';

    public string $metaDescription = '';

    public string $canonicalUrl = '';

    public bool $showOnHome = false;

    public bool $isFeatured = false;

    public $featuredImage = null;

    public bool $removeFeaturedImage = false;

    public ?string $currentFeaturedImage = null;

    public bool $showMediaLibrary = false;

    public function mount(?Article $article = null): void
    {
        if ($article && $article->exists) {
            $this->articleId = $article->id;
            $this->title = $article->title;
            $this->slug = $article->slug;
            $this->slugManual = true;
            $this->excerpt = (string) $article->excerpt;
            $this->body = (string) $article->body;
            $this->categoryId = $article->category_id ? (string) $article->category_id : '';
            $this->tagIds = $article->tags()->pluck('article_tags.id')->map(fn ($id) => (string) $id)->all();
            $this->status = $article->status;
            $this->publishedAt = $article->published_at?->format('Y-m-d\TH:i') ?? '';
            $this->metaTitle = (string) $article->meta_title;
            $this->metaDescription = (string) $article->meta_description;
            $this->canonicalUrl = (string) $article->canonical_url;
            $this->showOnHome = (bool) $article->show_on_home;
            $this->isFeatured = (bool) $article->is_featured;
            $this->currentFeaturedImage = $article->featured_image;
        }
    }

    public function updatedTitle(string $value): void
    {
        if (! $this->slugManual) {
            $this->slug = GeneralHelper::slugify($value);
        }
    }

    public function updatedSlug(string $value): void
    {
        $this->slugManual = true;
        $this->slug = GeneralHelper::slugify($value) ?: $value;
    }

    public function openMediaLibrary(): void
    {
        $this->showMediaLibrary = true;
    }

    public function closeMediaLibrary(): void
    {
        $this->showMediaLibrary = false;
    }

    public function selectMediaAsFeatured(int $mediaId): void
    {
        $media = ArticleMedia::findOrFail($mediaId);
        $this->currentFeaturedImage = $media->path;
        $this->removeFeaturedImage = false;
        $this->featuredImage = null;
        $this->closeMediaLibrary();
    }

    public function clearFeaturedImage(): void
    {
        $this->featuredImage = null;
        $this->removeFeaturedImage = true;
        $this->currentFeaturedImage = null;
    }

    public function save(ArticleService $service)
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'excerpt' => 'nullable|string|max:2000',
            'body' => 'nullable|string',
            'categoryId' => 'nullable|exists:article_categories,id',
            'tagIds' => 'array',
            'tagIds.*' => 'exists:article_tags,id',
            'status' => 'required|in:draft,published,scheduled',
            'publishedAt' => 'nullable|date',
            'metaTitle' => 'nullable|string|max:255',
            'metaDescription' => 'nullable|string|max:500',
            'canonicalUrl' => 'nullable|url|max:500',
            'featuredImage' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
        ], [
            'title.required' => 'عنوان مقاله الزامی است.',
            'status.in' => 'وضعیت انتشار نامعتبر است.',
            'featuredImage.image' => 'فایل تصویر شاخص نامعتبر است.',
            'featuredImage.max' => 'حجم تصویر شاخص حداکثر ۴ مگابایت است.',
            'canonicalUrl.url' => 'آدرس Canonical معتبر نیست.',
        ]);

        if ($this->status === Article::STATUS_SCHEDULED && $this->publishedAt === '') {
            $this->addError('publishedAt', 'برای انتشار زمان‌بندی‌شده، تاریخ و ساعت الزامی است.');

            return null;
        }

        $article = $this->articleId ? Article::findOrFail($this->articleId) : null;

        $data = [
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'body' => $this->body,
            'category_id' => $this->categoryId !== '' ? (int) $this->categoryId : null,
            'status' => $this->status,
            'published_at' => $this->publishedAt !== '' ? $this->publishedAt : null,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
            'canonical_url' => $this->canonicalUrl !== '' ? $this->canonicalUrl : null,
            'show_on_home' => $this->showOnHome,
            'is_featured' => $this->isFeatured,
        ];

        if (! $this->featuredImage && $this->currentFeaturedImage && ! $this->removeFeaturedImage) {
            $data['featured_image_path'] = $this->currentFeaturedImage;
        }

        $saved = $service->save(
            $article,
            $data,
            Auth::user(),
            $this->tagIds,
            $this->featuredImage ?: null,
            $this->removeFeaturedImage
        );

        session()->flash('success', 'مقاله ذخیره شد.');

        return $this->redirect(route('admin.articles.edit', $saved), navigate: true);
    }

    public function render()
    {
        $categories = ArticleCategory::query()->orderBy('sort_order')->orderBy('name')->get();
        $tags = ArticleTag::query()->orderBy('name')->get();
        $media = $this->showMediaLibrary
            ? ArticleMedia::query()->latest('id')->limit(48)->get()
            : collect();

        return view('livewire.admin.articles.article-form', [
            'categories' => $categories,
            'tags' => $tags,
            'mediaItems' => $media,
        ])->layout('admin.layouts.master');
    }
}
