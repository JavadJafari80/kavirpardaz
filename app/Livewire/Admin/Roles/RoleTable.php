<?php

namespace App\Livewire\Admin\Roles;

use App\Models\Role;
use App\Services\ActivityLogger;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class RoleTable extends PowerGridComponent
{
    public string $tableName = 'roles-table';

    public string $sortField = 'id';

    public string $sortDirection = 'asc';

    public function datasource()
    {
        return Role::query();
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('role_name')
            ->add('role_type_badge', function ($role) {
                $colors = [
                    'admin' => 'bg-red-100 text-red-700',
                    'support' => 'bg-violet-100 text-violet-700',
                    'editor' => 'bg-amber-100 text-amber-700',
                    'user' => 'bg-sky-100 text-sky-700',
                ];

                $labels = [
                    'admin' => 'مدیر کل',
                    'support' => 'پشتیبان',
                    'editor' => 'ویرایشگر',
                    'user' => 'کاربر عادی',
                ];

                $type = $role->role_type;
                $class = $colors[$type] ?? 'bg-slate-100 text-slate-700';
                $label = $labels[$type] ?? $type;

                return '<span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-medium '.$class.'">'.e($label).'</span>';
            });
    }

    public function columns(): array
    {
        return [
            Column::make('#', 'id')->sortable(),
            Column::make('نام نقش', 'role_name')->sortable()->searchable(),
            Column::make('نوع نقش', 'role_type_badge'),
            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        return [
            Button::add('edit')
                ->slot('<i class="fas fa-pen"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-amber-100 text-amber-600 hover:bg-amber-200')
                ->dispatch('open-role-form', ['roleId' => $row->id]),

            Button::add('manage-access')
                ->slot('<i class="fas fa-key"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-indigo-100 text-indigo-600 hover:bg-indigo-200')
                ->route('admin.roles.access-control', ['role' => $row->id]),

            Button::add('delete')
                ->slot('<i class="fas fa-trash"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-red-100 text-red-600 hover:bg-red-200')
                ->confirm('آیا از حذف این نقش مطمئن هستید؟')
                ->dispatch('delete-role', ['roleId' => $row->id]),
        ];
    }

    #[On('role-updated')]
    public function refreshRoles(): void
    {
        $this->fillData();
    }

    public function fillData(): void
    {
        $this->render();
    }

    #[On('delete-role')]
    public function deleteRole($roleId): void
    {
        if (is_array($roleId)) {
            $roleId = $roleId['roleId'] ?? null;
        }

        $role = Role::find($roleId);

        if ($role) {
            ActivityLogger::log('delete', 'حذف نقش: '.$role->role_name, 'roles', $role);
            $role->delete();
            session()->flash('message', 'نقش با موفقیت حذف شد.');
        }

        $this->fillData();
    }

    public function setUp(): array
    {
        return [
            PowerGrid::header()
                ->showSearchInput()
                ->withoutLoading(),

            PowerGrid::footer()
                ->showPerPage()
                ->showRecordCount(),

            PowerGrid::responsive()
                ->fixedColumns('id', Responsive::ACTIONS_COLUMN_NAME),
        ];
    }
}
