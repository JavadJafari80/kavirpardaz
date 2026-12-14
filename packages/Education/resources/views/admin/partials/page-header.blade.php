@php
    $tabs = [
        ['route' => 'admin.education.dashboard', 'active' => request()->routeIs('admin.education.dashboard'), 'label' => 'داشبورد'],
        ['route' => 'admin.education.categories', 'active' => request()->routeIs('admin.education.categories'), 'label' => 'دسته‌بندی‌ها'],
        ['route' => 'admin.education.courses', 'active' => request()->routeIs('admin.education.courses', 'admin.education.courses.structure'), 'label' => 'دوره‌ها'],
        ['route' => 'admin.education.modules', 'active' => request()->routeIs('admin.education.modules'), 'label' => 'ماژول‌ها'],
        ['route' => 'admin.education.videos', 'active' => request()->routeIs('admin.education.videos'), 'label' => 'ویدیوها'],
        ['route' => 'admin.education.access', 'active' => request()->routeIs('admin.education.access'), 'label' => 'دسترسی‌ها'],
        ['route' => 'admin.education.reports', 'active' => request()->routeIs('admin.education.reports'), 'label' => 'گزارش فروش'],
    ];
@endphp
<div class="kp-panel" style="margin-bottom:14px;">
    <div class="kp-page-header" style="border-bottom:none;">
        <div>
            <div class="kp-store-eyebrow"><i class="fas fa-graduation-cap"></i> آموزش‌های ویدیویی</div>
            <h4 class="kp-page-title">{{ $title }}</h4>
            @if (! empty($subtitle))
                <p class="kp-page-subtitle">{{ $subtitle }}</p>
            @endif
        </div>
        @if (! empty($actions))
            <div style="display:flex;flex-wrap:wrap;gap:8px;">{!! $actions !!}</div>
        @endif
    </div>
    <nav class="kp-tabs" aria-label="بخش‌های آموزش">
        @foreach ($tabs as $tab)
            <a href="{{ route($tab['route']) }}" class="{{ $tab['active'] ? 'is-active' : '' }}">{{ $tab['label'] }}</a>
        @endforeach
    </nav>
</div>
@if (session('education_notice'))
    <div class="kp-flash-item success" role="status" style="margin-bottom:12px;">{{ session('education_notice') }}</div>
@endif
@if (session('error'))
    <div class="kp-flash-item error" role="alert" style="margin-bottom:12px;">{{ session('error') }}</div>
@endif
