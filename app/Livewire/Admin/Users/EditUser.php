<?php

namespace App\Livewire\Admin\Users;

use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class EditUser extends Component
{
    public User $user;

    public $name = '';

    public $email = '';

    public $password = '';

    public $password_confirmation = '';

    public $selectedRole = '';

    public $gender = '';

    public $phone = '';

    public $address = '';

    public $birthdate = '';

    public function mount(User $user): void
    {
        $this->user = $user;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->gender = $user->gender ?? '';
        $this->phone = $user->phone ?? '';
        $this->address = $user->address ?? '';
        $this->birthdate = $user->birthdate ?? '';
        $this->selectedRole = (string) optional($user->roles->first())->id;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$this->user->id,
            'password' => 'nullable|min:6|confirmed',
            'selectedRole' => 'nullable|exists:roles,id',
            'gender' => 'nullable|in:male,female,other',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'birthdate' => 'nullable|date',
        ];
    }

    protected $messages = [
        'name.required' => 'نام و نام خانوادگی الزامی است',
        'email.required' => 'ایمیل الزامی است',
        'email.email' => 'فرمت ایمیل صحیح نیست',
        'email.unique' => 'این ایمیل قبلاً ثبت شده است',
        'password.min' => 'رمز عبور باید حداقل ۶ کاراکتر باشد',
        'password.confirmed' => 'تکرار رمز عبور مطابقت ندارد',
    ];

    public function saveUser(): void
    {
        $this->validate();

        try {
            DB::beginTransaction();

            $data = [
                'name' => $this->name,
                'email' => $this->email,
                'gender' => $this->gender ?: null,
                'phone' => $this->phone ?: null,
                'address' => $this->address ?: null,
                'birthdate' => $this->birthdate ?: null,
            ];

            if ($this->password) {
                $data['password'] = Hash::make($this->password);
            }

            $this->user->update($data);

            if ($this->selectedRole) {
                $this->user->roles()->sync([$this->selectedRole]);
            }

            DB::commit();

            ActivityLogger::log('update', 'ویرایش کاربر: '.$this->user->email, 'users', $this->user);

            session()->flash('success', 'اطلاعات کاربر با موفقیت بروزرسانی شد.');
            $this->redirect(route('admin.users.index'), navigate: true);
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'خطا در بروزرسانی کاربر: '.$e->getMessage());
        }
    }

    public function getRolesProperty()
    {
        return Role::all();
    }

    public function render()
    {
        return view('livewire.admin.users.edit-user', [
            'roles' => $this->roles,
        ])->layout('admin.layouts.master');
    }
}
