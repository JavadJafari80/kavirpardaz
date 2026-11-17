<?php

namespace App\Livewire\Admin\Users;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\On;
use Livewire\Component;

class CreateUser extends Component
{
    public $name = '';

    public $email = '';

    public $password = '';

    public $password_confirmation = '';

    public $showSuccess = false;

    public $selectedRole = '';

    protected $rules = [
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|min:6|confirmed',
        'selectedRole' => 'nullable|exists:roles,id',
    ];

    protected $messages = [
        'name.required' => 'نام و نام خانوادگی الزامی است',
        'name.max' => 'نام نمی‌تواند بیشتر از ۲۵۵ کاراکتر باشد',
        'email.required' => 'ایمیل الزامی است',
        'email.email' => 'فرمت ایمیل صحیح نیست',
        'email.unique' => 'این ایمیل قبلاً ثبت شده است',
        'password.required' => 'رمز عبور الزامی است',
        'password.min' => 'رمز عبور باید حداقل ۶ کاراکتر باشد',
        'password.confirmed' => 'تکرار رمز عبور مطابقت ندارد',
        'selectedRole.exists' => 'نقش انتخاب شده معتبر نیست',
    ];

    public function mount()
    {
        $this->resetForm();
    }

    public function updated($propertyName)
    {
        $this->validateOnly($propertyName);
    }

    public function resetForm()
    {
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->password_confirmation = '';
        $this->selectedRole = '';
        $this->resetValidation();
    }

    public function saveUser()
    {
        $this->validate();

        try {
            DB::beginTransaction();

            $user = User::create([
                'name' => $this->name,
                'email' => $this->email,
                'password' => Hash::make($this->password),
            ]);

            if (! empty($this->selectedRole)) {
                $user->roles()->sync([$this->selectedRole]);
            }

            DB::commit();

            ActivityLogger::log('create', 'ایجاد کاربر: '.$user->email, 'users', $user);

            $this->showSuccess = true;
            $this->resetForm();
            $this->dispatch('hide-success');

        } catch (\Exception $e) {
            DB::rollBack();

            // نمایش پیام خطا
            session()->flash('error', 'خطا در ایجاد کاربر: '.$e->getMessage());
        }
    }

    #[On('hide-success-message')]
    public function hideSuccessMessage(): void
    {
        $this->showSuccess = false;
    }

    public function getRolesProperty()
    {
        return \App\Models\Role::all();
    }

    public function render()
    {
        return view('livewire.admin.users.create-user', [
            'roles' => $this->roles,
        ])->layout('admin.layouts.master');
    }
}
