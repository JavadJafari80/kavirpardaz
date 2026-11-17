@extends('theme.layouts.guest')

@section('title', '403 | عدم دسترسی')

@section('guest_nav')
    <a href="{{ route('home') }}" class="kpa-btn kpa-btn--ghost kpa-btn--sm">
        <i class="fas fa-arrow-right"></i> بازگشت به سایت
    </a>
@endsection

@section('content')
    <div class="kpa-error-wrap">
        <div class="kpa-error-card">
            <span class="kpa-error-icon"><i class="fas fa-shield-halved"></i></span>
            <div class="kpa-error-code">403</div>
            <h2>دسترسی غیرمجاز</h2>
            <p>
                {{ session('error') ?? 'شما مجوز دسترسی به این صفحه را ندارید.' }}
            </p>
            <div class="kpa-error-actions">
                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="kpa-btn kpa-btn--ghost">
                            <i class="fas fa-gauge-high"></i> داشبورد
                        </a>
                    @endif
                @endauth
                <a href="{{ route('login') }}" class="kpa-btn kpa-btn--primary">
                    <i class="fas fa-right-to-bracket"></i> ورود
                </a>
            </div>
        </div>
    </div>
@endsection
