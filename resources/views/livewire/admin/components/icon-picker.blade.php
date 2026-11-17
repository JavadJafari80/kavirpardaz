<div>
    @if($showModal)
            <div class="admin-icon-picker-overlay bg-black/60 p-4" dir="rtl"
                 wire:click.self="closeModal">
                <div class="relative flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl"
                     wire:click.stop>
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <div>
                            <h5 class="text-base font-semibold text-slate-800">انتخاب آیکون</h5>
                            <p class="mb-0 mt-1 text-xs text-slate-500">{{ number_format($totalIcons) }} آیکون — صفحه {{ $iconPage }} از {{ $totalIconPages }}</p>
                        </div>
                        <button type="button" wire:click="closeModal"
                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                                title="بستن">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <div class="space-y-3 border-b border-slate-200 p-4">
                        <input type="text"
                               wire:model.live.debounce.300ms="search"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-right outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100"
                               placeholder="جستجو مثال: user, chart, folder...">

                        @if($selectedIcon)
                            <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                <i class="{{ $selectedIcon }} text-lg text-indigo-600"></i>
                                <span class="text-sm text-slate-600">{{ $selectedIcon }}</span>
                                <button type="button" wire:click="clearSelection"
                                        class="mr-auto rounded-lg border border-red-200 bg-red-50 px-2 py-1 text-xs text-red-700 hover:bg-red-100">
                                    پاک کردن
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="flex-1 overflow-y-auto p-4">
                        @if(count($paginatedIcons) === 0)
                            <div class="py-12 text-center text-sm text-slate-500">آیکونی یافت نشد.</div>
                        @else
                            <div class="grid grid-cols-6 gap-2 sm:grid-cols-8 md:grid-cols-10">
                                @foreach($paginatedIcons as $icon)
                                    <button type="button"
                                            wire:click="selectIcon(@js($icon))"
                                            class="flex h-11 w-full items-center justify-center rounded-xl border text-slate-600 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600 {{ $selectedIcon === $icon ? 'border-indigo-400 bg-indigo-50 text-indigo-700' : 'border-slate-200 bg-white' }}"
                                            title="{{ $icon }}">
                                        <i class="{{ $icon }}"></i>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-200 px-5 py-3">
                        <button type="button" wire:click="previousPage" @disabled($iconPage <= 1)
                                class="btn-admin-secondary {{ $iconPage <= 1 ? 'opacity-50 pointer-events-none' : '' }}">
                            قبلی
                        </button>
                        <span class="text-sm text-slate-500">{{ $iconPage }} / {{ $totalIconPages }}</span>
                        <button type="button" wire:click="nextPage" @disabled($iconPage >= $totalIconPages)
                                class="btn-admin-secondary {{ $iconPage >= $totalIconPages ? 'opacity-50 pointer-events-none' : '' }}">
                            بعدی
                        </button>
                    </div>
                </div>
            </div>
    @endif
</div>
