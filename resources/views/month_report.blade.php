@extends('include.app')
@section('title')
    التقارير
@endsection

@section('page')
    التقارير المالية والإدارية
@endsection

@section('main')
    <style>
        .reports-wrapper {
            max-width: 1100px;
            margin: 0 auto;
        }

        .reports-top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            background: #ffffff;
            padding: 14px 20px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            margin-bottom: 18px;
        }

        .reports-top-bar h2 {
            margin: 0;
            font-size: 19px;
            color: #1e3a8a;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .reports-top-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .reports-search-input {
            min-width: 250px;
            padding: 8px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
        }

        .reports-category-title {
            font-size: 14px;
            font-weight: 700;
            color: #475569;
            margin: 18px 4px 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .reports-accordion {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .report-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            position: relative;
        }

        .report-card:hover {
            border-color: #93c5fd;
        }

        .report-card.active {
            border-color: #2563eb;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.1);
            z-index: 10;
        }

        .report-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 13px 18px;
            cursor: pointer;
            user-select: none;
            border-radius: 10px;
            transition: background-color 0.2s ease;
        }

        .report-card-header:hover {
            background-color: #f8fafc;
        }

        .report-card.active .report-card-header {
            background-color: #eff6ff;
            border-bottom: 1px solid #dbeafe;
            border-radius: 10px 10px 0 0;
        }

        .report-card-title-group {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .report-icon-box {
            width: 38px;
            height: 38px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            flex-shrink: 0;
        }

        .icon-blue { background: #dbeafe; color: #1d4ed8; }
        .icon-green { background: #dcfce7; color: #15803d; }
        .icon-purple { background: #f3e8ff; color: #7e22ce; }
        .icon-amber { background: #fef3c7; color: #b45309; }
        .icon-teal { background: #ccfbf1; color: #0f766e; }
        .icon-rose { background: #ffe4e6; color: #be123c; }

        .report-card-title {
            font-size: 15.5px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }

        .report-card-subtitle {
            font-size: 12.5px;
            color: #64748b;
            margin: 2px 0 0 0;
        }

        .report-card-chevron {
            color: #64748b;
            font-size: 14px;
            transition: transform 0.25s ease, color 0.2s ease;
        }

        .report-card.active .report-card-chevron {
            transform: rotate(180deg);
            color: #2563eb;
        }

        .report-card-body {
            display: none;
            padding: 18px 20px;
            background: #ffffff;
            border-radius: 0 0 10px 10px;
            overflow: visible;
        }

        .report-card.active .report-card-body {
            display: block;
        }

        .report-form-grid {
            display: flex;
            align-items: flex-end;
            gap: 14px;
            flex-wrap: wrap;
        }

        .report-field {
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 150px;
        }

        .report-field label {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin: 0;
        }

        .report-submit-btn {
            padding: 9px 20px;
            height: 40px;
            font-size: 14px;
            font-weight: 700;
            border-radius: 6px;
        }
    </style>

    <div class="reports-wrapper">
        <div class="reports-top-bar">
            <h2>
                <i class="fa-solid fa-chart-pie"></i>
                مركز التقارير المالية والإدارية
            </h2>
            <div class="reports-top-controls">
                <input type="text" id="reportsSearchInput" class="reports-search-input"
                    placeholder="🔍 ابحث عن اسم التقرير..." oninput="filterReportCards(this.value)">
                <button type="button" onclick="toggleAllReports()" id="toggleAllReportsBtn"
                    style="background-color: #64748b; padding: 8px 14px; font-size: 13px;">
                    <i class="fa-solid fa-angles-down"></i> فتح الكل
                </button>
            </div>
        </div>

        <div class="reports-accordion" id="reportsAccordion">

            {{-- 1. تقارير قوائم الدخل والمقارنات --}}
            <div class="reports-category-title">
                <i class="fa-solid fa-sack-dollar"></i> قوائم الدخل والمقارنات الشهرية
            </div>

            <!-- تقرير قائمة الدخل التفصيلية (الأرباح والخسائر) -->
            <div class="report-card" data-title="تقرير قائمة الدخل التفصيلية الأرباح والخسائر">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-purple"><i class="fa-solid fa-chart-line"></i></span>
                        <div>
                            <h3 class="report-card-title">تقرير قائمة الدخل التفصيلية (الأرباح والخسائر)</h3>
                            <p class="report-card-subtitle">عرض تفصيلي للمبيعات وتكلفة كل صنف داخل الأقسام والمصروفات العمومية وصافي الربح</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.income_statement') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field">
                                <label for="inc_date_from">من تاريخ:</label>
                                <input type="date" name="date_from" id="inc_date_from" value="{{ date('Y-m-01') }}" required>
                            </div>
                            <div class="report-field">
                                <label for="inc_date_to">إلى تاريخ:</label>
                                <input type="date" name="date_to" id="inc_date_to" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="report-field" style="min-width: 200px;">
                                <label for="inc_other_revenue">إيرادات أخرى (اختياري):</label>
                                <input type="number" step="0.01" min="0" name="other_revenue" id="inc_other_revenue" value="0" placeholder="0.00">
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-chart-line"></i> عرض قائمة الدخل التفصيلية
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- تقرير قائمة الدخل التجميعية حسب القسم -->
            <div class="report-card" data-title="تقرير قائمة الدخل التجميعية حسب القسم">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-teal"><i class="fa-solid fa-layer-group"></i></span>
                        <div>
                            <h3 class="report-card-title">تقرير قائمة الدخل التجميعية حسب القسم</h3>
                            <p class="report-card-subtitle">ملخص تكلفة المبيعات والمنصرف مجمعة لكل قسم مع مجمل وصافي الربح والنسب المئوية</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.income_statement_summary') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field">
                                <label for="inc_sum_date_from">من تاريخ:</label>
                                <input type="date" name="date_from" id="inc_sum_date_from" value="{{ date('Y-m-01') }}" required>
                            </div>
                            <div class="report-field">
                                <label for="inc_sum_date_to">إلى تاريخ:</label>
                                <input type="date" name="date_to" id="inc_sum_date_to" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="report-field" style="min-width: 200px;">
                                <label for="inc_sum_other_revenue">إيرادات أخرى (اختياري):</label>
                                <input type="number" step="0.01" min="0" name="other_revenue" id="inc_sum_other_revenue" value="0" placeholder="0.00">
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-layer-group"></i> عرض قائمة الدخل حسب القسم
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- تقرير ملخص قائمة الدخل المختصرة (الإجمالية وتقسيم الأرباح) -->
            <div class="report-card" data-title="تقرير ملخص قائمة الدخل المختصرة الاجمالية تقسيم الربح الضيافة">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-blue"><i class="fa-solid fa-compress"></i></span>
                        <div>
                            <h3 class="report-card-title">تقرير ملخص قائمة الدخل المختصرة (الإجمالية وتقسيم الربح)</h3>
                            <p class="report-card-subtitle">ملخص الإيرادات والتكلفة ومجمل وصافي الربح مع جدول تقسيم الأرباح والصافي بعد خصم الضيافة</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.income_statement_brief') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field">
                                <label for="inc_brief_date_from">من تاريخ:</label>
                                <input type="date" name="date_from" id="inc_brief_date_from" value="{{ date('Y-m-01') }}" required>
                            </div>
                            <div class="report-field">
                                <label for="inc_brief_date_to">إلى تاريخ:</label>
                                <input type="date" name="date_to" id="inc_brief_date_to" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="report-field" style="min-width: 200px;">
                                <label for="inc_brief_other_revenue">إيرادات أخرى (اختياري):</label>
                                <input type="number" step="0.01" min="0" name="other_revenue" id="inc_brief_other_revenue" value="0" placeholder="0.00">
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-compress"></i> عرض ملخص قائمة الدخل
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- تقرير المقارنة بين شهرين -->
            <div class="report-card" data-title="تقرير المقارنة بين شهرين">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-amber"><i class="fa-solid fa-scale-balanced"></i></span>
                        <div>
                            <h3 class="report-card-title">تقرير المقارنة بين شهرين</h3>
                            <p class="report-card-subtitle">مقارنة شاملة للمبيعات والمشتريات والمنصرف بين شهرين مع الفروقات ونسب التغير</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.monthly_comparison') }}" method="post">
                        @csrf
                        @php $prevDate = now()->subMonth(); @endphp
                        <div class="report-form-grid">
                            <div class="report-field">
                                <label for="comp_month1">الشهر الأول:</label>
                                <select name="month1" id="comp_month1">
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}" {{ $m == $prevDate->month ? 'selected' : '' }}>{{ $m }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="comp_year1">سنة الشهر الأول:</label>
                                <select name="year1" id="comp_year1">
                                    @for ($y = 2023; $y <= now()->year; $y++)
                                        <option value="{{ $y }}" {{ $y == $prevDate->year ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="comp_month2">الشهر الثاني:</label>
                                <select name="month2" id="comp_month2">
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="comp_year2">سنة الشهر الثاني:</label>
                                <select name="year2" id="comp_year2">
                                    @for ($y = 2023; $y <= now()->year; $y++)
                                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="comp_branch_id">الفرع:</label>
                                <select name="branch_id" id="comp_branch_id">
                                    <option value="">جميع الفروع</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->branch }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-balance-scale"></i> عرض تقرير المقارنة
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- 2. تقارير التسجيل اليومي والمشتريات والمخزون --}}
            <div class="reports-category-title">
                <i class="fa-solid fa-boxes-stacked"></i> تقارير المشتريات والتسجيل اليومي والمخزون
            </div>

            <!-- التقرير التفصيلي للتسجيل اليومي -->
            <div class="report-card" data-title="التقرير التفصيلي للتسجيل اليومي">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-blue"><i class="fa-solid fa-list-check"></i></span>
                        <div>
                            <h3 class="report-card-title">التقرير التفصيلي للتسجيل اليومي</h3>
                            <p class="report-card-subtitle">عرض كافة قيود وفواتير التسجيل اليومي بالتفصيل مع الكمية والوحدة وسعر الوحدة قبل الضريبة</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.details_report') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field">
                                <label for="det_date_from">من تاريخ:</label>
                                <input type="date" name="date_from" id="det_date_from" value="{{ date('Y-m-01') }}" required>
                            </div>
                            <div class="report-field">
                                <label for="det_date_to">إلى تاريخ:</label>
                                <input type="date" name="date_to" id="det_date_to" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="report-field">
                                <label for="det_branch_id">الفرع:</label>
                                <select name="branch_id" id="det_branch_id">
                                    <option value="">جميع الفروع</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->branch }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="det_department_id">القسم:</label>
                                <select name="department_id" id="det_department_id">
                                    <option value="">جميع الأقسام</option>
                                    @if (isset($departments))
                                        @foreach ($departments as $dept)
                                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="det_payment_method">طريقة الدفع:</label>
                                <select name="payment_method" id="det_payment_method">
                                    <option value="">الكل</option>
                                    <option value="cash">نقد</option>
                                    <option value="credit">آجل</option>
                                </select>
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-list-check"></i> عرض التقرير التفصيلي
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- تقرير التسجيل اليومي الشهري -->
            <div class="report-card" data-title="تقرير التسجيل اليومي الشهري">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-blue"><i class="fa-solid fa-calendar-days"></i></span>
                        <div>
                            <h3 class="report-card-title">تقرير التسجيل اليومي الشهري (شامل الضريبة)</h3>
                            <p class="report-card-subtitle">إجمالي مشتريات الأصناف مجمعة حسب الأقسام والفروع خلال الشهر</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.monthly') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field">
                                <label for="monthly_month">الشهر:</label>
                                <select name="month" id="monthly_month">
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="monthly_year">السنة:</label>
                                <select name="year" id="monthly_year">
                                    @for ($y = 2023; $y <= now()->year; $y++)
                                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-calendar-alt"></i> عرض التقرير
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- تقرير التسجيل اليومي الشهري بدون الضريبة -->
            <div class="report-card" data-title="تقرير التسجيل اليومي الشهري بدون الضريبة">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-green"><i class="fa-solid fa-file-invoice"></i></span>
                        <div>
                            <h3 class="report-card-title">تقرير التسجيل اليومي الشهري (بدون الضريبة)</h3>
                            <p class="report-card-subtitle">صافي مشتريات الأصناف قبل الضريبة مجمعة حسب الأقسام والفروع خلال الشهر</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.monthly_tax') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field">
                                <label for="monthly_tax_month">الشهر:</label>
                                <select name="month" id="monthly_tax_month">
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="monthly_tax_year">السنة:</label>
                                <select name="year" id="monthly_tax_year">
                                    @for ($y = 2023; $y <= now()->year; $y++)
                                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-percent"></i> عرض التقرير
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- تقرير المخزون الشهري -->
            <div class="report-card" data-title="تقرير المخزون الشهري">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-amber"><i class="fa-solid fa-box"></i></span>
                        <div>
                            <h3 class="report-card-title">تقرير المخزون الشهري</h3>
                            <p class="report-card-subtitle">حركة المخزون (رصيد أول المدة، نزل خلال الشهر، رصيد آخر المدة، والمنصرف)</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.inventory') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field">
                                <label for="inv_month">الشهر:</label>
                                <select name="month" id="inv_month">
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="inv_year">السنة:</label>
                                <select name="year" id="inv_year">
                                    @for ($y = 2023; $y <= now()->year; $y++)
                                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="report-field" style="grid-column: 1 / -1;">
                                <label style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                    <span>الفروع (اختر فرعاً واحداً أو عدة فروع — اتركه محدداً للكل):</span>
                                    <button type="button" onclick="toggleAllInvBranches(this)" style="background:none; border:none; color:#0d6efd; font-size:12px; font-weight:600; cursor:pointer; padding:0;">
                                        تحديد / إلغاء الكل
                                    </button>
                                </label>
                                <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:4px;">
                                    @foreach ($branches as $b)
                                        <label style="display:inline-flex; align-items:center; gap:6px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:6px 12px; cursor:pointer; font-size:13px; font-weight:500;">
                                            <input type="checkbox" class="inv-branch-checkbox" name="branch_ids[]" value="{{ $b->id }}" checked style="width:15px; height:15px; accent-color:#0d6efd;">
                                            <span>{{ $b->branch }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-box"></i> عرض التقرير
                            </button>
                        </div>
                    </form>
                    <script>
                        function toggleAllInvBranches(btn) {
                            const boxes = document.querySelectorAll('.inv-branch-checkbox');
                            const allChecked = Array.from(boxes).every(cb => cb.checked);
                            boxes.forEach(cb => cb.checked = !allChecked);
                        }
                    </script>
                </div>
            </div>

            {{-- 3. تقارير عمليات الكاشير والفروع --}}
            <div class="reports-category-title">
                <i class="fa-solid fa-cash-register"></i> تقارير الكاشير والمبيعات
            </div>

            <!-- تقرير الكاشير اليومي الشهري -->
            <div class="report-card" data-title="تقرير الكاشير اليومي الشهري">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-teal"><i class="fa-solid fa-user-tie"></i></span>
                        <div>
                            <h3 class="report-card-title">تقرير الكاشير اليومي الشهري</h3>
                            <p class="report-card-subtitle">تفصيل عمليات ومبيعات كاشير محدد خلال الشهر</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.casher') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field">
                                <label for="casher_select">الكاشير:</label>
                                <select name="casher" id="casher_select">
                                    @foreach ($cashers as $casher)
                                        <option value="{{ $casher->id }}">{{ $casher->casher }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="casher_month">الشهر:</label>
                                <select name="month" id="casher_month">
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="casher_year">السنة:</label>
                                <select name="year" id="casher_year">
                                    @for ($y = 2023; $y <= now()->year; $y++)
                                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-user"></i> عرض التقرير
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- تقرير عمليات الكواشير لفرع معين خلال شهر -->
            <div class="report-card" data-title="تقرير عمليات الكواشير لفرع معين خلال شهر">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-purple"><i class="fa-solid fa-store"></i></span>
                        <div>
                            <h3 class="report-card-title">تقرير عمليات الكاشير لفرع معين</h3>
                            <p class="report-card-subtitle">إجمالي المبيعات اليومية (كاش، بنك، مصروفات، عجز/زيادة) حسب الفرع</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.branch') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field">
                                <label for="branch_select">الفرع:</label>
                                <select name="branch" id="branch_select">
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->branch }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="branch_month">الشهر:</label>
                                <select name="month" id="branch_month">
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="branch_year">السنة:</label>
                                <select name="year" id="branch_year">
                                    @for ($y = 2023; $y <= now()->year; $y++)
                                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-map-marker-alt"></i> عرض التقرير
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- التقرير الإجمالي لعمليات الكاشير خلال الشهر -->
            <div class="report-card" data-title="التقرير الإجمالي لعمليات الكاشير خلال الشهر">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-green"><i class="fa-solid fa-chart-column"></i></span>
                        <div>
                            <h3 class="report-card-title">التقرير الإجمالي لعمليات الكاشير خلال الشهر</h3>
                            <p class="report-card-subtitle">ملخص المبيعات اليومية المجمعة لكافة الكاشيرات والفروع خلال الشهر</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.total') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field">
                                <label for="total_month">الشهر:</label>
                                <select name="month" id="total_month">
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="total_year">السنة:</label>
                                <select name="year" id="total_year">
                                    @for ($y = 2023; $y <= now()->year; $y++)
                                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-chart-bar"></i> عرض التقرير
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- 4. تقارير الصناديق والبنك والموردين والضرائب --}}
            <div class="reports-category-title">
                <i class="fa-solid fa-vault"></i> تقارير الصناديق والبنك والموردين والضريبة
            </div>

            <!-- تقرير حركة الصناديق والبنك -->
            <div class="report-card" data-title="تقرير حركة الصناديق والبنك كشف حساب الصندوق البنك">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-blue"><i class="fa-solid fa-building-columns"></i></span>
                        <div>
                            <h3 class="report-card-title">تقرير حركة الصناديق والبنك</h3>
                            <p class="report-card-subtitle">كشف تفصيلي وملخص للوارد والصادر والرصيد التراكمي لكل صندوق وحساب بنكي</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.accounts_movement') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field" style="min-width: 230px;">
                                <label for="acc_move_account_id">الحساب (الصندوق / البنك):</label>
                                <select name="account_id" id="acc_move_account_id">
                                    <option value="">-- جميع الصناديق والبنك --</option>
                                    @if (isset($accounts))
                                        @foreach ($accounts as $acc)
                                            <option value="{{ $acc->id }}">
                                                {{ $acc->account }} ({{ $acc->type === 'bank' ? 'بنك' : 'صندوق' }})
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="acc_move_type">النوع (عند عرض الكل):</label>
                                <select name="account_type" id="acc_move_type">
                                    <option value="all">الكل (صناديق وبنك)</option>
                                    <option value="box">الصناديق فقط</option>
                                    <option value="bank">البنك فقط</option>
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="acc_move_date_from">من تاريخ:</label>
                                <input type="date" name="date_from" id="acc_move_date_from" value="{{ date('Y-m-01') }}" required>
                            </div>
                            <div class="report-field">
                                <label for="acc_move_date_to">إلى تاريخ:</label>
                                <input type="date" name="date_to" id="acc_move_date_to" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fa-solid fa-building-columns"></i> عرض تقرير الحركة
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- تقرير كشف حساب مورد بين تاريخين -->
            <div class="report-card" data-title="تقرير كشف حساب مورد بين تاريخين">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-rose"><i class="fa-solid fa-truck-field"></i></span>
                        <div>
                            <h3 class="report-card-title">تقرير كشف حساب مورد بين تاريخين</h3>
                            <p class="report-card-subtitle">حركة فواتير المشتريات وسندات السداد والرصيد التراكمي للمورد</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.supplier_statement') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field" style="min-width: 220px;">
                                <label for="supplier_id">المورد:</label>
                                <select name="supplier_id" id="supplier_id" required>
                                    @if (isset($suppliers))
                                        @foreach ($suppliers as $s)
                                            <option value="{{ $s->id }}">{{ $s->supplier }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="date_from">من تاريخ:</label>
                                <input type="date" name="date_from" id="date_from" value="{{ date('Y-m-01') }}" required>
                            </div>
                            <div class="report-field">
                                <label for="date_to">إلى تاريخ:</label>
                                <input type="date" name="date_to" id="date_to" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-file-invoice-dollar"></i> عرض كشف الحساب
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- التقرير التجميعي لأرصدة الموردين الذين رصيدهم لا يساوي صفر -->
            <div class="report-card" data-title="التقرير التجميعي للموردين أرصدة الموردين الرصيد لا يساوي صفر الذمم الدائنة">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-amber"><i class="fa-solid fa-users-rectangle"></i></span>
                        <div>
                            <h3 class="report-card-title">التقرير التجميعي لأرصدة الموردين (الرصيد ≠ 0)</h3>
                            <p class="report-card-subtitle">ملخص شامل لجميع الموردين ذوي الأرصدة المستحقة (دائن أو مدين) مع استبعاد الأرصدة الصفرية</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.suppliers_balances') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field" style="min-width: 220px;">
                                <label for="sup_bal_type">تصفية حسب نوع الرصيد:</label>
                                <select name="balance_type" id="sup_bal_type">
                                    <option value="all">الكل (جميع الموردين برصيد ≠ 0)</option>
                                    <option value="owed_to_supplier">مستحق للموردين فقط (دائن)</option>
                                    <option value="owed_by_supplier">مستحق على الموردين فقط (مدين)</option>
                                </select>
                            </div>
                            <div class="report-field">
                                <label for="sup_bal_date_to">حتى تاريخ (اختياري — اتركه فارغاً للرصيد الحالي):</label>
                                <input type="date" name="date_to" id="sup_bal_date_to" value="" data-allow-empty="1">
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fa-solid fa-table-list"></i> عرض التقرير التجميعي
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- تقرير الضريبة بين تاريخين -->
            <div class="report-card" data-title="تقرير الضريبة بين تاريخين">
                <div class="report-card-header" onclick="toggleReportCard(this)">
                    <div class="report-card-title-group">
                        <span class="report-icon-box icon-green"><i class="fa-solid fa-percent"></i></span>
                        <div>
                            <h3 class="report-card-title">تقرير الضريبة بين تاريخين</h3>
                            <p class="report-card-subtitle">كشف الفواتير الضريبية وأرقام الموردين الضريبية والمبالغ قبل وبعد الضريبة</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down report-card-chevron"></i>
                </div>
                <div class="report-card-body">
                    <form action="{{ route('reports.tax_report') }}" method="post">
                        @csrf
                        <div class="report-form-grid">
                            <div class="report-field">
                                <label for="tax_date_from">من تاريخ:</label>
                                <input type="date" name="date_from" id="tax_date_from" value="{{ date('Y-m-01') }}" required>
                            </div>
                            <div class="report-field">
                                <label for="tax_date_to">إلى تاريخ:</label>
                                <input type="date" name="date_to" id="tax_date_to" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <button type="submit" class="report-submit-btn">
                                <i class="fas fa-percent"></i> عرض تقرير الضريبة
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <script>
        let allExpanded = false;

        function toggleReportCard(headerEl) {
            const card = headerEl.closest('.report-card');
            if (!card) return;

            const isAlreadyActive = card.classList.contains('active');

            if (!allExpanded) {
                document.querySelectorAll('.report-card.active').forEach(openCard => {
                    if (openCard !== card) {
                        openCard.classList.remove('active');
                    }
                });
            }

            if (isAlreadyActive) {
                card.classList.remove('active');
            } else {
                card.classList.add('active');
            }
        }

        function toggleAllReports() {
            allExpanded = !allExpanded;
            const cards = document.querySelectorAll('.report-card');
            const btn = document.getElementById('toggleAllReportsBtn');

            cards.forEach(card => {
                if (allExpanded) {
                    card.classList.add('active');
                } else {
                    card.classList.remove('active');
                }
            });

            if (btn) {
                btn.innerHTML = allExpanded
                    ? '<i class="fa-solid fa-angles-up"></i> طي الكل'
                    : '<i class="fa-solid fa-angles-down"></i> فتح الكل';
            }
        }

        function filterReportCards(query) {
            const normQuery = (query || '').trim().toLowerCase();
            const cards = document.querySelectorAll('.report-card');

            cards.forEach(card => {
                const text = (card.innerText || '').toLowerCase();
                const matched = normQuery === '' || text.indexOf(normQuery) > -1;
                card.style.display = matched ? '' : 'none';
            });
        }
    </script>
@endsection
