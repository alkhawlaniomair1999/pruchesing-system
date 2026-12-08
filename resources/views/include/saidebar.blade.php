<div class="sidebar" id="sidebar">
    <h3>القائمة الجانبية</h3>

    {{-- بطاقة المستخدم العصرية --}}
    <div class="sidebar-user-card">
        <div class="sidebar-user-avatar">
            <i class="fa-solid fa-user-shield"></i>
            <span class="sidebar-status-dot" title="متصل"></span>
        </div>
        <div class="sidebar-user-info">
            <span class="sidebar-user-greeting">{{ $appSettings->company_name ?? 'نظام المشتريات والمحاسبة' }}</span>
            <strong class="sidebar-user-name">{{ Auth::user()->name ?? 'المستخدم' }}</strong>
        </div>
    </div>

    {{-- بحث سريع في القائمة الجانبية --}}
    <div class="sidebar-search-box">
        <i class="fa-solid fa-magnifying-glass sidebar-search-icon"></i>
        <input type="text" id="sidebarQuickSearch" placeholder="بحث سريع في القائمة..." oninput="filterSidebarMenu(this.value)">
    </div>

    <div class="sidebar-nav-container" id="sidebarNavContainer">
        {{-- الرئيسية --}}
        <div class="sidebar-group sidebar-home-group">
            <ul class="sidebar-group-list">
                <li>
                    <a href="{{ url('dashboard') }}" class="{{ request()->is('dashboard*') ? 'active' : '' }}">
                        <span class="nav-icon icon-blue"><i class="fa-solid fa-gauge-high"></i></span>
                        <span class="nav-text">الرئيسية / لوحة التحكم</span>
                    </a>
                </li>
            </ul>
        </div>

        {{-- المجموعة 1: العمليات اليومية والمبيعات --}}
        <div class="sidebar-group">
            <button type="button" class="sidebar-group-header" onclick="toggleSidebarGroup(this)">
                <span><i class="fa-solid fa-bolt"></i> العمليات اليومية</span>
                <i class="fa-solid fa-chevron-down group-arrow"></i>
            </button>
            <ul class="sidebar-group-list">
                <li>
                    <a href="{{ url('details') }}" class="{{ request()->is('details*') ? 'active' : '' }}">
                        <span class="nav-icon icon-blue"><i class="fa-solid fa-calendar-check"></i></span>
                        <span class="nav-text">التسجيل اليومي</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('purchase-returns.index') }}" class="{{ request()->is('purchase-returns*') ? 'active' : '' }}">
                        <span class="nav-icon icon-red"><i class="fa-solid fa-rotate-left"></i></span>
                        <span class="nav-text">مرتجع المشتريات</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('casher_proc') }}" class="{{ request()->is('casher_proc*') ? 'active' : '' }}">
                        <span class="nav-icon icon-emerald"><i class="fa-solid fa-cash-register"></i></span>
                        <span class="nav-text">عمليات الكاشير</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('invoices') }}" class="{{ request()->is('invoices*') ? 'active' : '' }}">
                        <span class="nav-icon icon-indigo"><i class="fa-solid fa-file-invoice-dollar"></i></span>
                        <span class="nav-text">فاتورة ضريبية</span>
                    </a>
                </li>
            </ul>
        </div>

        {{-- المجموعة 2: الموردون والسندات المالية --}}
        <div class="sidebar-group">
            <button type="button" class="sidebar-group-header" onclick="toggleSidebarGroup(this)">
                <span><i class="fa-solid fa-coins"></i> الموردون والمالية</span>
                <i class="fa-solid fa-chevron-down group-arrow"></i>
            </button>
            <ul class="sidebar-group-list">
                <li>
                    <a href="{{ url('supplier') }}" class="{{ request()->is('supplier*') ? 'active' : '' }}">
                        <span class="nav-icon icon-amber"><i class="fa-solid fa-truck"></i></span>
                        <span class="nav-text">التوريد</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('pay') }}" class="{{ request()->is('pay*') ? 'active' : '' }}">
                        <span class="nav-icon icon-blue"><i class="fa-solid fa-hand-holding-dollar"></i></span>
                        <span class="nav-text">قيد تسديد</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('settlement-discounts.index') }}" class="{{ request()->is('settlement-discounts*') ? 'active' : '' }}">
                        <span class="nav-icon icon-emerald"><i class="fa-solid fa-percent"></i></span>
                        <span class="nav-text">خصم سداد</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('receipt') }}" class="{{ request()->is('receipt*') ? 'active' : '' }}">
                        <span class="nav-icon icon-teal"><i class="fas fa-file-invoice-dollar"></i></span>
                        <span class="nav-text">سند قبض</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('account-transfers') }}" class="{{ request()->is('account-transfers*') ? 'active' : '' }}">
                        <span class="nav-icon icon-purple"><i class="fa-solid fa-right-left"></i></span>
                        <span class="nav-text">تحويل بين الحسابات</span>
                    </a>
                </li>
            </ul>
        </div>

        {{-- المجموعة 3: المخزون والتقارير --}}
        <div class="sidebar-group">
            <button type="button" class="sidebar-group-header" onclick="toggleSidebarGroup(this)">
                <span><i class="fa-solid fa-chart-pie"></i> المخزون والتقارير</span>
                <i class="fa-solid fa-chevron-down group-arrow"></i>
            </button>
            <ul class="sidebar-group-list">
                <li>
                    <a href="{{ url('inventory') }}" class="{{ request()->is('inventory*') ? 'active' : '' }}">
                        <span class="nav-icon icon-amber"><i class="fas fa-box"></i></span>
                        <span class="nav-text">المخزون</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('reports') }}" class="{{ request()->is('reports*') ? 'active' : '' }}">
                        <span class="nav-icon icon-indigo"><i class="fa fa-chart-bar"></i></span>
                        <span class="nav-text">مركز التقارير</span>
                    </a>
                </li>
            </ul>
        </div>

        {{-- المجموعة 4: شؤون الموظفين --}}
        <div class="sidebar-group">
            <button type="button" class="sidebar-group-header" onclick="toggleSidebarGroup(this)">
                <span><i class="fa-solid fa-user-group"></i> شؤون الموظفين</span>
                <i class="fa-solid fa-chevron-down group-arrow"></i>
            </button>
            <ul class="sidebar-group-list">
                <li>
                    <a href="{{ url('emps') }}" class="{{ request()->is('emps*') ? 'active' : '' }}">
                        <span class="nav-icon icon-blue"><i class="fas fa-users"></i></span>
                        <span class="nav-text">الموظفين</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('emp_vacations.index') }}" class="{{ request()->is('emp-vacations*') ? 'active' : '' }}">
                        <span class="nav-icon icon-teal"><i class="fa-solid fa-plane-departure"></i></span>
                        <span class="nav-text">إجازات الموظفين</span>
                    </a>
                </li>
            </ul>
        </div>

        {{-- المجموعة 5: التهيئة وإدارة النظام --}}
        <div class="sidebar-group">
            <button type="button" class="sidebar-group-header" onclick="toggleSidebarGroup(this)">
                <span><i class="fa-solid fa-gears"></i> التهيئة والنظام</span>
                <i class="fa-solid fa-chevron-down group-arrow"></i>
            </button>
            <ul class="sidebar-group-list">
                <li>
                    <a href="{{ url('init') }}" class="{{ request()->is('init*') ? 'active' : '' }}">
                        <span class="nav-icon icon-slate"><i class="fa-solid fa-gear"></i></span>
                        <span class="nav-text">التهيئة</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('settings') }}" class="{{ request()->is('settings*') ? 'active' : '' }}">
                        <span class="nav-icon icon-purple"><i class="fa-solid fa-sliders"></i></span>
                        <span class="nav-text">التهيئة العامة</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('users') }}" class="{{ request()->is('users*') ? 'active' : '' }}">
                        <span class="nav-icon icon-indigo"><i class="fa-solid fa-circle-user"></i></span>
                        <span class="nav-text">المستخدمين</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('database.backup.index') }}" class="{{ request()->is('database-backup*') ? 'active' : '' }}">
                        <span class="nav-icon icon-emerald"><i class="fa-solid fa-database"></i></span>
                        <span class="nav-text">النسخ الاحتياطي</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>

<script>
    function toggleSidebarGroup(btn) {
        const group = btn.closest('.sidebar-group');
        if (!group) return;
        group.classList.toggle('group-collapsed');
    }

    function filterSidebarMenu(query) {
        const term = (query || '').trim().toLowerCase();
        const groups = document.querySelectorAll('#sidebarNavContainer .sidebar-group');

        groups.forEach(group => {
            const items = group.querySelectorAll('.sidebar-group-list li');
            let visibleCount = 0;

            items.forEach(li => {
                const text = (li.textContent || '').toLowerCase();
                if (term === '' || text.includes(term)) {
                    li.style.display = '';
                    visibleCount++;
                } else {
                    li.style.display = 'none';
                }
            });

            if (term !== '') {
                group.style.display = visibleCount > 0 ? '' : 'none';
                if (visibleCount > 0) {
                    group.classList.remove('group-collapsed');
                }
            } else {
                group.style.display = '';
            }
        });
    }
</script>
