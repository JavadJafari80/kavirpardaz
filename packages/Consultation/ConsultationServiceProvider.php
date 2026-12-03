<?php

namespace Packages\Consultation;

use App\Modules\ModuleServiceProvider;
use Livewire\Livewire;
use Packages\Consultation\Console\ExpirePendingConsultations;
use Packages\Consultation\Console\SendConsultationReminders;
use Packages\Consultation\Http\Livewire\CalendarManager;
use Packages\Consultation\Http\Livewire\ConsultationBooking;
use Packages\Consultation\Http\Livewire\ConsultationSettingsManager;
use Packages\Consultation\Http\Livewire\Dashboard;
use Packages\Consultation\Http\Livewire\PricingRuleManager;
use Packages\Consultation\Http\Livewire\Reports;
use Packages\Consultation\Http\Livewire\ReservationDetail;
use Packages\Consultation\Http\Livewire\ReservationList;
use Packages\Consultation\Http\Livewire\ScheduleManager;
use Packages\Consultation\Http\Livewire\TopicManager;
use Packages\Consultation\Http\Livewire\TypeManager;

class ConsultationServiceProvider extends ModuleServiceProvider
{
    public function moduleName(): string
    {
        return 'Consultation';
    }

    protected function bootModule(): void
    {
        if ($this->resourceEnabled('views')) {
            $views = $this->packagePath().DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';
            if (is_dir($views)) {
                $this->app['view']->addLocation($views);
            }
        }

        if ($this->resourceEnabled('livewire')) {
            Livewire::component('public.consultation-booking', ConsultationBooking::class);
            Livewire::component('admin.consultation.dashboard', Dashboard::class);
            Livewire::component('admin.consultation.reservation-list', ReservationList::class);
            Livewire::component('admin.consultation.reservation-detail', ReservationDetail::class);
            Livewire::component('admin.consultation.calendar-manager', CalendarManager::class);
            Livewire::component('admin.consultation.topic-manager', TopicManager::class);
            Livewire::component('admin.consultation.type-manager', TypeManager::class);
            Livewire::component('admin.consultation.pricing-rule-manager', PricingRuleManager::class);
            Livewire::component('admin.consultation.schedule-manager', ScheduleManager::class);
            Livewire::component('admin.consultation.reports', Reports::class);
            Livewire::component('admin.consultation.consultation-settings-manager', ConsultationSettingsManager::class);
        }

        if ($this->resourceEnabled('commands')) {
            $this->commands([
                ExpirePendingConsultations::class,
                SendConsultationReminders::class,
            ]);
        }
    }
}
