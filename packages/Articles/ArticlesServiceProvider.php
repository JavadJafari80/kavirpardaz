<?php

namespace Packages\Articles;

use App\Modules\ModuleServiceProvider;
use Livewire\Livewire;
use Packages\Articles\Http\Controllers\ArticleController;
use Packages\Articles\Http\Controllers\ArticleMediaUploadController;
use Packages\Articles\Http\Livewire\ArticleForm;
use Packages\Articles\Http\Livewire\ArticleList;
use Packages\Articles\Http\Livewire\CategoryList;
use Packages\Articles\Http\Livewire\TagList;
use Packages\Articles\Models\Article;
use Packages\Articles\Models\ArticleCategory;
use Packages\Articles\Models\ArticleMedia;
use Packages\Articles\Models\ArticleTag;
use Packages\Articles\Services\ArticleService;
use Packages\Articles\Services\HtmlSanitizer;

class ArticlesServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Articles';
    }

    public function register(): void
    {
        parent::register();

        foreach ($this->legacyAliases() as $class => $alias) {
            if (! class_exists($alias, false)) {
                class_alias($class, $alias);
            }
        }
    }

    protected function bootModule(): void
    {
        if ($this->resourceEnabled('views')) {
            $views = $this->packagePath().DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
            if (is_dir($views)) {
                $this->app['view']->addLocation($views);
            }
        }

        if (! $this->resourceEnabled('livewire')) {
            return;
        }

        Livewire::component('admin.articles.article-list', ArticleList::class);
        Livewire::component('admin.articles.article-form', ArticleForm::class);
        Livewire::component('admin.articles.category-list', CategoryList::class);
        Livewire::component('admin.articles.tag-list', TagList::class);
    }

    /**
     * @return array<class-string, string>
     */
    private function legacyAliases(): array
    {
        return [
            Article::class => 'App\Models\Content\Article',
            ArticleCategory::class => 'App\Models\Content\ArticleCategory',
            ArticleTag::class => 'App\Models\Content\ArticleTag',
            ArticleMedia::class => 'App\Models\Content\ArticleMedia',
            ArticleService::class => 'App\Services\Content\ArticleService',
            HtmlSanitizer::class => 'App\Services\Content\HtmlSanitizer',
            ArticleController::class => 'App\Http\Controllers\Public\ArticleController',
            ArticleMediaUploadController::class => 'App\Http\Controllers\Admin\ArticleMediaUploadController',
            ArticleForm::class => 'App\Livewire\Admin\Articles\ArticleForm',
            ArticleList::class => 'App\Livewire\Admin\Articles\ArticleList',
            CategoryList::class => 'App\Livewire\Admin\Articles\CategoryList',
            TagList::class => 'App\Livewire\Admin\Articles\TagList',
        ];
    }
}
