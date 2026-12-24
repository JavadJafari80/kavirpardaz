<?php

namespace App\Services\Admin;

use FilesystemIterator;
use Illuminate\Support\Facades\Artisan;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Process\Process;
use Throwable;

class CoreMaintenanceService
{
    public const DIRECT_PUBLIC_FLAG = 'framework/storage-public-direct';

    /**
     * @return array{ok: bool, status: string, label: string, detail: string, link: string, target: string, mode: string}
     */
    public function storageLinkStatus(): array
    {
        $link = public_path('storage');
        $target = storage_path('app/public');
        $directMode = $this->isDirectPublicMode();

        if (! is_dir($target) && ! $directMode) {
            return $this->statusPayload(false, 'missing_target', 'پوشه مقصد وجود ندارد', 'پوشه storage/app/public ساخته نشده است.', $link, $target, 'none');
        }

        if (is_link($link) || $this->isWindowsJunction($link)) {
            $current = $this->readLinkTarget($link);
            if ($this->pathsMatch($this->resolveFrom($link, $current), $target) || $this->pathsMatch($current, $target) || $this->pathsMatch($current, '../storage/app/public')) {
                return $this->statusPayload(true, 'healthy', 'لینک سالم است', 'public/storage به storage/app/public وصل است.', $link, $target, 'symlink');
            }

            return $this->statusPayload(false, 'wrong_target', 'لینک مقصد اشتباه دارد', 'مقصد فعلی: '.($current ?: 'نامشخص'), $link, $target, 'symlink');
        }

        if (is_dir($link)) {
            if ($directMode) {
                return $this->statusPayload(
                    true,
                    'direct_public',
                    'حالت مستقیم فعال است',
                    'به‌خاطر محدودیت symlink، فایل‌ها مستقیم در public/storage ذخیره می‌شوند.',
                    $link,
                    $target,
                    'direct'
                );
            }

            // اگر محتویات همان storage/app/public را سرو می‌کند، فعلاً قابل استفاده است ولی ایده‌آل نیست
            return $this->statusPayload(
                false,
                'not_symlink',
                'پوشه واقعی به‌جای لینک',
                'public/storage پوشه واقعی است. دکمه بررسی تلاش می‌کند آن را به لینک یا حالت مستقیم تبدیل کند.',
                $link,
                $target,
                'directory'
            );
        }

        if (file_exists($link)) {
            return $this->statusPayload(false, 'blocked_file', 'فایل مزاحم وجود دارد', 'یک فایل به‌نام public/storage مانع ساخت لینک است.', $link, $target, 'file');
        }

        if ($directMode) {
            return $this->statusPayload(false, 'direct_missing', 'حالت مستقیم بدون پوشه', 'فلگ حالت مستقیم هست ولی public/storage وجود ندارد.', $link, $target, 'direct');
        }

        return $this->statusPayload(false, 'missing', 'لینک وجود ندارد', 'public/storage ساخته نشده؛ آپلودها از مرورگر در دسترس نیستند.', $link, $target, 'none');
    }

