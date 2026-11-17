<?php

namespace App\Livewire\Admin\Roles;

use App\Models\AdminSection;
use App\Models\Role;
use App\Models\RoleAccess;
use App\Services\ActivityLogger;
use Livewire\Component;

class RoleAccessManager extends Component
{
    public $roles;

    public $selectedRole = null;

    public $sections = [];

    public $access = [];

    public function mount()
    {
        $this->roles = Role::all();
        $this->sections = AdminSection::with('subsections')->get();

        $roleId = request()->query('role');
        if ($roleId) {
            $this->selectedRole = $roleId;
            $this->updatedSelectedRole($roleId);
        }
    }

    public function updatedSelectedRole($roleId)
    {
        if ($roleId) {
            $this->access = RoleAccess::where('role_id', $roleId)
                ->pluck('subsection_id')
                ->toArray();
        } else {
            $this->access = [];
        }
    }

    public function saveAccess()
    {
        if (! $this->selectedRole) {
            session()->flash('message', 'لطفاً یک نقش انتخاب کنید.');

            return;
        }

        RoleAccess::where('role_id', $this->selectedRole)->delete();

        if (! empty($this->access)) {
            $insertData = [];
            foreach ($this->access as $subsectionId) {
                $insertData[] = [
                    'role_id' => $this->selectedRole,
                    'subsection_id' => $subsectionId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            RoleAccess::insert($insertData);
        }

        $role = Role::find($this->selectedRole);
        ActivityLogger::log('update', 'بروزرسانی دسترسی نقش: '.($role?->role_name ?? $this->selectedRole), 'roles', $role);

        session()->flash('message', 'دسترسی‌ها با موفقیت ذخیره شدند.');
    }

    public function render()
    {
        return view('livewire.admin.roles.role-access-manager')->layout('admin.layouts.master');
    }
}
