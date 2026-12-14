<?php

namespace Packages\Education;

use App\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Packages\Education\Http\Livewire\Account\Library;
use Packages\Education\Http\Livewire\Admin\AccessManager;
use Packages\Education\Http\Livewire\Admin\Categories;
use Packages\Education\Http\Livewire\Admin\Courses;
use Packages\Education\Http\Livewire\Admin\Dashboard as AdminDashboard;
use Packages\Education\Http\Livewire\Admin\Modules;
use Packages\Education\Http\Livewire\Admin\Reports;
use Packages\Education\Http\Livewire\Admin\Videos;
use Packages\Education\Http\Livewire\Admin\Structure;
use Packages\Education\Http\Livewire\Public\Catalog;
use Packages\Education\Http\Livewire\Public\CoursePage;
use Packages\Education\Http\Livewire\Public\ModulePage;
use Packages\Education\Http\Livewire\Public\Player;
use Packages\Education\Http\Livewire\Public\VideoPage;
use Packages\Education\Policies\EducationPolicy;
use Packages\Education\Events\EducationAccessGranted;
use Packages\Education\Listeners\NotifyEducationAccessGranted;
use Packages\Education\Services\EducationFulfillmentService;
use Packages\Sales\Models\Order;

class EducationServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Education';
    }

    protected function bootModule(): void
    {
        $helpers = $this->packagePath().DIRECTORY_SEPARATOR.'helpers'.DIRECTORY_SEPARATOR.'helpers.php';
        if (is_file($helpers)) {
            require_once $helpers;
        }

        $this->app->singleton(\Packages\Education\Services\SoftwarePurchaseIntegrationService::class);

        config([
            'livewire.temporary_file_upload.rules' => [
                'required',
                'file',
                'max:'.education_upload_max_kilobytes(),
            ],
        ]);

        Gate::define('education.manage', [EducationPolicy::class, 'manage']);
        \Illuminate\Support\Facades\Event::listen(EducationAccessGranted::class, NotifyEducationAccessGranted::class);

        if ($this->resourceEnabled('livewire')) {
            $components = [
                'education.catalog' => Catalog::class,
                'education.course' => CoursePage::class,
                'education.module' => ModulePage::class,
                'education.video' => VideoPage::class,
                'education.player' => Player::class,
                'education.library' => Library::class,
                'education.admin.dashboard' => AdminDashboard::class,
                'education.admin.categories' => Categories::class,
                'education.admin.courses' => Courses::class,
                'education.admin.structure' => Structure::class,
                'education.admin.modules' => Modules::class,
                'education.admin.videos' => Videos::class,
                'education.admin.access' => AccessManager::class,
                'education.admin.reports' => Reports::class,
            ];
            foreach ($components as $name => $class) {
                Livewire::component($name, $class);
            }
        }

        $sync = function (Order $order): void {
            if (! $order->wasRecentlyCreated && ! $order->wasChanged('status') && ! $order->wasChanged('payment_status')) {
                return;
            }
            try {
                app(EducationFulfillmentService::class)->syncOrder($order);
            } catch (\Throwable $e) {
                report($e);
            }
        };
        Order::created($sync);
        Order::updated($sync);
    }
}
