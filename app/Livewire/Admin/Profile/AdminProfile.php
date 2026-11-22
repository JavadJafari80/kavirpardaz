<?php

namespace App\Livewire\Admin\Profile;

use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class AdminProfile extends Component
{
    public $name = '';

    public $email = '';

    public $phone = '';

    public $gender = '';

    public $current_password = '';

    public $password = '';

    public $password_confirmation = '';

    public function mount(): void
    {
        abort_unless(Auth::check() && Auth::user()->isAdmin(), 403);

        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';
        $this->gender = $user->gender ?? '';
    }

    public function updateProfile(): void
    {
        abort_unless(Auth::check() && Auth::user()->isAdmin(), 403);

        $this->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'gender' => 'nullable|in:male,female,other',
        ]);

        Auth::user()->update([
            'name' => $this->name,
            'phone' => $this->phone ?: null,
            'gender' => $this->gender ?: null,
        ]);

        ActivityLogger::log('update', 'بروزرسانی پروفایل', 'profile', Auth::user());

        session()->flash('profile_success', 'پروفایل با موفقیت بروزرسانی شد.');
    }

    public function updatePassword(): void
    {
        abort_unless(Auth::check() && Auth::user()->isAdmin(), 403);

        $this->validate([
            'current_password' => 'required',
            'password' => 'required|min:6|confirmed',
        ]);

        if (! Hash::check($this->current_password, Auth::user()->password)) {
            $this->addError('current_password', 'رمز عبور فعلی صحیح نیست.');

            return;
        }

        Auth::user()->update([
            'password' => Hash::make($this->password),
        ]);

        ActivityLogger::log('update', 'تغییر رمز عبور', 'profile', Auth::user());

        $this->reset(['current_password', 'password', 'password_confirmation']);
        session()->flash('password_success', 'رمز عبور با موفقیت تغییر کرد.');
    }

    public function render()
    {
        return view('livewire.admin.profile.admin-profile')->layout('admin.layouts.master');
    }
}
