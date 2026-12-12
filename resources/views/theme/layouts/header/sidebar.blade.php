<div id="app-wrapper" class="modern-admin">
    <header class="main-header">
        <div class="header-brand">
            <a href="index.html" class="logo-wrap">
                <img src="{{ asset('img/logo/logo11.png') }}" alt="logo" style="width: 130px">
            </a>
            <button type="button" class="action-btn toggle-sidebar" id="desktop-trigger" aria-label="Toggle Sidebar">
                <i class="fas fa-bars-staggered"></i>
            </button>
        </div>

        <div class="header-actions">
            <button type="button" class="action-btn toggle-sidebar-mobile" id="mobile-trigger">
                <i class="fa-regular fa-bars"></i>
            </button>

            <div class="profile-dropdown" id="user-dropdown">
                <button class="dropdown-toggle-btn">
                    <img src="{{ asset('admin/img/figure/admin.jpg') }}" alt="User Avatar" class="user-avatar">
                    <div class="user-meta">
                        <span class="user-name">{{ Auth::user()->name }}</span>
                        <span class="user-role">{{ Auth::user()->getAllRoles()->toArray()[0]['role_name'] }}</span>
                    </div>
                    <i class="fas fa-chevron-down text-12"></i>
                </button>
                <div class="dropdown-card">
                    <div class="dropdown-header">
                        <strong>{{ Auth::user()->name }}</strong>
                    </div>
                    <ul class="dropdown-links">
                        <li><a href="#"><i class="fa-regular fa-circle-user"></i> پروفایل من</a></li>
                        <li>
                            <form id="logout-form" data-kp-logout action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" style="background:none;border:none;padding:0;font:inherit;cursor:pointer;color:inherit;display:inline-flex;align-items:center;gap:.5rem;">
                                    <i class="fa-regular fa-arrow-right-from-bracket"></i> خروج از حساب
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </header>

    <div class="app-container">
        <aside class="sidebar-wrapper" id="sidebar">
            <nav class="sidebar-nav">
                <ul class="menu-root">
                    @foreach($AdminSections as $index => $mainSection)
                        @php
                            $subSections = $mainSection->toArray()['sub_sections'];

                            // بررسی فعال بودن منوی اصلی (بر اساس زیرمنوها)
                            $isMainActive = false;
                            foreach($subSections as $sub) {
                                $link = trim($sub['link'], '/');
                                if(str_contains($link, 'users') && $activeMenu == 'users') {
                                    $isMainActive = true;
                                } elseif(str_contains($link, 'dashboard') && $activeMenu == 'dashboard') {
                                    $isMainActive = true;
                                } elseif(str_contains($link, 'roles') && ($activeMenu == 'roles' || $activeMenu == 'access-control')) {
                                    $isMainActive = true;
                                }
                            }
                        @endphp

                        <li class="menu-item has-children {{ $isMainActive ? 'active expanded' : '' }}">
                            <a href="#" class="menu-link">
                                <span class="link-icon"><i class="{{ $mainSection->icon }}"></i></span>
                                <span class="link-text">{{ $mainSection->name }}</span>
                                <span class="chevron-icon"><i class="fas fa-chevron-down"></i></span>
                            </a>
                            <ul class="menu-sub {{ $isMainActive ? 'show' : '' }}">
                                @foreach($subSections as $subSection)
                                    @php
                                        $link = trim($subSection['link'], '/');
                                        $isActive = false;

                                        if(str_contains($link, 'dashboard') && $activeMenu == 'dashboard') {
                                            $isActive = true;
                                        } elseif(str_contains($link, 'users') && $activeMenu == 'users') {
                                            $isActive = true;
                                        } elseif($link == 'admin/roles/access-control' && $activeMenu == 'access-control') {
                                            $isActive = true;
                                        } elseif(str_contains($link, 'roles') && $activeMenu == 'roles' && !str_contains($link, 'access-control')) {
                                            $isActive = true;
                                        }
                                    @endphp
                                    <li class="{{ $isActive ? 'active' : '' }}">
                                        <a href="{{ url($subSection['link']) }}" class="sub-link">
                                            <span class="sub-link-dot"></span>
                                            <span class="link-text">{{ $subSection['name'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </aside>

        <main class="main-viewport">
        </main>
    </div>
</div>