    /**
     * @return array{ok: bool, message: string, output: string, status: array{ok: bool, status: string, label: string, detail: string, link: string, target: string, mode: string}}
     */
    public function ensureStorageLink(): array
    {
        $target = storage_path('app/public');
        $link = public_path('storage');
        $notes = [];

        $this->ensureDirectory($target, $notes);
        $this->ensureDirectory(storage_path('framework/cache'), $notes);
        $this->ensureDirectory(storage_path('framework/sessions'), $notes);
        $this->ensureDirectory(storage_path('framework/views'), $notes);
        $this->ensureDirectory(storage_path('logs'), $notes);
        $this->ensureDirectory(storage_path('app/livewire-tmp'), $notes);
        $this->ensureDirectory(base_path('bootstrap/cache'), $notes);
        $this->ensureDirectory($target.DIRECTORY_SEPARATOR.'settings'.DIRECTORY_SEPARATOR.'logos', $notes);
        $this->ensureDirectory($target.DIRECTORY_SEPARATOR.'settings'.DIRECTORY_SEPARATOR.'favicon', $notes);

        $status = $this->storageLinkStatus();
        if ($status['ok'] && in_array($status['status'], ['healthy', 'direct_public'], true)) {
            return [
                'ok' => true,
                'message' => $status['label'].' — '.$status['detail'],
                'output' => $this->statusDump($status, $notes),
                'status' => $status,
            ];
        }

        // مسیر فعلی را کنار بگذار تا جا برای لینک باز شود
        if (file_exists($link) || is_link($link)) {
            $cleared = $this->clearPublicStoragePath($link, $notes);
            if (! $cleared) {
                return [
                    'ok' => false,
                    'message' => 'نتوانستیم public/storage فعلی را جابه‌جا/حذف کنیم. دسترسی نوشتن پوشه public را بررسی کنید.',
                    'output' => $this->statusDump($this->storageLinkStatus(), $notes),
                    'status' => $this->storageLinkStatus(),
                ];
            }
        }

        $symlinkOk = $this->createSymlink($target, $link, $notes);
        if ($symlinkOk) {
            $this->disableDirectPublicMode($notes);
            $status = $this->storageLinkStatus();

            return [
                'ok' => $status['ok'],
                'message' => $status['ok']
                    ? 'سیم‌لینک storage با موفقیت ساخته/اصلاح شد.'
                    : 'لینک ساخته شد ولی وضعیت نهایی سالم تشخیص داده نشد. خروجی را بررسی کنید.',
                'output' => $this->statusDump($status, $notes),
                'status' => $status,
            ];
        }

        // Fallback برای هاست‌هایی که symlink را بسته‌اند
        $fallback = $this->enableDirectPublicStorage($notes);
        $status = $this->storageLinkStatus();

        return [
            'ok' => $fallback && $status['ok'],
            'message' => $fallback
                ? 'symlink روی هاست کار نکرد؛ حالت مستقیم public/storage فعال شد. آپلودهای جدید از همین مسیر سرو می‌شوند.'
                : 'ساخت لینک و حالت جایگزین هر دو ناموفق بود. دسترسی پوشه public و تابع symlink را بررسی کنید.',
            'output' => $this->statusDump($status, $notes),
            'status' => $status,
        ];
    }

    /**
     * @return array{ok: bool, message: string, output: string}
     */
    public function clearCaches(): array
    {
        return $this->runCommands([
            'optimize:clear',
            'cache:clear',
            'config:clear',
            'route:clear',
            'view:clear',
            'event:clear',
        ], 'حافظه پنهان سیستم تخلیه شد.');
    }

    /**
     * @return array{ok: bool, message: string, output: string}
     */
    public function optimize(): array
    {
        return $this->runCommands([
            'config:cache',
            'route:cache',
            'view:cache',
            'event:cache',
        ], 'بهینه‌سازی کش‌های تولید اجرا شد.');
    }

    /**
     * @return array{ok: bool, message: string, output: string}
     */
    public function runMigrations(): array
    {
        @set_time_limit(0);

        return $this->runArtisan('migrate', ['--force' => true], 'مایگریشن‌ها با موفقیت اجرا شدند.');
    }

    /**
     * @return array{ok: bool, message: string, output: string}
     */
    public function runMigrateFresh(bool $withSeed = false): array
    {
        $params = ['--force' => true];
        if ($withSeed) {
            $params['--seed'] = true;
        }

        @set_time_limit(0);

        $result = $this->runArtisan(
            'migrate:fresh',
            $params,
            $withSeed
                ? 'دیتابیس از نو ساخته شد و سیدر تحویل اجرا شد. سفارش و فروش نمونه‌ای ساخته نشده است. دوباره با کاربر ادمین وارد شوید.'
                : 'دیتابیس از نو ساخته شد (migrate:fresh). تمام جداول حذف و دوباره ساخته شدند.'
        );

        if ($result['ok'] && $withSeed) {
            $link = $this->ensureStorageLink();
            $result['output'] = trim($result['output']."\n\n".$link['output']);
            if (! $link['ok']) {
                $result['ok'] = false;
                $result['message'] .= ' سیدر انجام شد، ولی لینک تصاویر ساخته نشد: '.$link['message'];
            } else {
                $result['message'] .= ' لینک تصاویر عمومی هم بررسی شد.';
            }
        }

        return $result;
    }

