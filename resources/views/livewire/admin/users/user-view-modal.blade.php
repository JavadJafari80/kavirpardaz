@if($showModal && $selectedUser)
    <div class="admin-modal-overlay">

        {{-- Backdrop --}}
        <div
                class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                wire:click="closeModal"
        ></div>

        {{-- Modal --}}
        <div
                class="relative w-full max-w-3xl mx-4 overflow-hidden rounded-3xl bg-white shadow-2xl"
        >

            {{-- Header --}}
            {{-- Header --}}
            <div class="relative overflow-hidden bg-gradient-to-l from-slate-900 to-slate-800 px-5 py-4">

                <div class="absolute -left-10 -top-10 h-24 w-24 rounded-full bg-white/10"></div>
                <div class="absolute -bottom-10 -right-10 h-28 w-28 rounded-full bg-white/5"></div>

                <div class="relative flex items-center justify-between">

                    <div class="flex items-center gap-3">

                        {{-- Avatar --}}
                        @if($selectedUser->profile_picture)
                            <img
                                    src="{{ asset('storage/' . $selectedUser->profile_picture) }}"
                                    class="h-12 w-12 rounded-xl border border-white/20 object-cover shadow"
                                    onerror="this.src='{{ asset('images/default-avatar.png') }}'"
                            >
                        @else
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/10 text-white">
                                <i class="fas fa-user text-sm"></i>
                            </div>
                        @endif

                        {{-- User info --}}
                        <div>
                            <h3 class="text-base font-bold text-white">
                                {{ $selectedUser->name }}
                            </h3>

                            <div class="mt-1 flex items-center gap-2 text-xs text-slate-300">
                                <i class="fa-regular fa-envelope"></i>
                                <span>{{ $selectedUser->email }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Close --}}
                    <button
                            wire:click="closeModal"
                            class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10 text-white transition hover:bg-white/20"
                    >
                        <i class="fas fa-xmark"></i>
                    </button>
                </div>
            </div>

            {{-- Body --}}
            <div class="max-h-[70vh] overflow-y-auto p-6">

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                    {{-- Personal --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">

                        <div class="mb-5 flex items-center gap-2">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                                <i class="fa-regular fa-user"></i>
                            </div>

                            <div>
                                <h4 class="font-bold text-slate-800">
                                    اطلاعات شخصی
                                </h4>

                                <p class="text-xs text-slate-500">
                                    مشخصات پایه کاربر
                                </p>
                            </div>
                        </div>

                        <div class="space-y-4">

                            {{-- Gender --}}
                            <div class="flex items-center justify-between rounded-xl bg-white p-3 shadow-sm">
                                <span class="text-sm text-slate-500">
                                    جنسیت
                                </span>

                                <div class="font-medium text-slate-800">
                                    @if($selectedUser->gender == 'male')
                                        <span class="flex items-center gap-2">
                                            <i class="fas fa-mars text-blue-500"></i>
                                            مرد
                                        </span>
                                    @elseif($selectedUser->gender == 'female')
                                        <span class="flex items-center gap-2">
                                            <i class="fas fa-venus text-pink-500"></i>
                                            زن
                                        </span>
                                    @else
                                        <span class="text-slate-400">
                                            ثبت نشده
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Phone --}}
                            <div class="flex items-center justify-between rounded-xl bg-white p-3 shadow-sm">
                                <span class="text-sm text-slate-500">
                                    تلفن
                                </span>

                                <div class="font-medium text-slate-800">
                                    {{ $selectedUser->phone ?: 'ثبت نشده' }}
                                </div>
                            </div>

                            {{-- Address --}}
                            <div class="rounded-xl bg-white p-3 shadow-sm">
                                <div class="mb-2 text-sm text-slate-500">
                                    آدرس
                                </div>

                                <div class="leading-7 text-slate-700">
                                    {{ $selectedUser->address ?: 'آدرسی ثبت نشده است' }}
                                </div>
                            </div>

                        </div>
                    </div>

                    {{-- Status --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">

                        <div class="mb-5 flex items-center gap-2">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                                <i class="fa-regular fa-circle-check"></i>
                            </div>

                            <div>
                                <h4 class="font-bold text-slate-800">
                                    وضعیت حساب
                                </h4>

                                <p class="text-xs text-slate-500">
                                    اطلاعات عضویت و تایید
                                </p>
                            </div>
                        </div>

                        <div class="space-y-4">

                            {{-- Email status --}}
                            <div class="flex items-center justify-between rounded-xl bg-white p-3 shadow-sm">
                                <span class="text-sm text-slate-500">
                                    تایید ایمیل
                                </span>

                                @if($selectedUser->email_verified_at)
                                    <span class="rounded-xl bg-emerald-100 px-3 py-1 text-sm font-medium text-emerald-700">
                                        تایید شده
                                    </span>
                                @else
                                    <span class="rounded-xl bg-amber-100 px-3 py-1 text-sm font-medium text-amber-700">
                                        تایید نشده
                                    </span>
                                @endif
                            </div>

                            {{-- Created at --}}
                            <div class="flex items-center justify-between rounded-xl bg-white p-3 shadow-sm">
                                <span class="text-sm text-slate-500">
                                    تاریخ عضویت
                                </span>

                                <span class="font-medium text-slate-800">
                                    {{ \Morilog\Jalali\Jalalian::fromDateTime($selectedUser->created_at)->format('Y/m/d') }}
                                </span>
                            </div>

                            {{-- Roles --}}
                            <div class="rounded-xl bg-white p-3 shadow-sm">
                                <div class="mb-3 text-sm text-slate-500">
                                    نقش‌ها
                                </div>

                                <div class="flex flex-wrap gap-2">
                                    @if($selectedUser->roles->isEmpty())
                                        <span class="text-sm text-slate-400">
                                            بدون نقش
                                        </span>
                                    @else
                                        @foreach($selectedUser->roles as $role)
                                            <span class="rounded-xl bg-slate-100 px-3 py-1 text-sm font-medium text-slate-700">
                                                {{ $role->role_name }}
                                            </span>
                                        @endforeach
                                    @endif
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
            </div>

            {{-- Footer --}}
            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">

                <button wire:click="closeModal" class="btn-admin-secondary">
                    بستن
                </button>

                <button wire:click="editUser({{ $selectedUser->id }})" class="btn-admin-warning">
                    <i class="fas fa-pen ml-1"></i>
                    ویرایش کاربر
                </button>

                @if($selectedUser->id !== auth()->id())
                    <button wire:click="deleteUser({{ $selectedUser->id }})"
                            wire:confirm="آیا از حذف این کاربر مطمئن هستید؟"
                            class="btn-admin-danger">
                        <i class="fas fa-trash ml-1"></i>
                        حذف کاربر
                    </button>
                @endif

                @if(!$selectedUser->email_verified_at)
                    <button wire:click="verifyEmail({{ $selectedUser->id }})" class="btn-admin-success">
                        <i class="fas fa-envelope ml-1"></i>
                        تایید ایمیل
                    </button>
                @endif

            </div>
        </div>
    </div>
@endif