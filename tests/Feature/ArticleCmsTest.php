<?php

namespace Tests\Feature;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Packages\Articles\Http\Livewire\ArticleForm;
use Packages\Articles\Models\Article;
use Packages\Articles\Models\ArticleCategory;
use Packages\Articles\Models\ArticleTag;
use Packages\Articles\Services\ArticleService;
use Packages\Articles\Services\HtmlSanitizer;
use Tests\TestCase;

class ArticleCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_and_future_scheduled_articles_are_hidden_from_public(): void
    {
        $author = User::factory()->create();

        $draft = Article::create([
            'user_id' => $author->id,
            'title' => 'Draft',
            'slug' => 'draft-article',
            'body' => '<p>x</p>',
            'status' => Article::STATUS_DRAFT,
            'show_on_home' => true,
        ]);

        $scheduled = Article::create([
            'user_id' => $author->id,
            'title' => 'Future',
            'slug' => 'future-article',
            'body' => '<p>y</p>',
            'status' => Article::STATUS_SCHEDULED,
            'published_at' => now()->addDay(),
            'show_on_home' => true,
        ]);

        $this->get(route('articles.show', $draft->slug))->assertNotFound();
        $this->get(route('articles.show', $scheduled->slug))->assertNotFound();
        $this->get(route('articles.index'))->assertOk()->assertDontSee('Draft')->assertDontSee('Future');
        $this->get(route('home'))->assertOk()->assertDontSee('Draft')->assertDontSee('Future');
    }

    public function test_published_article_appears_on_archive_detail_and_home_when_flagged(): void
    {
        $author = User::factory()->create(['name' => 'نویسنده', 'last_name' => 'تست']);
        $category = ArticleCategory::create([
            'name' => 'اخبار',
            'slug' => 'news',
        ]);

        $article = Article::create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => 'مقاله منتشرشده تست',
            'slug' => 'published-test-article',
            'excerpt' => 'خلاصه تست مقاله',
            'body' => '<p>محتوای امن مقاله</p>',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
            'show_on_home' => true,
            'is_featured' => true,
        ]);

        $this->get(route('articles.index'))
            ->assertOk()
            ->assertSee('مقاله منتشرشده تست')
            ->assertSee('اخبار');

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('مقاله منتشرشده تست')
            ->assertSee('محتوای امن مقاله')
            ->assertSee('نویسنده تست');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('مقاله منتشرشده تست')
            ->assertSee(route('articles.index'), false);
    }

    public function test_home_hides_articles_section_when_none_eligible(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('آخرین مقالات و اخبار');
    }

    public function test_html_sanitizer_strips_script_and_dangerous_urls(): void
    {
        $sanitizer = new HtmlSanitizer;
        $dirty = '<p>سلام</p><script>alert(1)</script><a href="javascript:alert(1)">x</a><img src="https://example.com/a.jpg" onerror="alert(1)">';
        $clean = $sanitizer->sanitize($dirty);

        $this->assertStringContainsString('<p>سلام</p>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringContainsString('example.com/a.jpg', $clean);
    }

    public function test_article_service_enforces_unique_slug_and_sanitizes_body(): void
    {
        $author = User::factory()->create();
        $service = app(ArticleService::class);

        $first = $service->save(null, [
            'title' => 'عنوان یکسان',
            'slug' => 'same-slug',
            'body' => '<p>ok</p><script>bad()</script>',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now(),
            'show_on_home' => false,
        ], $author);

        $second = $service->save(null, [
            'title' => 'عنوان یکسان',
            'slug' => 'same-slug',
            'body' => '<p>دوم</p>',
            'status' => Article::STATUS_DRAFT,
            'show_on_home' => false,
        ], $author);

        $this->assertSame('same-slug', $first->slug);
        $this->assertSame('same-slug-2', $second->slug);
        $this->assertStringNotContainsString('<script', (string) $first->body);
    }

    public function test_header_contains_articles_menu_link(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('مقالات و اخبار')
            ->assertSee(route('articles.index'), false);
    }

    public function test_past_scheduled_article_is_publicly_visible(): void
    {
        $author = User::factory()->create();
        $article = Article::create([
            'user_id' => $author->id,
            'title' => 'زمان‌بندی گذشته',
            'slug' => 'past-scheduled',
            'body' => '<p>visible</p>',
            'status' => Article::STATUS_SCHEDULED,
            'published_at' => now()->subMinute(),
            'show_on_home' => false,
        ]);

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('زمان‌بندی گذشته');
    }

    public function test_category_and_tag_crud_via_service(): void
    {
        $service = app(ArticleService::class);
        $category = $service->saveCategory(null, [
            'name' => 'آموزش',
            'slug' => 'amoozesh',
            'description' => 'دسته آموزشی',
        ]);
        $tag = $service->saveTag(null, [
            'name' => 'سپیدار',
            'slug' => 'sepidar',
        ]);

        $this->assertDatabaseHas('article_categories', ['slug' => 'amoozesh']);
        $this->assertDatabaseHas('article_tags', ['slug' => 'sepidar']);

        $service->deleteTag($tag);
        $service->deleteCategory($category);

        $this->assertDatabaseMissing('article_tags', ['id' => $tag->id]);
        $this->assertDatabaseMissing('article_categories', ['id' => $category->id]);
    }

    public function test_admin_article_routes_keep_their_access_rules(): void
    {
        $this->get('/admin/articles')->assertRedirect(route('login'));

        $role = Role::create(['role_name' => 'مدیر بدون دسترسی مقاله', 'role_type' => 'admin']);
        $blocked = User::factory()->create(['email_verified_at' => now()]);
        $blocked->roles()->attach($role->id);
        $this->actingAs($blocked)->get('/admin/articles')->assertRedirect('/403');

        $section = AdminSection::create(['name' => 'مقالات تست', 'icon' => 'fas fa-newspaper']);
        $subsection = AdminSubsection::create([
            'name' => 'همه مقالات',
            'link' => '/admin/articles',
            'icon' => 'fas fa-list',
            'section_id' => $section->id,
        ]);
        $subsection->roles()->attach($role->id);
        $editor = User::factory()->create(['email_verified_at' => now()]);
        $editor->roles()->attach($role->id);

        foreach (['/admin/articles', '/admin/articles/create', '/admin/articles/categories', '/admin/articles/tags'] as $path) {
            $this->actingAs($editor)->get($path)->assertOk();
        }

        $this->actingAs($editor)
            ->post('/admin/articles/media', [])
            ->assertSessionHasErrors('file');

        Livewire::test(ArticleForm::class)
            ->set('title', 'مقاله فرم')
            ->set('body', '<p>متن</p><script>x</script>')
            ->set('status', Article::STATUS_DRAFT)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('articles', [
            'title' => 'مقاله فرم',
            'status' => Article::STATUS_DRAFT,
        ]);
    }
}
