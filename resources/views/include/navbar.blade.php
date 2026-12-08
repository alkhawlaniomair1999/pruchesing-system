<header class="app-topbar">
    <div class="topbar-right">
        <button type="button" class="toggle-btn" id="toggleBtn" aria-label="تبديل القائمة الجانبية" title="إظهار / إخفاء القائمة">
            <i class="fa-solid fa-bars-staggered"></i>
        </button>

        <a href="{{ url('dashboard') }}" class="topbar-brand">
            @if (!empty($appSettings?->logo))
                <img src="{{ asset($appSettings->logo) }}" alt="الشعار" class="topbar-brand-logo">
            @else
                <span class="topbar-brand-icon"><i class="fa-solid fa-building-columns"></i></span>
            @endif
            <span class="topbar-brand-name">{{ $appSettings->company_name ?? 'نظام المحاسبة' }}</span>
        </a>

        <span class="topbar-page-pill">
            <i class="fa-solid fa-angle-left"></i>
            <span>@yield('page')</span>
        </span>
    </div>

    <div class="topbar-left">
        <a href="{{ url('details') }}" class="topbar-quick-link" title="التسجيل اليومي">
            <i class="fa-solid fa-calendar-check"></i>
            <span>التسجيل اليومي</span>
        </a>
        <a href="{{ url('reports') }}" class="topbar-quick-link" title="مركز التقارير">
            <i class="fa-solid fa-chart-pie"></i>
            <span>التقارير</span>
        </a>

        <span class="topbar-user-pill" title="المستخدم الحالي">
            <i class="fa-solid fa-circle-user"></i>
            <span>{{ Auth::user()->name ?? 'المستخدم' }}</span>
        </span>

        <a href="{{ url('logout') }}" class="toggle-btn2" title="تسجيل الخروج">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>خروج</span>
        </a>
    </div>
</header>
