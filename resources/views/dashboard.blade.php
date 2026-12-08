@extends('include.app')

@section('title')
    لوحة التحكم الرئيسية
@endsection

@section('page')
    لوحة التحكم الرئيسية
@endsection

@section('main')
    <div class="dash-wrapper">
        {{-- الترويسة الترحيبية وإجراءات البدء السريع --}}
        <div class="dash-hero">
            <div class="dash-hero-main">
                @if (!empty($appSettings?->logo))
                    <img src="{{ asset($appSettings->logo) }}" alt="الشعار" class="dash-hero-logo">
                @else
                    <div class="dash-hero-icon-fallback">
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                @endif
                <div class="dash-hero-text">
                    <h1>مرحباً بك، {{ Auth::user()->name }}</h1>
                    <p>{{ $appSettings->company_name ?? 'نظام إدارة المشتريات والمحاسبة' }} — ملخص الأداء المالي والوصول السريع</p>
                </div>
            </div>

            <div class="dash-hero-meta">
                <div class="dash-date-badge">
                    <i class="fa-solid fa-calendar-day"></i>
                    <span>بيانات اليوم السابق الافتراضية: {{ $yesterday }}</span>
                </div>
                <div class="dash-hero-actions">
                    <a href="{{ route('details.index') }}" class="dash-cta-btn cta-primary">
                        <i class="fa-solid fa-plus"></i> تسجيل يومي
                    </a>
                    <a href="{{ route('casher_proc.index') }}" class="dash-cta-btn">
                        <i class="fa-solid fa-cash-register"></i> عملية كاشير
                    </a>
                    <a href="{{ route('reports.index') }}" class="dash-cta-btn">
                        <i class="fa-solid fa-chart-pie"></i> مركز التقارير
                    </a>
                </div>
            </div>
        </div>

        {{-- مؤشرات الأداء المالي الرئيسية (KPIs) --}}
        <div class="dash-kpi-grid">
            <a href="{{ route('reports.accounts_movement') }}" class="dash-kpi-card">
                <div class="dash-kpi-top">
                    <span class="dash-kpi-label">إجمالي الصناديق والبنوك ({{ $accountsCount }} حساب)</span>
                    <span class="dash-kpi-icon icon-blue"><i class="fa-solid fa-vault"></i></span>
                </div>
                <div class="dash-kpi-value">{{ number_format($totalCashBankBalance, 2) }} <small style="font-size:13px;font-weight:600;color:#64748b;">ر.س</small></div>
                <div class="dash-kpi-sub">
                    <span>الصناديق: <strong>{{ number_format($boxesBalance, 2) }}</strong></span>
                    <span>البنوك: <strong>{{ number_format($banksBalance, 2) }}</strong></span>
                </div>
            </a>

            <a href="{{ route('reports.suppliers_balances') }}" class="dash-kpi-card">
                <div class="dash-kpi-top">
                    <span class="dash-kpi-label">أرصدة الموردين</span>
                    <span class="dash-kpi-icon icon-amber"><i class="fa-solid fa-truck-field"></i></span>
                </div>
                <div class="dash-kpi-value">{{ number_format($suppliersNetBalance, 2) }} <small style="font-size:13px;font-weight:600;color:#64748b;">ر.س</small></div>
                <div class="dash-kpi-sub">
                    <span>موردون بأرصدة نشطة: <strong>{{ $activeSuppliersCount }}</strong></span>
                    <span>عرض التقرير التجميعي <i class="fa-solid fa-arrow-left"></i></span>
                </div>
            </a>

            <a href="{{ route('details.index') }}" class="dash-kpi-card">
                <div class="dash-kpi-top">
                    <span class="dash-kpi-label">مشتريات الشهر الحالي</span>
                    <span class="dash-kpi-icon icon-indigo"><i class="fa-solid fa-cart-shopping"></i></span>
                </div>
                <div class="dash-kpi-value">{{ number_format($monthPurchasesTotal, 2) }} <small style="font-size:13px;font-weight:600;color:#64748b;">ر.س</small></div>
                <div class="dash-kpi-sub">
                    <span>اليوم السابق: <strong>{{ number_format($yesterdayPurchasesTotal, 2) }}</strong></span>
                    <span>الأصناف المسجلة: <strong>{{ $itemsCount }}</strong></span>
                </div>
            </a>

            <a href="{{ route('casher_proc.index') }}" class="dash-kpi-card">
                <div class="dash-kpi-top">
                    <span class="dash-kpi-label">مبيعات الكواشير (اليوم السابق)</span>
                    <span class="dash-kpi-icon icon-emerald"><i class="fa-solid fa-cash-register"></i></span>
                </div>
                <div class="dash-kpi-value">{{ number_format($yesterdayCashierSales, 2) }} <small style="font-size:13px;font-weight:600;color:#64748b;">ر.س</small></div>
                <div class="dash-kpi-sub">
                    <span>مبيعات الشهر: <strong>{{ number_format($monthCashierSales, 2) }}</strong></span>
                    <span>الموظفون: <strong>{{ $employeesCount }}</strong></span>
                </div>
            </a>
        </div>

        {{-- أقسام النظام السريعة --}}
        <h2 class="section-heading">أقسام النظام</h2>
        <div class="dash-modules-grid">
            <a href="{{ route('details.index') }}" class="dash-module-card">
                <span class="dash-module-icon icon-blue"><i class="fa-solid fa-calendar-check"></i></span>
                <div class="dash-module-info">
                    <strong>التسجيل اليومي</strong>
                    <span>فواتير المشتريات والمصروفات</span>
                </div>
            </a>

            <a href="{{ route('casher_proc.index') }}" class="dash-module-card">
                <span class="dash-module-icon icon-emerald"><i class="fa-solid fa-cash-register"></i></span>
                <div class="dash-module-info">
                    <strong>عمليات الكاشير</strong>
                    <span>إغلاق الكاشير والشبكة والكاش</span>
                </div>
            </a>

            <a href="{{ route('inventory.index') }}" class="dash-module-card">
                <span class="dash-module-icon icon-amber"><i class="fas fa-box"></i></span>
                <div class="dash-module-info">
                    <strong>المخزون</strong>
                    <span>جرد وإدخال كميات آخر المدة</span>
                </div>
            </a>

            <a href="{{ route('reports.index') }}" class="dash-module-card">
                <span class="dash-module-icon icon-purple"><i class="fa fa-chart-bar"></i></span>
                <div class="dash-module-info">
                    <strong>مركز التقارير</strong>
                    <span>قائمة الدخل والضريبة والأرصدة</span>
                </div>
            </a>

            <a href="{{ route('supplier.index') }}" class="dash-module-card">
                <span class="dash-module-icon icon-teal"><i class="fa-solid fa-truck"></i></span>
                <div class="dash-module-info">
                    <strong>التوريد</strong>
                    <span>عمليات التوريد النقدي والآجل</span>
                </div>
            </a>

            <a href="{{ route('pay.index') }}" class="dash-module-card">
                <span class="dash-module-icon icon-red"><i class="fa-solid fa-hand-holding-dollar"></i></span>
                <div class="dash-module-info">
                    <strong>قيد تسديد</strong>
                    <span>سداد الموردين وخصم السداد</span>
                </div>
            </a>

            <a href="{{ route('account_transfer.index') }}" class="dash-module-card">
                <span class="dash-module-icon icon-indigo"><i class="fa-solid fa-right-left"></i></span>
                <div class="dash-module-info">
                    <strong>تحويل بين الحسابات</strong>
                    <span>حركة الصناديق والحسابات البنكية</span>
                </div>
            </a>

            <a href="{{ route('init.index') }}" class="dash-module-card">
                <span class="dash-module-icon icon-slate"><i class="fa-solid fa-gear"></i></span>
                <div class="dash-module-info">
                    <strong>التهيئة</strong>
                    <span>الأصناف، الموردين، الفروع والحسابات</span>
                </div>
            </a>

            <a href="{{ route('emps.index') }}" class="dash-module-card">
                <span class="dash-module-icon icon-blue"><i class="fas fa-users"></i></span>
                <div class="dash-module-info">
                    <strong>الموظفين والإجازات</strong>
                    <span>الرواتب والسلف ومستحقات الإجازة</span>
                </div>
            </a>

            <a href="{{ route('database.backup.index') }}" class="dash-module-card">
                <span class="dash-module-icon icon-emerald"><i class="fa-solid fa-database"></i></span>
                <div class="dash-module-info">
                    <strong>النسخ الاحتياطي</strong>
                    <span>تصدير واستيراد قاعدة البيانات</span>
                </div>
            </a>
        </div>

        {{-- أحدث العمليات اليومية المسجلة --}}
        <div class="dash-recent-card">
            <div class="dash-recent-header">
                <h3><i class="fa-solid fa-clock-rotate-left" style="color: var(--primary);"></i> أحدث العمليات اليومية المسجلة</h3>
                <a href="{{ route('details.index') }}" class="btn btn-primary" style="padding: 6px 14px; font-size: 12.5px;">
                    عرض الكل <i class="fa-solid fa-arrow-left"></i>
                </a>
            </div>
            <div class="tables-container" style="border: none; box-shadow: none; margin-bottom: 0;">
                <table>
                    <thead>
                        <tr>
                            <th>التاريخ</th>
                            <th>الصنف</th>
                            <th>البيان</th>
                            <th>الفرع</th>
                            <th>طريقة الدفع</th>
                            <th>الحساب / المورد</th>
                            <th>المبلغ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentOperations as $op)
                            @php
                                $isCash = $op->payment_method === 'cash';
                                $accountLabel = $isCash
                                    ? ($op->account_id == 0 ? \App\Models\details::CASHIER_ACCOUNT_NAME : ($op->cashAccount->account ?? '-'))
                                    : ($op->creditSupplier->supplier ?? '-');
                            @endphp
                            <tr>
                                <td>{{ $op->date }}</td>
                                <td style="font-weight: 700;">{{ $op->item->item ?? '-' }}</td>
                                <td>{{ $op->detail }}</td>
                                <td>{{ $op->branch->branch ?? '-' }}</td>
                                <td>
                                    @if ($isCash)
                                        <span class="badge-soft badge-soft-green">نقداً</span>
                                    @else
                                        <span class="badge-soft badge-soft-amber">آجل</span>
                                    @endif
                                </td>
                                <td>{{ $accountLabel }}</td>
                                <td style="font-weight: 800; color: var(--primary-darker);">{{ number_format((float) $op->total, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 24px; color: var(--text-muted);">
                                    لا توجد عمليات يومية مسجلة حتى الآن.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
