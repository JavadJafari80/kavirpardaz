@section('title', 'سؤالات بسته اختصاصی' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-catalog-root">
    <div class="space-y-6">

        <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="kp-page-header">
                <div>
                    <h4 class="kp-page-title">سؤالات بسته اختصاصی</h4>
                    <p class="kp-page-subtitle">سؤال‌ها، گزینه‌های پاسخ و قوانین انتخاب خودکار سیستم‌ها را مدیریت کنید؛ بدون نیاز به کدنویسی.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="productId" class="input-kp w-56">
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" wire:click="openQuestionForm()" class="btn-kp-primary" @disabled(!$productId)>
                        <i class="fas fa-plus"></i>
                        <span>سؤال جدید</span>
                    </button>
                </div>
            </div>

            @if($bundlePlanId)
                <div class="px-5 py-3 bg-kp-green-50 border-b border-slate-200 text-xs text-kp-green-900">
                    <i class="fas fa-circle-info"></i>
                    قوانین انتخاب خودکار به ماژول‌های طرح «بسته اختصاصی» این محصول متصل هستند
                    (طرح #{{ $bundlePlanId }}).
                </div>
            @else
                <div class="px-5 py-3 bg-amber-50 border-b border-amber-200 text-xs text-amber-800">
                    <i class="fas fa-triangle-exclamation"></i>
                    برای این محصول هنوز طرحی با نوع «بسته اختصاصی» تعریف نشده است؛ ابتدا در «طرح‌های قیمت ماژولی» یک طرح با نوع بسته اختصاصی بسازید.
                </div>
            @endif

            <div class="p-4">
                @if($questions->isEmpty())
                    <div class="empty-state-kp">
                        <i class="fas fa-circle-question text-4xl text-slate-300 mb-3"></i>
                        <h3>هیچ سوالی تعریف نشده است</h3>
                        <p>سؤال‌ها را اضافه کنید تا کاربر بتواند بسته اختصاصی خود را بسازد.</p>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach($questions as $question)
                            <div wire:key="q-{{ $question->id }}" class="border border-slate-200 rounded-xl overflow-hidden">
                                <div class="flex items-center justify-between gap-3 p-4 bg-slate-50 border-b border-slate-200">
                                    <div>
                                        <div class="font-bold text-slate-800 flex items-center gap-2">
                                            <span class="badge-kp badge-kp-inactive text-[10px]" dir="ltr">{{ $question->code }}</span>
                                            {{ $question->question }}
                                            @if($question->is_required)
                                                <span class="badge-kp badge-kp-active text-[10px]">الزامی</span>
                                            @endif
                                            @if(! $question->is_active)
                                                <span class="badge-kp badge-kp-inactive text-[10px]">غیرفعال</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-500 mt-1">
                                            نوع: {{ $questionTypes[$question->input_type] ?? $question->input_type }}
                                            · ترتیب: {{ $question->sort_order }}
                                            @if($question->visibility_rules)
                                                · شرط نمایش دارد ({{ count($question->visibilityRuleSet()) }} قانون)
                                            @endif
                                        </div>
                                    </div>
                                    <div class="kp-row-actions">
                                        <button type="button" wire:click="openOptionForm({{ $question->id }})"
                                                class="kp-icon-btn kp-icon-btn--edit" title="افزودن گزینه پاسخ">
                                            <i class="fas fa-reply"></i>
                                        </button>
                                        <button type="button" wire:click="openQuestionForm({{ $question->id }})"
                                                class="kp-icon-btn kp-icon-btn--edit" title="ویرایش سؤال">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <button type="button" wire:click="toggleQuestion({{ $question->id }})"
                                                class="kp-icon-btn kp-icon-btn--toggle" title="{{ $question->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                            <i class="fas fa-{{ $question->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                        </button>
                                        <button type="button" onclick="return confirm('آیا از حذف این سؤال و همه گزینه‌های آن مطمئن هستید؟')"
                                                wire:click="deleteQuestion({{ $question->id }})"
                                                class="kp-icon-btn kp-icon-btn--delete" title="حذف">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="p-3">
                                    @if($question->options->isEmpty())
                                        <p class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-3">
                                            این سؤال گزینه پاسخی ندارد. با دکمه «افزودن گزینه پاسخ» گزینه‌ها را اضافه کنید.
                                        </p>
                                    @else
                                        <div class="kp-table-wrap">
                                            <table class="table-kp">
                                                <thead>
                                                <tr>
                                                    <th class="kp-col-id">#</th>
                                                    <th>برچسب گزینه</th>
                                                    <th style="width: 120px;">مقدار</th>
                                                    <th>قوانین انتخاب خودکار</th>
                                                    <th style="width: 100px;">وضعیت</th>
                                                    <th class="kp-col-actions">عملیات</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @foreach($question->options as $option)
                                                    <tr wire:key="qo-{{ $option->id }}">
                                                        <td class="kp-cell-id">{{ $option->sort_order }}</td>
                                                        <td class="kp-cell-title">
                                                            {{ $option->label }}
                                                            @if($option->description)
                                                                <div class="text-xs text-kp-text-500 font-normal mt-0.5">{{ $option->description }}</div>
                                                            @endif
                                                        </td>
                                                        <td class="kp-cell-muted" dir="ltr">{{ $option->value }}</td>
                                                        <td class="kp-cell-muted">
                                                            @if($option->actions->isEmpty())
                                                                —
                                                            @else
                                                                @foreach($option->actions as $action)
                                                                    <span class="badge-kp badge-kp-{{ $action->action_type === \Packages\Pricing\Models\PricingAnswerAction::TYPE_SELECT_MODULE ? 'active' : 'inactive' }} text-[10px] mr-1 mb-1 inline-block">
                                                                        {{ $action->action_type === \Packages\Pricing\Models\PricingAnswerAction::TYPE_SELECT_MODULE ? 'انتخاب' : 'حذف' }}:
                                                                        {{ $action->targetModule?->name ?? '—' }}
                                                                    </span>
                                                                @endforeach
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <span class="badge-kp {{ $option->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                                                {{ $option->is_active ? 'فعال' : 'غیرفعال' }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="kp-row-actions">
                                                                <button type="button" wire:click="openOptionForm({{ $question->id }}, {{ $option->id }})"
                                                                        class="kp-icon-btn kp-icon-btn--edit" title="ویرایش گزینه">
                                                                    <i class="fas fa-pen"></i>
                                                                </button>
                                                                <button type="button" onclick="return confirm('آیا از حذف این گزینه مطمئن هستید؟')"
                                                                        wire:click="deleteOption({{ $option->id }})"
                                                                        class="kp-icon-btn kp-icon-btn--delete" title="حذف">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($showQuestionForm)
<div class="kp-modal-overlay" wire:click.self="closeQuestionForm">
    <div class="kp-modal" style="max-width: 44rem;">
        <div class="kp-modal-header">
            <h5 class="kp-modal-title">{{ $editingQuestionId ? 'ویرایش سؤال' : 'افزودن سؤال' }}</h5>
            <button type="button" wire:click="closeQuestionForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="saveQuestion" class="space-y-4 p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">کد سؤال (انگلیسی) <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="questionCode" placeholder="مثال: path" dir="ltr" class="input-kp @error('questionCode') field-error @enderror">
                    @error('questionCode') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">نوع سؤال</label>
                    <select wire:model="questionInputType" class="input-kp">
                        @foreach($questionTypes as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 mt-1">«تعداد کاربران» به گزینه «کاربر اضافه» طرح بسته اختصاصی متصل می‌شود.</p>
                </div>
            </div>

            <div>
                <label class="form-label">متن سؤال <span class="text-red-500">*</span></label>
                <input type="text" wire:model="questionText" placeholder="مثال: نوع فعالیت شما چیست؟" class="input-kp @error('questionText') field-error @enderror">
                @error('questionText') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">راهنمای سؤال</label>
                <input type="text" wire:model="questionHelp" class="input-kp">
            </div>

            @if($questionInputType === \Packages\Pricing\Models\PricingQuestion::TYPE_USER_COUNT)
                <div>
                    <label class="form-label">گزینه «کاربر اضافه» طرح بسته اختصاصی</label>
                    <select wire:model="targetOptionId" class="input-kp">
                        <option value="">—</option>
                        @foreach($usersOptions as $usersOption)
                            <option value="{{ $usersOption->id }}">{{ $usersOption->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="rounded-xl border border-slate-200 p-4 bg-slate-50 space-y-3">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div>
                        <div class="font-bold text-slate-800">شرط نمایش سؤال</div>
                        <div class="text-xs text-slate-500 mt-1">سؤال فقط وقتی نمایش داده می‌شود که شرط‌ها برقرار باشند؛ بدون شرط همیشه نمایش داده می‌شود.</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <select wire:model="visibilityMode" class="input-kp w-32 text-sm">
                            <option value="any">کافی است یکی</option>
                            <option value="all">همه شرط‌ها</option>
                        </select>
                        <button type="button" wire:click="addVisibilityRule" class="btn-kp-outline text-xs">
                            <i class="fas fa-plus"></i> شرط جدید
                        </button>
                    </div>
                </div>

                @foreach($visibilityRules as $ruleIndex => $rule)
                    <div wire:key="rule-{{ $ruleIndex }}" class="border border-slate-200 rounded-lg bg-white p-3">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-bold text-slate-600">شرط {{ $ruleIndex + 1 }}</span>
                            <button type="button" wire:click="removeVisibilityRule({{ $ruleIndex }})" class="text-red-500 text-xs">
                                <i class="fas fa-times"></i> حذف
                            </button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="form-label text-xs">اگر پاسخ این سؤال</label>
                                <select wire:model="visibilityRules.{{ $ruleIndex }}.question" class="input-kp">
                                    <option value="">— انتخاب سؤال —</option>
                                    @foreach($questions as $otherQuestion)
                                        @if($otherQuestion->id !== $editingQuestionId)
                                            <option value="{{ $otherQuestion->code }}" @selected($rule['question'] === $otherQuestion->code)>{{ $otherQuestion->question }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label text-xs">مقدار پاسخ</label>
                                <select wire:model="visibilityRules.{{ $ruleIndex }}.values" class="input-kp" multiple size="3">
                                    @foreach($questions as $otherQuestion)
                                        @if($otherQuestion->code === ($rule['question'] ?? '') )
                                            @foreach($otherQuestion->options as $otherOption)
                                                <option value="{{ $otherOption->value }}" @selected(in_array($otherOption->value, (array) ($rule['values'] ?? [])))>{{ $otherOption->label }} ({{ $otherOption->value }})</option>
                                            @endforeach
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label text-xs">وضعیت</label>
                                <select wire:model="visibilityRules.{{ $ruleIndex }}.operator" class="input-kp">
                                    <option value="in">از این موارد باشد</option>
                                    <option value="not_in">از این موارد نباشد</option>
                                </select>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="questionIsRequired" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                    الزامی
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="questionIsActive" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                    فعال
                </label>
                <div class="flex items-center gap-2">
                    <label class="form-label mb-0">ترتیب</label>
                    <input type="number" wire:model="questionSortOrder" min="0" class="input-kp w-24">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="closeQuestionForm" class="btn-kp-ghost">انصراف</button>
                <button type="submit" class="btn-kp-primary">ذخیره</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($showOptionForm)
<div class="kp-modal-overlay" wire:click.self="closeOptionForm">
    <div class="kp-modal" style="max-width: 44rem;">
        <div class="kp-modal-header">
            <h5 class="kp-modal-title">{{ $editingOptionId ? 'ویرایش گزینه پاسخ' : 'افزودن گزینه پاسخ' }}</h5>
            <button type="button" wire:click="closeOptionForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="saveOption" class="space-y-4 p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">برچسب گزینه <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="optionLabel" placeholder="مثال: بازرگانی" class="input-kp @error('optionLabel') field-error @enderror">
                    @error('optionLabel') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">مقدار (انگلیسی) <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="optionValue" placeholder="مثال: trade" dir="ltr" class="input-kp @error('optionValue') field-error @enderror">
                    @error('optionValue') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="form-label">توضیح کوتاه</label>
                <input type="text" wire:model="optionDescription" class="input-kp">
            </div>

            <div class="rounded-xl border border-slate-200 p-4 bg-slate-50 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-slate-800">قوانین انتخاب خودکار سیستم‌ها</div>
                        <div class="text-xs text-slate-500 mt-1">با انتخاب این گزینه، سیستم‌های طرح بسته اختصاصی به‌صورت خودکار انتخاب یا حذف می‌شوند.</div>
                    </div>
                    <button type="button" wire:click="addOptionAction" class="btn-kp-outline text-xs" @disabled(!$bundlePlanId)>
                        <i class="fas fa-plus"></i> قانون جدید
                    </button>
                </div>

                @if(!$bundlePlanId)
                    <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-3">
                        ابتدا طرح «بسته اختصاصی» محصول را در «طرح‌های قیمت ماژولی» تعریف کنید تا ماژول‌ها برای انتخاب در دسترس باشند.
                    </p>
                @endif

                @foreach($optionActions as $actionIndex => $action)
                    <div wire:key="action-{{ $actionIndex }}" class="flex items-center gap-2 bg-white border border-slate-200 rounded-lg p-3">
                        <select wire:model="optionActions.{{ $actionIndex }}.action_type" class="input-kp w-36">
                            @foreach($actionTypes as $actionTypeKey => $actionTypeLabel)
                                <option value="{{ $actionTypeKey }}">{{ $actionTypeLabel }}</option>
                            @endforeach
                        </select>
                        <span class="text-slate-400 text-xs">سیستم:</span>
                        <select wire:model="optionActions.{{ $actionIndex }}.target_module_id" class="input-kp flex-1">
                            <option value="">— انتخاب سیستم —</option>
                            @foreach($bundlePlanModules as $planModule)
                                <option value="{{ $planModule->id }}" @selected((string) $planModule->id === (string) $action['target_module_id'])>{{ $planModule->name }}</option>
                            @endforeach
                        </select>
                        <button type="button" wire:click="removeOptionAction({{ $actionIndex }})" class="text-red-500 text-xs">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="optionIsActive" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                    فعال
                </label>
                <div class="flex items-center gap-2">
                    <label class="form-label mb-0">ترتیب</label>
                    <input type="number" wire:model="optionSortOrder" min="0" class="input-kp w-24">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="closeOptionForm" class="btn-kp-ghost">انصراف</button>
                <button type="submit" class="btn-kp-primary">ذخیره</button>
            </div>
        </form>
    </div>
</div>
@endif
</div>
