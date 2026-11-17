<?php

namespace App\Livewire\Admin\Users;

use App\Helpers\FormatHelper;
use App\Models\User;
use App\Services\ActivityLogger;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Responsive;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

class UsersTable extends PowerGridComponent
{
    public string $tableName = 'users-table';

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public array $filters = [
        'search' => '',
        'role' => '',
        'gender' => '',
        'verified' => '',
    ];

    #[On('usersFiltersUpdated')]
    public function usersFiltersUpdated($filters)
    {
        $this->filters = $filters;

        $this->resetPage();
    }

    public function datasource()
    {
        return User::query()

            ->with(['roles'])

            ->when($this->filters['search'], function ($query) {

                $search = $this->filters['search'];

                $query->where(function ($q) use ($search) {

                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })

            ->when($this->filters['gender'], function ($query) {

                $query->where('gender', $this->filters['gender']);
            })

            ->when($this->filters['verified'], function ($query) {

                if ($this->filters['verified'] === 'verified') {
                    $query->whereNotNull('email_verified_at');
                } else {
                    $query->whereNull('email_verified_at');
                }
            })

            ->when($this->filters['role'], function ($query) {

                $query->whereHas('roles', function ($q) {

                    $q->where('role_type', $this->filters['role']);
                });
            });
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()

            ->add('id')

            ->add('avatar', function ($user) {
                return '<div class="rounded-circle bg-light d-flex align-items-center justify-content-center"
                    style="width:40px;height:40px;border:2px dashed #dee2e6;">
                    <i class="fas fa-user text-muted"></i>
                </div>';
            })

            ->add('name')

            ->add('email')

            ->add('role', function ($user) {

                $currentRole = optional($user->roles->first())->id;

                $roles = \App\Models\Role::all();

                $html = '<select
                wire:change="changeRole('.$user->id.', $event.target.value)"
                class="w-40 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-0"
            >';

                foreach ($roles as $role) {

                    $selected = $currentRole == $role->id ? 'selected' : '';

                    $html .= '
            <option value="'.$role->id.'" '.$selected.'>
                '.$role->role_name.'
            </option>
        ';
                }

                $html .= '</select>';

                return $html;
            })

            ->add('gender_label', function ($user) {

                $map = [
                    'male' => ['مرد', 'badge-kp-info'],
                    'female' => ['زن', 'badge-kp-gold'],
                    'other' => ['سایر', 'badge-kp-neutral'],
                ];

                $g = $map[$user->gender] ?? ['نامشخص', 'badge-kp-neutral'];

                return "<span class='badge-kp {$g[1]}'>{$g[0]}</span>";
            })

            ->add('phone')

            ->add('email_verified', function ($user) {

                if ($user->email_verified_at) {
                    return "<span class='badge-kp badge-kp-success'>تأیید شده</span>";
                }

                return "<span class='badge-kp badge-kp-warning'>تأیید نشده</span>";
            })

            ->add('created_at_formatted', function ($user) {
                return FormatHelper::faDateTime($user->created_at);
            });
    }

    public function columns(): array
    {
        return [

            Column::make('ID', 'id')->sortable(),

            Column::make('کاربر', 'avatar'),

            Column::make('نام', 'name')->sortable(),

            Column::make('ایمیل', 'email'),

            Column::make('نقش', 'role'),

            Column::make('جنسیت', 'gender_label'),

            Column::make('تلفن', 'phone'),

            Column::make('وضعیت ایمیل', 'email_verified'),

            Column::make('تاریخ عضویت', 'created_at_formatted')->sortable(),

            Column::action('عملیات'),
        ];
    }

    public function actions($row): array
    {
        return [
            Button::add('view')
                ->slot('<i class="fas fa-eye"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-sky-100 text-sky-600 hover:bg-sky-200')
                ->dispatch('viewUser', ['userId' => $row->id]),

            Button::add('edit')
                ->slot('<i class="fas fa-pen"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-amber-100 text-amber-600 hover:bg-amber-200')
                ->route('admin.users.edit', ['user' => $row->id]),

            Button::add('delete')
                ->slot('<i class="fas fa-trash"></i>')
                ->class('w-9 h-9 flex items-center justify-center rounded-xl bg-red-100 text-red-600 hover:bg-red-200')
                ->confirm('آیا از حذف این کاربر مطمئن هستید؟')
                ->dispatch('deleteUser', ['userId' => $row->id]),
        ];
    }

    public function changeRole($userId, $roleId)
    {
        $user = User::findOrFail($userId);

        $user->roles()->sync([$roleId]);

        ActivityLogger::log('update', 'تغییر نقش کاربر: '.$user->email, 'users', $user);

        $this->dispatch('notify', type: 'success', message: 'نقش کاربر بروزرسانی شد')
            ->to(UsersList::class);
    }

    public function setUp(): array
    {
        return [

            PowerGrid::footer()
                ->showPerPage()
                ->showRecordCount(),

            PowerGrid::responsive()
                ->fixedColumns('order', Responsive::ACTIONS_COLUMN_NAME),
        ];
    }
}