    /**
     * سیدرهای قابل اجرا از تنظیمات. سیدرهای فروش و کاتالوگ ساختگی در این فهرست نیستند.
     *
     * @return array<class-string, string>
     */
    public function availableSeeders(): array
    {
        return [
            \Database\Seeders\DatabaseSeeder::class => 'سیدر تحویل (همه داده‌های واقعی، بدون سفارش)',
            \Database\Seeders\RolesSeeder::class => 'نقش‌ها',
            \Database\Seeders\AdminUsersSeeder::class => 'کاربران اولیه ادمین',
            \Database\Seeders\AdminSectionsSeeder::class => 'منوهای ادمین',
            \Database\Seeders\RoleAccessSeeder::class => 'دسترسی نقش‌ها',
            \Database\Seeders\DefaultUserRolesSeeder::class => 'نقش پیش‌فرض کاربران',
            \Database\Seeders\ProvincesSeeder::class => 'استان‌ها',
            \Database\Seeders\CitiesSeeder::class => 'شهرها',
            \Database\Seeders\SiteSettingsSeeder::class => 'تنظیمات سایت',
            \Database\Seeders\PaymentSettingsSeeder::class => 'تنظیمات پرداخت',
            \Database\Seeders\SoftwareDocumentTemplateSeeder::class => 'قالب اسناد نرم‌افزار',
            \Database\Seeders\SmsSystemSeeder::class => 'سامانه پیامک و الگوها',
            \Database\Seeders\SmsPatternSeeder::class => 'الگوهای پیامک (نام قدیمی سامانه پیامک)',
            \Database\Seeders\AboutPageSeeder::class => 'صفحه درباره ما',
            \Database\Seeders\RahkaranProductsSeeder::class => 'محصولات راهکاران',
            \Packages\Store\Database\Seeders\StoreSettingsSeeder::class => 'تنظیمات فروشگاه',
            \Packages\Store\Database\Seeders\HardwareCategorySeeder::class => 'دسته‌بندی فروشگاه',
            \Packages\Store\Database\Seeders\HardwareProductSeeder::class => 'محصولات و تصاویر',
            \Packages\Store\Database\Seeders\HardwareProductSpecificationSeeder::class => 'مشخصات فنی سخت‌افزار',
            \Packages\Store\Database\Seeders\HardwareCatalogSeeder::class => 'کاتالوگ فروشگاه',
            \Packages\Consultation\Database\Seeders\ConsultationSettingsSeeder::class => 'تنظیمات مشاوره',
            \Packages\Consultation\Database\Seeders\ConsultationSeeder::class => 'خدمات مشاوره',
            \Packages\Pricing\Database\Seeders\PricingPlanDemoSeeder::class => 'ماشین‌حساب و قیمت ماژول‌های سپیدار',
            \Packages\Pricing\Database\Seeders\PricingSystemSeeder::class => 'دشت و سپیدار ابری',
            \Packages\Pricing\Database\Seeders\SoftwareProductImagesSeeder::class => 'تصاویر نرم‌افزارها',
            \Packages\Pricing\Database\Seeders\DashtProductImagesSeeder::class => 'فقط تصاویر نسخه‌های دشت',
            \Packages\Pricing\Database\Seeders\SoftwareBrandImagesSeeder::class => 'فقط تصاویر سپیدار و راهکاران',
            \Packages\Catalog\Database\Seeders\SepidarEducationalProductSeeder::class => 'نسخه آموزشی سپیدار',
            \Packages\Catalog\Database\Seeders\SepidarBookProductSeeder::class => 'کتاب سپیدار',
            \Packages\Education\Database\Seeders\EducationSeeder::class => 'دسته‌بندی‌های آموزش',
            \Packages\Education\Database\Seeders\EducationVideoCatalogSeeder::class => 'دوره‌های ویدیویی (بدون فایل ویدیو و بدون خرید)',
            \Packages\Nfc\Database\Seeders\NfcModuleSeeder::class => 'اطلاعات پیش‌فرض کارت هوشمند NFC',
            \Packages\Articles\Database\Seeders\ArticlesDemoSeeder::class => 'مقالات نمونه (سفارش نمی‌سازد؛ جزو سیدر تحویل نیست)',
        ];
    }

    /**
     * @return array{ok: bool, message: string, output: string}
     */
    public function migrationStatus(): array
    {
        return $this->runArtisan('migrate:status', [], 'وضعیت مایگریشن‌ها خوانده شد.');
    }

