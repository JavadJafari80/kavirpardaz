<?php

namespace App\Livewire\Admin\Roles;

use App\Models\Role;
use App\Services\ActivityLogger;
use Livewire\Attributes\On;
use Livewire\Component;

class RoleList extends Component
{
    public bool $showForm = false;

    public $roleId = null;

    public string $role_name = '';

    public string $role_type = '';

    #[On('open-role-form')]
    public function openRoleForm($roleId = null): void
    {
        if (is_array($roleId)) {
            $roleId = $roleId['roleId'] ?? null;
        }

        $this->roleId = $roleId;
        $this->resetValidation();

        if ($roleId) {
            $role = Role::find($roleId);
            $this->role_name = $role?->role_name ?? '';
            $this->role_type = $role?->role_type ?? '';
        } else {
            $this->role_name = '';
            $this->role_type = '';
        }

        $this->showForm = true;
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: true);
    }

    public function closeRoleForm(): void
    {
        $this->showForm = false;
        $this->resetValidation();
        $this->dispatch('body-class-toggle', class: 'admin-modal-open', add: false);
    }

    public function saveRole(): void
    {
        $this->validate([
            'role_name' => 'required|string|max:100',
            'role_type' => 'required|string|max:50|regex:/^[a-z0-9_-]+$/|unique:roles,role_type,'.($this->roleId ?? 'NULL').',id',
        ], [
            'role_name.required' => 'نام نقش الزامی است.',
            'role_type.required' => 'نوع نقش الزامی است.',
            'role_type.regex' => 'نوع نقش فقط می‌تواند شامل حروف کوچک انگلیسی، عدد، خط تیره و زیرخط باشد.',
            'role_type.unique' => 'این نوع نقش قبلاً ثبت شده است.',
        ]);

        $role = Role::updateOrCreate(
            ['id' => $this->roleId],
            ['role_name' => $this->role_name, 'role_type' => $this->role_type]
        );

        ActivityLogger::log(
            $this->roleId ? 'update' : 'create',
            ($this->roleId ? 'ویرایش' : 'ایجاد').' نقش: '.$role->role_name,
            'roles',
            $role
        );

        session()->flash('message', $this->roleId ? 'نقش با موفقیت بروزرسانی شد.' : 'نقش جدید با موفقیت ایجاد شد.');

        $this->dispatch('role-updated');
        $this->closeRoleForm();
    }

    public function render()
    {
        return view('livewire.admin.roles.role-list')->layout('admin.layouts.master');
    }
}
