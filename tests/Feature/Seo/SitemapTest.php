<?php

namespace Tests\Feature\Seo;

use App\Livewire\Admin\Seo\SitemapManager;
use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\User;
use App\Services\Seo\SitemapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Packages\Articles\Models\Article;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearSitemapStorage();
    }

    protected function tearDown(): void
    {
        $this->clearSitemapStorage();
        parent::tearDown();
    }

    public function test_public_sitemap_returns_valid_xml_with_status_200(): void
    {
        Article::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'مقاله عمومی تست',
            'slug' => 'public-article-sitemap',
            'excerpt' => 'خلاصه',
            'body' => 'متن',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = $response->getContent();
        $this->assertTrue(str_starts_with($xml, '<?xml version="1.0" encoding="UTF-8"?>'));
        $this->assertStringContainsString('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $xml);
        $this->assertTrue(
            str_contains($xml, '<loc>'.rtrim(url('/'), '/').'</loc>')
            || str_contains($xml, '<loc>'.rtrim(url('/'), '/').'/</loc>')
        );
        $this->assertStringContainsString('/articles/public-article-sitemap', $xml);
        $this->assertStringNotContainsString('/admin', $xml);
        $this->assertStringNotContainsString('/login', $xml);
        $this->assertStringNotContainsString('/account', $xml);
        $this->assertStringNotContainsString('/shop/cart', $xml);

        $doc = new \DOMDocument;
        $this->assertTrue($doc->loadXML($xml));
    }

    public function test_sitemap_has_no_duplicate_locs(): void
    {
        app(SitemapService::class)->regenerate();
        $xml = app(SitemapService::class)->xmlContents();
        preg_match_all('#<loc>(.*?)</loc>#', (string) $xml, $matches);
        $locs = $matches[1] ?? [];

        $this->assertNotEmpty($locs);
        $this->assertSame(count($locs), count(array_unique($locs)));
    }

    public function test_disabled_sitemap_returns_404(): void
    {
        $service = app(SitemapService::class);
        $service->regenerate();
        $service->setEnabled(false);

        $this->get('/sitemap.xml')->assertNotFound();
    }

    public function test_robots_txt_includes_absolute_sitemap_url(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $response->assertSee('Sitemap: '.url('/sitemap.xml'), false);
        $response->assertSee('Disallow: /admin', false);
        $response->assertSee('Disallow: /account', false);
    }

    public function test_admin_can_regenerate_and_download_sitemap(): void
    {
        $admin = $this->makeAdminWithSitemapAccess();

        Livewire::actingAs($admin)
            ->test(SitemapManager::class)
            ->call('regenerate')
            ->assertSet('statusType', 'success');

        $this->actingAs($admin)
            ->get(route('admin.sitemap.download'))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="sitemap.xml"')
            ->assertSee('<urlset', false);
    }

    public function test_draft_articles_are_excluded(): void
    {
        $author = User::factory()->create();

        Article::query()->create([
            'user_id' => $author->id,
            'title' => 'پیش‌نویس',
            'slug' => 'draft-article-hidden',
            'excerpt' => 'x',
            'body' => 'y',
            'status' => Article::STATUS_DRAFT,
            'published_at' => null,
        ]);

        Article::query()->create([
            'user_id' => $author->id,
            'title' => 'منتشرشده',
            'slug' => 'published-article-visible',
            'excerpt' => 'x',
            'body' => 'y',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
        ]);

        $xml = app(SitemapService::class)->regenerate()
            ? (string) app(SitemapService::class)->xmlContents()
            : '';

        // regenerate returns meta array; fetch xml again
        $xml = (string) app(SitemapService::class)->xmlContents();

        $this->assertStringContainsString('/articles/published-article-visible', $xml);
        $this->assertStringNotContainsString('/articles/draft-article-hidden', $xml);
    }

    public function test_public_education_pages_are_included_and_watch_pages_are_excluded(): void
    {
        $published = Course::query()->create([
            'title' => 'دوره منتشرشده',
            'slug' => 'published-course-sitemap',
            'level' => 'all',
            'is_published' => true,
        ]);
        $hidden = Course::query()->create([
            'title' => 'دوره پیش‌نویس',
            'slug' => 'draft-course-sitemap',
            'level' => 'all',
            'is_published' => false,
        ]);
        $module = Module::query()->create([
            'course_id' => $published->id,
            'title' => 'ماژول عمومی',
            'slug' => 'public-module-sitemap',
            'is_published' => true,
        ]);
        Module::query()->create([
            'course_id' => $hidden->id,
            'title' => 'ماژول دوره مخفی',
            'slug' => 'hidden-module-sitemap',
            'is_published' => true,
        ]);
        $chapter = Chapter::query()->create([
            'module_id' => $module->id,
            'title' => 'فصل عمومی',
            'is_published' => true,
        ]);
        Video::query()->create([
            'chapter_id' => $chapter->id,
            'title' => 'ویدیوی عمومی',
            'slug' => 'public-video-sitemap',
            'provider' => 'local',
            'playback_type' => 'file',
            'is_published' => true,
        ]);
        Video::query()->create([
            'chapter_id' => $chapter->id,
            'title' => 'ویدیوی پیش‌نویس',
            'slug' => 'draft-video-sitemap',
            'provider' => 'local',
            'playback_type' => 'file',
            'is_published' => false,
        ]);

        $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('/education</loc>', $xml);
        $this->assertStringContainsString('/education/courses/published-course-sitemap', $xml);
        $this->assertStringContainsString('/education/courses/published-course-sitemap/modules/public-module-sitemap', $xml);
        $this->assertStringContainsString('/education/videos/public-video-sitemap', $xml);
        $this->assertStringNotContainsString('/education/courses/draft-course-sitemap', $xml);
        $this->assertStringNotContainsString('/education/courses/draft-course-sitemap/modules/hidden-module-sitemap', $xml);
        $this->assertStringNotContainsString('/education/videos/draft-video-sitemap', $xml);
        $this->assertStringNotContainsString('/education/videos/public-video-sitemap/watch', $xml);
        $this->assertStringNotContainsString('/nfc/', $xml);
    }

    public function test_stale_cached_sitemap_is_rebuilt_from_live_pages(): void
    {
        $dir = storage_path('app/sitemap');
        File::ensureDirectoryExists($dir);
        File::put($dir.'/sitemap.xml', implode("\n", [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            '  <url><loc>https://example.test/stale-only</loc></url>',
            '</urlset>',
            '',
        ]));

        Course::query()->create([
            'title' => 'دوره تازه',
            'slug' => 'fresh-course-sitemap',
            'level' => 'all',
            'is_published' => true,
        ]);

        $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringNotContainsString('stale-only', $xml);
        $this->assertStringContainsString('/education/courses/fresh-course-sitemap', $xml);
        $this->assertTrue(
            str_contains($xml, '<loc>'.rtrim(url('/'), '/').'</loc>')
            || str_contains($xml, '<loc>'.rtrim(url('/'), '/').'/</loc>')
        );
    }

    private function makeAdminWithSitemapAccess(): User
    {
        $role = Role::create([
            'role_name' => 'مدیر سایت‌مپ',
            'role_type' => 'admin',
        ]);

        $section = AdminSection::create([
            'name' => 'سایت',
            'icon' => 'fas fa-globe',
        ]);

        $subsection = AdminSubsection::create([
            'name' => 'نقشه سایت',
            'link' => '/admin/sitemap',
            'icon' => 'fas fa-sitemap',
            'section_id' => $section->id,
        ]);

        $subsection->roles()->attach($role->id);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }

    private function clearSitemapStorage(): void
    {
        $dir = storage_path('app/sitemap');
        if (is_dir($dir)) {
            File::deleteDirectory($dir);
        }
    }
}