    /**
     * @param  class-string  $seederClass
     * @return array{ok: bool, message: string, output: string}
     */
    public function runSeeder(string $seederClass): array
    {
        $blocked = [
            \Database\Seeders\DemoDataSeeder::class,
            \Packages\Catalog\Database\Seeders\CatalogDemoSeeder::class,
            \Packages\Store\Database\Seeders\StoreShopDemoSeeder::class,
        ];

        if (in_array($seederClass, $blocked, true)) {
            return [
                'ok' => false,
                'message' => 'این سیدر محصول یا فروش نمایشی می‌سازد و برای تحویل سایت اجرا نمی‌شود.',
                'output' => $seederClass,
            ];
        }

        $allowed = array_keys($this->availableSeeders());

        if (! in_array($seederClass, $allowed, true)) {
            return [
                'ok' => false,
                'message' => 'کلاس سیدر مجاز نیست.',
                'output' => '',
            ];
        }

        if (! class_exists($seederClass)) {
            return [
                'ok' => false,
                'message' => 'کلاس سیدر پیدا نشد.',
                'output' => $seederClass,
            ];
        }

        @set_time_limit(0);

        $result = $this->runArtisan(
            'db:seed',
            ['--class' => $seederClass, '--force' => true],
            'سیدر با موفقیت اجرا شد: '.$seederClass
        );

        if ($result['ok']) {
            $link = $this->ensureStorageLink();
            $result['output'] = trim($result['output']."\n\n".$link['output']);
            if (! $link['ok']) {
                $result['message'] .= ' سیدر انجام شد، ولی لینک تصاویر ساخته نشد.';
            }
        }

        return $result;
    }

    /**
     * @return array{ok: bool, message: string, output: string}
     */
    public function pruneExpired(): array
    {
        return $this->runArtisan('model:prune', [], 'رکوردهای منقضی پاک‌سازی شدند.');
    }

    /**
     * @return array{ok: bool, message: string, output: string}
     */
    public function discoverPackages(): array
    {
        return $this->runArtisan('package:discover', [], 'کشف پکیج‌ها انجام شد.');
    }

    /**
     * @return array{
     *   npm: ?string,
     *   package_json: bool,
     *   node_modules: bool,
     *   label: string,
     *   detail: string
     * }
     */
    public function npmBuildStatus(): array
    {
        $npm = $this->resolveNpmBinary();
        $packageJson = is_file(base_path('package.json'));
        $nodeModules = is_dir(base_path('node_modules'));

        if (! $packageJson) {
            return [
                'npm' => $npm,
                'package_json' => false,
                'node_modules' => $nodeModules,
                'label' => 'package.json نیست',
                'detail' => 'فایل package.json در ریشه پروژه پیدا نشد.',
            ];
        }

        if ($npm === null) {
            return [
                'npm' => null,
                'package_json' => true,
                'node_modules' => $nodeModules,
                'label' => 'npm پیدا نشد',
                'detail' => 'روی این سرور دستور npm در PATH نیست. Node.js را نصب کنید یا از بیلد لوکال استفاده کنید.',
            ];
        }

        if (! $nodeModules) {
            return [
                'npm' => $npm,
                'package_json' => true,
                'node_modules' => false,
                'label' => 'node_modules نیست',
                'detail' => 'ابتدا npm install را روی سرور اجرا کنید، بعد بیلد بزنید.',
            ];
        }

        return [
            'npm' => $npm,
            'package_json' => true,
            'node_modules' => true,
            'label' => 'آماده بیلد',
            'detail' => 'npm در مسیر «'.$npm.'» در دسترس است.',
        ];
    }

    /**
     * Runs `npm run build` in the project root (Vite production assets).
     *
     * @return array{ok: bool, message: string, output: string}
     */
    public function runNpmBuild(): array
    {
        $status = $this->npmBuildStatus();
        if ($status['npm'] === null || ! $status['package_json']) {
            return [
                'ok' => false,
                'message' => $status['label'].' — '.$status['detail'],
                'output' => $status['detail'],
            ];
        }

        if (! $status['node_modules']) {
            return [
                'ok' => false,
                'message' => $status['label'].' — '.$status['detail'],
                'output' => $status['detail']."\nپیشنهاد: npm install && npm run build",
            ];
        }

        @set_time_limit(600);

        $process = new Process(
            [$status['npm'], 'run', 'build'],
            base_path(),
            null,
            null,
            540
        );

        try {
            $process->run();
        } catch (Throwable $e) {
            report($e);

            return [
                'ok' => false,
                'message' => 'اجرای npm run build ناموفق بود: '.$e->getMessage(),
                'output' => $e->getMessage(),
            ];
        }

        $output = trim($process->getOutput()."\n".$process->getErrorOutput());
        if ($output === '') {
            $output = $process->isSuccessful()
                ? 'npm run build با موفقیت تمام شد.'
                : 'خروجی خالی بود؛ کد خروج: '.$process->getExitCode();
        }

        if (! $process->isSuccessful()) {
            return [
                'ok' => false,
                'message' => 'npm run build با خطا متوقف شد (کد '.$process->getExitCode().').',
                'output' => $output,
            ];
        }

        return [
            'ok' => true,
            'message' => 'بیلد فرانت‌اند (npm run build) با موفقیت انجام شد.',
            'output' => $output,
        ];
    }

