<?php

namespace App\Livewire\Admin\Users;

use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class UsersList extends Component
{
    public $selectedUser;

    public $roles = [];

    public $showModal = false;

    public $search;

    public $role;

    public $gender;

    public $verified;

    protected $listeners = [
        'viewUser',
        'deleteUser',
    ];

    public function mount()
    {
        $this->roles = Role::all();
    }

    public function updatedSearch()
    {
        $this->syncFilters();
    }

    public function updatedRole()
    {
        $this->syncFilters();
    }

    public function updatedGender()
    {
        $this->syncFilters();
    }

    public function updatedVerified()
    {
        $this->syncFilters();
    }

    public function syncFilters()
    {
        $this->dispatch('usersFiltersUpdated', [
            'search' => $this->search,
            'role' => $this->role,
            'gender' => $this->gender,
            'verified' => $this->verified,
        ]);
    }

    public function resetFilters()
    {
        $this->reset([
            'search',
            'role',
            'gender',
            'verified',
        ]);

        $this->dispatch('usersFiltersUpdated', [
            'search' => '',
            'role' => '',
            'gender' => '',
            'verified' => '',
        ]);
    }

    public function viewUser($userId)
    {
        $this->selectedUser = User::with('roles')->find($userId);
        $this->showModal = true;
    }

    public function editUser($userId)
    {
        return $this->redirect(route('admin.users.edit', $userId), navigate: true);
    }

    public function deleteUser($userId)
    {
        if ((int) $userId === Auth::id()) {
            session()->flash('error', 'نمی‌توانید حساب خودتان را حذف کنید.');

            return;
        }

        try {
            $user = User::findOrFail($userId);
            $user->roles()->detach();
            $user->delete();

            ActivityLogger::log('delete', 'حذف کاربر: '.$user->email, 'users');

            $this->closeModal();
            $this->dispatch('pg:eventRefresh-users-table');
            session()->flash('success', 'کاربر با موفقیت حذف شد.');
        } catch (\Exception $e) {
            session()->flash('error', 'خطا در حذف کاربر.');
        }
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->selectedUser = null;
    }

    public function verifyEmail($userId)
    {
        try {
            $user = User::findOrFail($userId);
            $user->email_verified_at = now();
            $user->save();

            $this->selectedUser = $user->fresh(['roles']);
            session()->flash('success', 'ایمیل کاربر با موفقیت تأیید شد.');
            $this->dispatch('pg:eventRefresh-users-table');
        } catch (\Exception $e) {
            session()->flash('error', 'خطا در تأیید ایمیل');
        }
    }

    #[On('notify')]
    public function notify(string $type, string $message): void
    {
        session()->flash($type === 'success' ? 'success' : 'error', $message);
    }

    public function render()
    {
        return view('livewire.admin.users.users-list')->layout('admin.layouts.master');
    }
}
