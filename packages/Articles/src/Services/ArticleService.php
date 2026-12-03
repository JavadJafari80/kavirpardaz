<?php

namespace Packages\Articles\Services;

use App\Helpers\GeneralHelper;
use Packages\Articles\Models\Article;
use Packages\Articles\Models\ArticleCategory;
use Packages\Articles\Models\ArticleMedia;
use Packages\Articles\Models\ArticleTag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArticleService
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int|string>  $tagIds
     */
    public function save(?Article $article, array $data, User $actor, array $tagIds = [], ?UploadedFile $featuredImage = null, bool $removeFeaturedImage = false): Article
    {
        return DB::transaction(function () use ($article, $data, $actor, $tagIds, $featuredImage, $removeFeaturedImage) {
            $isNew = $article === null;
            $article ??= new Article;
            $oldImage = $article->featured_image;

            $title = trim((string) ($data['title'] ?? ''));
            $slug = trim((string) ($data['slug'] ?? ''));
            if ($slug === '') {
                $slug = GeneralHelper::slugify($title) ?: 'article-'.Str::random(6);
            } else {
                $slug = GeneralHelper::slugify($slug) ?: $slug;
            }
            $slug = $this->uniqueSlug($slug, $article->id);

            $status = (string) ($data['status'] ?? Article::STATUS_DRAFT);
            if (! in_array($status, [Article::STATUS_DRAFT, Article::STATUS_PUBLISHED, Article::STATUS_SCHEDULED], true)) {
                $status = Article::STATUS_DRAFT;
            }

            $publishedAt = $data['published_at'] ?? null;
            if ($status === Article::STATUS_PUBLISHED && empty($publishedAt)) {
                $publishedAt = now();
            }
            if ($status === Article::STATUS_DRAFT) {
                // keep published_at if set historically; optional clear not required
            }

            $article->fill([
                'user_id' => $article->exists ? $article->user_id : $actor->id,
                'category_id' => ! empty($data['category_id']) ? (int) $data['category_id'] : null,
                'title' => $title,
                'slug' => $slug,
                'excerpt' => $data['excerpt'] ?? null,
                'body' => $this->sanitizer->sanitize($data['body'] ?? ''),
                'status' => $status,
                'published_at' => $publishedAt,
                'meta_title' => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
                'canonical_url' => $data['canonical_url'] ?? null,
                'show_on_home' => (bool) ($data['show_on_home'] ?? false),
                'is_featured' => (bool) ($data['is_featured'] ?? false),
            ]);

            if ($featuredImage) {
                $path = $featuredImage->store('articles/featured', 'public');
                $this->registerMedia($actor, $path, $featuredImage);
                $article->featured_image = $path;
                if ($oldImage && $oldImage !== $path) {
                    $this->deleteUnusedFile($oldImage);
                }
            } elseif (! empty($data['featured_image_path']) && is_string($data['featured_image_path'])) {
                $libraryPath = $data['featured_image_path'];
                if (ArticleMedia::where('path', $libraryPath)->exists() || Storage::disk('public')->exists($libraryPath)) {
                    $article->featured_image = $libraryPath;
                    if ($oldImage && $oldImage !== $libraryPath) {
                        $this->deleteUnusedFile($oldImage);
                    }
                }
            } elseif ($removeFeaturedImage && $oldImage) {
                $this->deleteUnusedFile($oldImage);
                $article->featured_image = null;
            }

            $article->save();
            $article->tags()->sync($this->normalizeTagIds($tagIds));

            $this->flushCaches();

            return $article->fresh(['category', 'tags', 'author']);
        });
    }

    public function delete(Article $article): void
    {
        DB::transaction(function () use ($article) {
            $image = $article->featured_image;
            $article->tags()->detach();
            $article->delete();
            if ($image) {
                $this->deleteUnusedFile($image);
            }
            $this->flushCaches();
        });
    }

    /**
     * @param  list<int>  $ids
     */
    public function deleteMany(array $ids): int
    {
        $count = 0;
        Article::query()->whereIn('id', $ids)->get()->each(function (Article $article) use (&$count) {
            $this->delete($article);
            $count++;
        });

        return $count;
    }

    public function incrementViews(Article $article): void
    {
        Article::whereKey($article->id)->increment('views_count');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveCategory(?ArticleCategory $category, array $data, ?UploadedFile $image = null, bool $removeImage = false): ArticleCategory
    {
        $category ??= new ArticleCategory;
        $oldImage = $category->image_path;

        $name = trim((string) ($data['name'] ?? ''));
        $slug = trim((string) ($data['slug'] ?? ''));
        if ($slug === '') {
            $slug = GeneralHelper::slugify($name) ?: 'category-'.Str::random(6);
        } else {
            $slug = GeneralHelper::slugify($slug) ?: $slug;
        }
        $slug = $this->uniqueCategorySlug($slug, $category->id);

        $category->fill([
            'name' => $name,
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        if ($image) {
            $path = $image->store('articles/categories', 'public');
            $category->image_path = $path;
            if ($oldImage && $oldImage !== $path) {
                Storage::disk('public')->delete($oldImage);
            }
        } elseif ($removeImage && $oldImage) {
            Storage::disk('public')->delete($oldImage);
            $category->image_path = null;
        }

        $category->save();
        $this->flushCaches();

        return $category;
    }

    public function deleteCategory(ArticleCategory $category): void
    {
        if ($category->image_path) {
            Storage::disk('public')->delete($category->image_path);
        }
        $category->delete();
        $this->flushCaches();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveTag(?ArticleTag $tag, array $data): ArticleTag
    {
        $tag ??= new ArticleTag;
        $name = trim((string) ($data['name'] ?? ''));
        $slug = trim((string) ($data['slug'] ?? ''));
        if ($slug === '') {
            $slug = GeneralHelper::slugify($name) ?: 'tag-'.Str::random(6);
        } else {
            $slug = GeneralHelper::slugify($slug) ?: $slug;
        }
        $slug = $this->uniqueTagSlug($slug, $tag->id);

        $tag->fill(['name' => $name, 'slug' => $slug]);
        $tag->save();
        $this->flushCaches();

        return $tag;
    }

    public function deleteTag(ArticleTag $tag): void
    {
        $tag->articles()->detach();
        $tag->delete();
        $this->flushCaches();
    }

    public function storeEditorImage(UploadedFile $file, User $actor): ArticleMedia
    {
        $path = $file->store('articles/content', 'public');

        return $this->registerMedia($actor, $path, $file);
    }

    public function flushCaches(): void
    {
        Cache::forget('home.latest_articles');
        Cache::forget('articles.archive.categories');
    }

    private function registerMedia(User $actor, string $path, UploadedFile $file): ArticleMedia
    {
        return ArticleMedia::create([
            'user_id' => $actor->id,
            'path' => $path,
            'disk' => 'public',
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);
    }

    private function deleteUnusedFile(string $path): void
    {
        // Soft-deleted articles may still reference the file for restore — only active refs count as "in use".
        $inUseAsFeatured = Article::query()->where('featured_image', $path)->exists();
        $inUseAsCategory = ArticleCategory::where('image_path', $path)->exists();
        if ($inUseAsFeatured || $inUseAsCategory) {
            return;
        }

        $escaped = str_replace(['%', '_'], ['\\%', '\\_'], $path);
        $inBody = Article::query()->where('body', 'like', '%'.$escaped.'%')->exists();
        if ($inBody) {
            return;
        }

        Storage::disk('public')->delete($path);
        ArticleMedia::where('path', $path)->delete();
    }

    private function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = $slug;
        $i = 2;
        while (
            Article::withTrashed()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function uniqueCategorySlug(string $slug, ?int $ignoreId = null): string
    {
        $base = $slug;
        $i = 2;
        while (
            ArticleCategory::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function uniqueTagSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = $slug;
        $i = 2;
        while (
            ArticleTag::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    /**
     * @param  list<int|string>  $tagIds
     * @return list<int>
     */
    private function normalizeTagIds(array $tagIds): array
    {
        return collect($tagIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }
}