    private function resolveNpmBinary(): ?string
    {
        $candidates = PHP_OS_FAMILY === 'Windows'
            ? ['npm.cmd', 'npm.exe', 'npm']
            : ['npm'];

        foreach ($candidates as $binary) {
            $which = $this->whichExecutable($binary);
            if ($which !== null) {
                return $which;
            }
        }

        return null;
    }

    private function whichExecutable(string $binary): ?string
    {
        $command = PHP_OS_FAMILY === 'Windows'
            ? ['where', $binary]
            : ['command', '-v', $binary];

        try {
            $process = new Process($command, base_path(), null, null, 15);
            $process->run();
        } catch (Throwable) {
            return null;
        }

        if (! $process->isSuccessful()) {
            return null;
        }

        $lines = preg_split('/\R/', trim($process->getOutput())) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '' && is_file($line)) {
                return $line;
            }
            // `command -v` may return a bare name that resolves via PATH
            if ($line !== '' && PHP_OS_FAMILY !== 'Windows' && ! str_contains($line, "\n")) {
                return $line;
            }
        }

        return null;
    }

    public function applyFilesystemOverrides(): void
    {
        if (! $this->isDirectPublicMode()) {
            return;
        }

        $root = public_path('storage');
        if (! is_dir($root)) {
            @mkdir($root, 0755, true);
        }

        config([
            'filesystems.disks.public.root' => $root,
            'filesystems.disks.public.url' => rtrim((string) config('app.url'), '/').'/storage',
        ]);
    }

    public function isDirectPublicMode(): bool
    {
        return is_file(storage_path(self::DIRECT_PUBLIC_FLAG));
    }

    /**
     * @param  list<string>  $notes
     */
    private function createSymlink(string $target, string $link, array &$notes): bool
    {
        // 1) Artisan رسمی
        try {
            $code = Artisan::call('storage:link');
            $notes[] = 'artisan storage:link => code '.$code."\n".trim(Artisan::output());
            if ($this->storageLinkStatus()['status'] === 'healthy') {
                return true;
            }
        } catch (Throwable $e) {
            $notes[] = 'artisan storage:link error: '.$e->getMessage();
        }

        if (! function_exists('symlink')) {
            $notes[] = 'تابع symlink در PHP موجود/فعال نیست.';

            return false;
        }

        clearstatcache(true, $link);

        // 2) Absolute
        if (@symlink($target, $link)) {
            $notes[] = 'symlink مطلق ساخته شد: '.$target;
            clearstatcache(true, $link);

            return is_link($link) || $this->isWindowsJunction($link) || is_dir($link);
        }
        $notes[] = 'symlink مطلق ناموفق بود.';

        // 3) Relative from public/
        $relative = '../storage/app/public';
        if (@symlink($relative, $link)) {
            $notes[] = 'symlink نسبی ساخته شد: '.$relative;
            clearstatcache(true, $link);

            return true;
        }
        $notes[] = 'symlink نسبی ناموفق بود.';

        // 4) Windows junction via cmd
        if (PHP_OS_FAMILY === 'Windows') {
            $command = 'cmd /c mklink /J '.escapeshellarg($link).' '.escapeshellarg($target);
            $output = [];
            $code = 0;
            @exec($command, $output, $code);
            $notes[] = 'mklink /J => code '.$code.' | '.implode(' ', $output);
            clearstatcache(true, $link);
            if ($code === 0 && (is_link($link) || is_dir($link))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $notes
     */
    private function clearPublicStoragePath(string $link, array &$notes): bool
    {
        clearstatcache(true, $link);

        if (is_link($link) || $this->isWindowsJunction($link)) {
            if (@unlink($link)) {
                $notes[] = 'لینک قبلی حذف شد.';

                return true;
            }
            $notes[] = 'حذف لینک قبلی ناموفق بود.';

            return false;
        }

        if (is_file($link)) {
            if (@unlink($link)) {
                $notes[] = 'فایل مزاحم public/storage حذف شد.';

                return true;
            }
            $notes[] = 'حذف فایل مزاحم ناموفق بود.';

            return false;
        }

        if (! is_dir($link)) {
            return true;
        }

        $backup = public_path('storage_backup_'.date('Ymd_His'));
        if (@rename($link, $backup)) {
            $notes[] = 'پوشه واقعی به '.$backup.' منتقل شد.';

            return true;
        }

        // اگر rename نشد، تلاش برای حذف خالی بودن
        if ($this->isDirectoryEmpty($link) && @rmdir($link)) {
            $notes[] = 'پوشه خالی public/storage حذف شد.';

            return true;
        }

        $notes[] = 'جابه‌جایی پوشه public/storage ناموفق بود.';

        return false;
    }

    /**
     * @param  list<string>  $notes
     */
    private function enableDirectPublicStorage(array &$notes): bool
    {
        $publicStorage = public_path('storage');
        $legacy = storage_path('app/public');

        if (! is_dir($publicStorage) && ! @mkdir($publicStorage, 0755, true)) {
            $notes[] = 'ساخت public/storage ناموفق بود.';

            return false;
        }

        // انتقال/کپی فایل‌های قبلی به مسیر قابل دسترس وب
        if (is_dir($legacy)) {
            $copied = $this->mirrorDirectory($legacy, $publicStorage, $notes);
            if (! $copied) {
                $notes[] = 'کپی فایل‌ها از storage/app/public ناقص بود.';
            }
        }

        $this->ensureDirectory($publicStorage.DIRECTORY_SEPARATOR.'settings'.DIRECTORY_SEPARATOR.'logos', $notes);
        $this->ensureDirectory($publicStorage.DIRECTORY_SEPARATOR.'settings'.DIRECTORY_SEPARATOR.'favicon', $notes);

        $flag = storage_path(self::DIRECT_PUBLIC_FLAG);
        $this->ensureDirectory(dirname($flag), $notes);
        if (@file_put_contents($flag, "enabled_at=".now()->toDateTimeString()."\n") === false) {
            $notes[] = 'ثبت فلگ حالت مستقیم ناموفق بود.';

            return false;
        }

        $this->applyFilesystemOverrides();
        $notes[] = 'حالت مستقیم فعال شد: دیسک public روی public/storage تنظیم شد.';

        return true;
    }

    /**
     * @param  list<string>  $notes
     */
    private function disableDirectPublicMode(array &$notes): void
    {
        $flag = storage_path(self::DIRECT_PUBLIC_FLAG);
        if (is_file($flag) && @unlink($flag)) {
            $notes[] = 'فلگ حالت مستقیم حذف شد.';
        }
    }

    /**
     * @param  list<string>  $notes
     */
    private function mirrorDirectory(string $from, string $to, array &$notes): bool
    {
        if (! is_dir($from)) {
            return true;
        }

        $ok = true;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $relative = substr($item->getPathname(), strlen($from) + 1);
            $destination = $to.DIRECTORY_SEPARATOR.$relative;

            if ($item->isDir()) {
                if (! is_dir($destination) && ! @mkdir($destination, 0755, true)) {
                    $ok = false;
                    $notes[] = 'mkdir failed: '.$destination;
                }

                continue;
            }

            if (is_file($destination)) {
                continue;
            }

            if (! is_dir(dirname($destination))) {
                @mkdir(dirname($destination), 0755, true);
            }

            if (! @copy($item->getPathname(), $destination)) {
                $ok = false;
                $notes[] = 'copy failed: '.$relative;
            }
        }

        if ($ok) {
            $notes[] = 'محتوای storage/app/public به public/storage همگام شد.';
        }

        return $ok;
    }

    /**
     * @param  list<string>  $commands
     * @return array{ok: bool, message: string, output: string}
     */
    private function runCommands(array $commands, string $successMessage): array
    {
        $chunks = [];
        $ok = true;

        foreach ($commands as $command) {
            $result = $this->runArtisan($command, [], $command);
            $chunks[] = trim($result['output']) !== '' ? $result['output'] : $command.': done';
            if (! $result['ok']) {
                $ok = false;
                $chunks[] = 'ERROR: '.$result['message'];
                break;
            }
        }

        return [
            'ok' => $ok,
            'message' => $ok ? $successMessage : 'اجرای یکی از دستورات با خطا متوقف شد.',
            'output' => implode("\n\n", $chunks),
        ];
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array{ok: bool, message: string, output: string}
     */
    private function runArtisan(string $command, array $parameters, string $successMessage): array
    {
        try {
            $exitCode = Artisan::call($command, $parameters);
            $output = trim(Artisan::output());

            if ($exitCode !== 0) {
                return [
                    'ok' => false,
                    'message' => "دستور {$command} با کد {$exitCode} ناموفق بود.",
                    'output' => $output,
                ];
            }

            return [
                'ok' => true,
                'message' => $successMessage,
                'output' => $output !== '' ? $output : $successMessage,
            ];
        } catch (Throwable $e) {
            report($e);

            return [
                'ok' => false,
                'message' => $e->getMessage(),
                'output' => $e->getMessage(),
            ];
        }
    }

    /**
     * @param  list<string>  $notes
     */
    private function ensureDirectory(string $path, array &$notes): void
    {
        if (is_dir($path)) {
            return;
        }

        if (@mkdir($path, 0755, true)) {
            $notes[] = 'پوشه ساخته شد: '.$path;
        } else {
            $notes[] = 'ساخت پوشه ناموفق: '.$path;
        }
    }

    /**
     * @param  list<string>  $notes
     * @param  array{ok: bool, status: string, label: string, detail: string, link: string, target: string, mode: string}  $status
     */
    private function statusDump(array $status, array $notes): string
    {
        $lines = [
            'status='.$status['status'],
            'mode='.$status['mode'],
            'ok='.($status['ok'] ? 'yes' : 'no'),
            'link='.$status['link'],
            'target='.$status['target'],
            'detail='.$status['detail'],
        ];

        foreach ($notes as $note) {
            $lines[] = $note;
        }

        return implode("\n", $lines);
    }

    /**
     * @return array{ok: bool, status: string, label: string, detail: string, link: string, target: string, mode: string}
     */
    private function statusPayload(
        bool $ok,
        string $status,
        string $label,
        string $detail,
        string $link,
        string $target,
        string $mode
    ): array {
        return compact('ok', 'status', 'label', 'detail', 'link', 'target', 'mode');
    }

    private function readLinkTarget(string $link): string
    {
        if (is_link($link)) {
            return (string) readlink($link);
        }

        // Windows junction: readlink may still work on PHP 8+
        $target = @readlink($link);

        return is_string($target) ? $target : '';
    }

    private function resolveFrom(string $linkPath, string $target): string
    {
        if ($target === '') {
            return '';
        }

        if ($this->isAbsolutePath($target)) {
            return $target;
        }

        $base = dirname($linkPath);
        $combined = $base.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $target);
        $real = realpath($combined);

        return $real !== false ? $real : $this->normalizePath($combined);
    }

    private function pathsMatch(string $a, string $b): bool
    {
        if ($a === '' || $b === '') {
            return false;
        }

        $na = $this->normalizePath($a);
        $nb = $this->normalizePath($b);

        if ($na === $nb) {
            return true;
        }

        $ra = realpath($a);
        $rb = realpath($b);

        return $ra !== false && $rb !== false && $this->normalizePath($ra) === $this->normalizePath($rb);
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || (bool) preg_match('/^[A-Za-z]:[\\\\\\/]/', $path);
    }

    private function isWindowsJunction(string $path): bool
    {
        if (PHP_OS_FAMILY !== 'Windows' || ! file_exists($path) || is_link($path)) {
            return false;
        }

        // Junctions often appear as directories; detect via readlink when available
        $target = @readlink($path);

        return is_string($target) && $target !== '';
    }

    private function isDirectoryEmpty(string $path): bool
    {
        if (! is_dir($path)) {
            return false;
        }

        $items = scandir($path);

        return is_array($items) && count($items) <= 2;
    }

    private function normalizePath(string $path): string
    {
        $normalized = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $path);
        $normalized = preg_replace('#'.preg_quote(DIRECTORY_SEPARATOR, '#').'+#', DIRECTORY_SEPARATOR, $normalized) ?? $normalized;

        return strtolower(rtrim($normalized, DIRECTORY_SEPARATOR));
    }
}
