@extends('include.app')
@section('title')
    التهيئة
@endsection

@section('page')
    مركز التهيئة والبيانات الأساسية
@endsection
@section('main')
    <style>
        .init-page-wrapper {
            max-width: 1280px;
            margin: 0 auto;
            padding-bottom: 24px;
        }

        .init-hero-bar {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: #ffffff;
            border-radius: 14px;
            padding: 20px 24px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            box-shadow: 0 6px 20px rgba(30, 58, 138, 0.16);
        }

        .init-hero-title h2 {
            margin: 0 0 4px 0;
            font-size: 20px;
            font-weight: 800;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .init-hero-title p {
            margin: 0;
            font-size: 13.5px;
            color: #dbeafe;
        }

        .init-quick-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .init-quick-btn {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            padding: 8px 13px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background-color 0.2s ease, transform 0.15s ease;
        }

        .init-quick-btn:hover {
            background: rgba(255, 255, 255, 0.28);
            transform: translateY(-1px);
        }

        .init-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .init-stat-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 13px 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            text-align: right;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }

        .init-stat-card:hover {
            border-color: #93c5fd;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.1);
        }

        .init-stat-card.active {
            border-color: #2563eb;
            background: #eff6ff;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.14);
        }

        .init-stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .stat-blue { background: #dbeafe; color: #1d4ed8; }
        .stat-green { background: #dcfce7; color: #15803d; }
        .stat-purple { background: #f3e8ff; color: #7e22ce; }
        .stat-amber { background: #fef3c7; color: #b45309; }
        .stat-teal { background: #ccfbf1; color: #0f766e; }
        .stat-rose { background: #ffe4e6; color: #be123c; }
        .stat-indigo { background: #e0e7ff; color: #4338ca; }
        .stat-slate { background: #f1f5f9; color: #334155; }

        .init-stat-meta {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .init-stat-count {
            font-size: 19px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.15;
        }

        .init-stat-label {
            font-size: 12.5px;
            font-weight: 700;
            color: #475569;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .init-panel-card {
            display: none;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 20px;
            margin-bottom: 18px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        }

        .init-panel-card.active {
            display: block;
        }

        .init-panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding-bottom: 14px;
            margin-bottom: 14px;
            border-bottom: 1.5px solid #f1f5f9;
        }

        .init-panel-title-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .init-panel-title-wrap h3 {
            margin: 0;
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
        }

        .init-count-pill {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 12px;
            font-weight: 700;
        }

        .init-add-primary-btn {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 9px 16px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .init-add-primary-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.35);
        }

        .init-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
        }

        .init-search-box {
            position: relative;
            flex: 1;
            min-width: 220px;
        }

        .init-search-box i {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
        }

        .init-search-box input.search-input {
            width: 100%;
            margin: 0 !important;
            padding: 9px 36px 9px 12px !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px !important;
            font-size: 13.5px;
            background: #f8fafc;
            box-sizing: border-box;
            transition: border-color 0.2s, background-color 0.2s;
        }

        .init-search-box input.search-input:focus {
            background: #ffffff;
            border-color: #2563eb !important;
            outline: none;
        }

        .init-filter-select {
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            min-width: 190px;
            font-size: 13.5px;
            background: #f8fafc;
            color: #0f172a;
        }

        .init-sheet-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
            padding: 10px 12px;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            align-items: center;
        }

        .init-sheet-actions-label {
            font-size: 12.5px;
            font-weight: 700;
            color: #475569;
            margin-left: 4px;
        }

        .init-sheet-btn {
            border: none;
            border-radius: 7px;
            padding: 7px 12px;
            font-size: 12.5px;
            font-weight: 700;
            color: #ffffff;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: opacity 0.15s ease, transform 0.15s ease;
        }

        .init-sheet-btn:hover {
            opacity: 0.92;
            transform: translateY(-1px);
        }

        .init-table-wrap {
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
        }

        .init-table-wrap.scrollable-items {
            max-height: 540px;
            overflow-y: auto;
        }

        .init-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0 !important;
            font-size: 13.5px;
        }

        .init-table thead th {
            background: #1d4ed8 !important;
            color: #ffffff !important;
            font-weight: 700;
            padding: 12px 11px;
            border-bottom: 2px solid #1e3a8a;
            border-left: 1px solid rgba(255, 255, 255, 0.16);
            cursor: pointer;
            white-space: nowrap;
            position: sticky;
            top: 0;
            z-index: 2;
        }

        .init-table thead th:hover {
            background: #1e3a8a !important;
        }

        .init-table tbody td {
            padding: 10px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: middle;
        }

        .init-table tbody tr:nth-child(even) {
            background-color: #fafcff;
        }

        .init-table tbody tr:hover {
            background-color: #eff6ff;
        }

        .init-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .badge-box { background: #dcfce7; color: #166534; }
        .badge-bank { background: #dbeafe; color: #1e40af; }
        .badge-dept { background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; }
        .badge-unit { background: #e0f2fe; color: #0369a1; }
        .badge-count { background: #ede9fe; color: #6d28d9; }

        .num-cell {
            direction: ltr;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .num-positive { color: #15803d; }
        .num-negative { color: #dc2626; }
        .num-neutral { color: #1d4ed8; }

        .init-table .action-buttons {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .init-table .action-buttons .edit-btn,
        .init-table .action-buttons .delete-btn {
            padding: 6px 11px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 700;
            margin: 0;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* تحسين النافذة المنبثقة */
        #myModal.modal .modal-content {
            border-radius: 14px;
            padding: 22px 24px;
            max-width: 520px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.22);
            border: 1px solid #e2e8f0;
        }

        .init-modal-form {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .init-modal-form h2,
        .init-modal-form h3 {
            margin: 0 0 6px 0;
            font-size: 18px;
            font-weight: 800;
            color: #1e3a8a;
            padding-bottom: 10px;
            border-bottom: 1.5px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .init-modal-field {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .init-modal-field label {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin: 0;
        }

        .init-modal-field input,
        .init-modal-field select {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
            margin: 0;
            background: #ffffff;
        }

        .init-modal-field input:disabled {
            background: #f1f5f9;
            color: #64748b;
        }

        .init-modal-field input:focus,
        .init-modal-field select:focus {
            border-color: #2563eb;
            outline: none;
        }

        .init-modal-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .init-modal-submit {
            margin-top: 6px;
            width: 100%;
            padding: 11px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
        }

        .init-modal-submit:hover {
            opacity: 0.94;
        }

        #inventory-sheet-print-area {
            display: none;
        }

        @media print {
            body * {
                visibility: hidden;
            }

            .init-page-wrapper,
            .container,
            .tables-container,
            #myModal,
            #toast {
                display: none !important;
            }

            #inventory-sheet-print-area,
            #inventory-sheet-print-area * {
                visibility: visible;
            }

            #inventory-sheet-print-area {
                display: block !important;
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                padding: 15px;
                background: #fff;
                box-sizing: border-box;
                direction: rtl;
            }

            #inventory-sheet-table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 10px;
                font-size: 12px;
            }

            #inventory-sheet-table th,
            #inventory-sheet-table td {
                border: 1px solid #333;
                padding: 8px 6px;
                text-align: center;
                vertical-align: middle;
            }

            #inventory-sheet-table td.inv-sheet-dept-cell {
                width: 82px;
                font-weight: bold;
                white-space: normal;
                line-height: 1.45;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            #inventory-sheet-table thead th {
                background-color: #2563eb !important;
                color: #fff !important;
                font-weight: bold;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>

    @php
        $branchesById = isset($branchs) ? $branchs->keyBy('id') : collect();
        $itemsCount = isset($data) ? $data->count() : 0;
        $suppliersCount = isset($suppliers) ? $suppliers->count() : 0;
        $accountsCount = isset($data1) ? $data1->count() : 0;
        $departmentsCount = isset($departments) ? $departments->count() : 0;
        $unitsCount = isset($units) ? $units->count() : 0;
        $cashersCount = isset($casher) ? $casher->count() : 0;
        $branchesCount = isset($branchs) ? $branchs->count() : 0;
    @endphp

    <div class="init-page-wrapper">
        @if (session('success'))
            <div class="alert alert-success" id="success-alert" style="border-radius: 10px; margin-bottom: 14px;">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger" id="error-alert" style="border-radius: 10px; margin-bottom: 14px;">
                {{ session('error') }}
            </div>
        @endif

        {{-- الشريط العلوي والإضافات السريعة --}}
        <div class="init-hero-bar">
            <div class="init-hero-title">
                <h2><i class="fa-solid fa-sliders"></i> مركز تهيئة النظام</h2>
                <p>إدارة الأصناف، الموردين، الصناديق والبنك، الأقسام، وحدات القياس، الكاشيرات، والفروع من مكان واحد</p>
            </div>
            <div class="init-quick-actions">
                <button type="button" class="init-quick-btn" onclick="openModal1('category_add')">
                    <i class="fa-solid fa-plus"></i> صنف
                </button>
                <button type="button" class="init-quick-btn" onclick="openModal1('supplier_add')">
                    <i class="fa-solid fa-plus"></i> مورد
                </button>
                <button type="button" class="init-quick-btn" onclick="openModal1('account_add')">
                    <i class="fa-solid fa-plus"></i> حساب
                </button>
                <button type="button" class="init-quick-btn" onclick="openModal1('department_add')">
                    <i class="fa-solid fa-plus"></i> قسم
                </button>
                <button type="button" class="init-quick-btn" onclick="openModal1('unit_add')">
                    <i class="fa-solid fa-plus"></i> وحدة
                </button>
                <button type="button" class="init-quick-btn" onclick="openModal1('cashir_add')">
                    <i class="fa-solid fa-plus"></i> كاشير
                </button>
                <button type="button" class="init-quick-btn" onclick="openModal1('branch_add')">
                    <i class="fa-solid fa-plus"></i> فرع
                </button>
            </div>
        </div>

        {{-- بطاقات التبويب التفاعلية مع الإحصائيات --}}
        <div class="init-stats-grid" id="initTabsGrid">
            <button type="button" class="init-stat-card active" data-tab="items" onclick="switchInitTab('items')">
                <span class="init-stat-icon stat-blue"><i class="fa-solid fa-boxes-stacked"></i></span>
                <span class="init-stat-meta">
                    <span class="init-stat-count">{{ $itemsCount }}</span>
                    <span class="init-stat-label">الأصناف</span>
                </span>
            </button>
            <button type="button" class="init-stat-card" data-tab="suppliers" onclick="switchInitTab('suppliers')">
                <span class="init-stat-icon stat-rose"><i class="fa-solid fa-truck-field"></i></span>
                <span class="init-stat-meta">
                    <span class="init-stat-count">{{ $suppliersCount }}</span>
                    <span class="init-stat-label">الموردين</span>
                </span>
            </button>
            <button type="button" class="init-stat-card" data-tab="accounts" onclick="switchInitTab('accounts')">
                <span class="init-stat-icon stat-green"><i class="fa-solid fa-building-columns"></i></span>
                <span class="init-stat-meta">
                    <span class="init-stat-count">{{ $accountsCount }}</span>
                    <span class="init-stat-label">الصناديق والبنك</span>
                </span>
            </button>
            <button type="button" class="init-stat-card" data-tab="departments" onclick="switchInitTab('departments')">
                <span class="init-stat-icon stat-purple"><i class="fa-solid fa-layer-group"></i></span>
                <span class="init-stat-meta">
                    <span class="init-stat-count">{{ $departmentsCount }}</span>
                    <span class="init-stat-label">الأقسام</span>
                </span>
            </button>
            <button type="button" class="init-stat-card" data-tab="units" onclick="switchInitTab('units')">
                <span class="init-stat-icon stat-teal"><i class="fa-solid fa-scale-balanced"></i></span>
                <span class="init-stat-meta">
                    <span class="init-stat-count">{{ $unitsCount }}</span>
                    <span class="init-stat-label">وحدات القياس</span>
                </span>
            </button>
            <button type="button" class="init-stat-card" data-tab="cashers" onclick="switchInitTab('cashers')">
                <span class="init-stat-icon stat-amber"><i class="fa-solid fa-cash-register"></i></span>
                <span class="init-stat-meta">
                    <span class="init-stat-count">{{ $cashersCount }}</span>
                    <span class="init-stat-label">الكاشيرات</span>
                </span>
            </button>
            <button type="button" class="init-stat-card" data-tab="branches" onclick="switchInitTab('branches')">
                <span class="init-stat-icon stat-indigo"><i class="fa-solid fa-store"></i></span>
                <span class="init-stat-meta">
                    <span class="init-stat-count">{{ $branchesCount }}</span>
                    <span class="init-stat-label">الفروع</span>
                </span>
            </button>
            <button type="button" class="init-stat-card" data-tab="all" onclick="switchInitTab('all')">
                <span class="init-stat-icon stat-slate"><i class="fa-solid fa-table-cells-large"></i></span>
                <span class="init-stat-meta">
                    <span class="init-stat-count">الكل</span>
                    <span class="init-stat-label">عرض جميع الجداول</span>
                </span>
            </button>
        </div>

        <div class="tables-container">
            {{-- 1. قسم الأصناف --}}
            <section class="init-panel-card active" data-panel="items">
                <div class="init-panel-header">
                    <div class="init-panel-title-wrap">
                        <span class="init-stat-icon stat-blue" style="width: 36px; height: 36px; font-size: 15px;">
                            <i class="fa-solid fa-boxes-stacked"></i>
                        </span>
                        <h3>إدارة الأصناف</h3>
                        <span class="init-count-pill">{{ $itemsCount }} صنف</span>
                    </div>
                    <button type="button" class="init-add-primary-btn" onclick="openModal1('category_add')">
                        <i class="fa-solid fa-plus"></i> إضافة صنف جديد
                    </button>
                </div>

                <div class="init-toolbar">
                    <div class="init-search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="items-search-input" class="search-input"
                            placeholder="بحث في الأصناف بالاسم أو الرقم أو القسم أو الوحدة..."
                            onkeyup="filterItemsTable()">
                    </div>
                    <select id="items-dept-filter" class="init-filter-select" onchange="filterItemsTable()">
                        <option value="">كل الأقسام</option>
                        @if (isset($departments))
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="init-sheet-actions">
                    <span class="init-sheet-actions-label">
                        <i class="fa-solid fa-clipboard-list"></i> نماذج الجرد:
                    </span>
                    <button type="button" class="init-sheet-btn" style="background-color: #2563eb;" onclick="printInventorySheet('count')">
                        <i class="fa-solid fa-print"></i> طباعة نموذج جرد
                    </button>
                    <button type="button" class="init-sheet-btn" style="background-color: #16a34a;" onclick="exportInventorySheet('count')">
                        <i class="fa-solid fa-file-excel"></i> تصدير نموذج جرد (Excel)
                    </button>
                    <button type="button" class="init-sheet-btn" style="background-color: #7c3aed;" onclick="printInventorySheet('valuation')">
                        <i class="fa-solid fa-print"></i> طباعة قيمة مخزون آخر المدة
                    </button>
                    <button type="button" class="init-sheet-btn" style="background-color: #0891b2;" onclick="exportInventorySheet('valuation')">
                        <i class="fa-solid fa-file-excel"></i> تصدير قيمة آخر المدة (Excel)
                    </button>
                </div>

                <div class="init-table-wrap scrollable-items">
                    <table id="categories-table" class="init-table">
                        <thead>
                            <tr>
                                <th onclick="sortTable(0, 'categories-table')">الرقم</th>
                                <th onclick="sortTable(1, 'categories-table')">الصنف</th>
                                <th onclick="sortTable(2, 'categories-table')">القسم</th>
                                <th onclick="sortTable(3, 'categories-table')">وحدة القياس</th>
                                <th onclick="sortTable(4, 'categories-table')">سعر الوحدة (ق.ض)</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (isset($data))
                                @foreach ($data as $d)
                                    <tr data-dept-id="{{ $d->department_id ?? '' }}"
                                        data-dept-sort="{{ $d->department->sort_order ?? 9999 }}"
                                        data-unit-price="{{ $lastUnitPrices[$d->id] ?? '' }}">
                                        <td>{{ $d->id }}</td>
                                        <td style="font-weight: 700; text-align: right;">{{ $d->item }}</td>
                                        <td>
                                            <span class="init-badge badge-dept">{{ $d->department->name ?? 'غير مصنف' }}</span>
                                        </td>
                                        <td>
                                            @if ($d->unit)
                                                <span class="init-badge badge-unit">{{ $d->unit->name }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="num-cell num-neutral">
                                            {{ isset($lastUnitPrices[$d->id]) ? number_format((float) $lastUnitPrices[$d->id], 2, '.', '') : '-' }}
                                        </td>
                                        <td class="action-buttons">
                                            <button class="edit-btn"
                                                onclick="openModal({id: '{{ $d->id }}', name: '{{ addslashes($d->item) }}', department_id: '{{ $d->department_id }}', unit_id: '{{ $d->unit_id }}', unit_price: '{{ $d->unit_price !== null ? (float) $d->unit_price : '' }}'}, 'category')">
                                                <i class="fa-solid fa-pen-to-square"></i> تعديل
                                            </button>
                                            <button class="delete-btn"
                                                onclick="confirmDelete({{ $d->id }},'/items/destroy/')">
                                                <i class="fa-solid fa-trash"></i> حذف
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- 2. قسم الموردين --}}
            <section class="init-panel-card" data-panel="suppliers">
                <div class="init-panel-header">
                    <div class="init-panel-title-wrap">
                        <span class="init-stat-icon stat-rose" style="width: 36px; height: 36px; font-size: 15px;">
                            <i class="fa-solid fa-truck-field"></i>
                        </span>
                        <h3>إدارة الموردين</h3>
                        <span class="init-count-pill">{{ $suppliersCount }} مورد</span>
                    </div>
                    <button type="button" class="init-add-primary-btn" onclick="openModal1('supplier_add')">
                        <i class="fa-solid fa-plus"></i> إضافة مورد جديد
                    </button>
                </div>

                <div class="init-toolbar">
                    <div class="init-search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" class="search-input" placeholder="بحث في الموردين بالاسم أو الرقم الضريبي..."
                            onkeyup="searchTable(this, 'suppliers-table')">
                    </div>
                </div>

                <div class="init-table-wrap">
                    <table id="suppliers-table" class="init-table">
                        <thead>
                            <tr>
                                <th onclick="sortTable(0, 'suppliers-table')">الرقم</th>
                                <th onclick="sortTable(1, 'suppliers-table')">اسم المورد</th>
                                <th onclick="sortTable(2, 'suppliers-table')">الرقم الضريبي</th>
                                <th onclick="sortTable(3, 'suppliers-table')">المدين</th>
                                <th onclick="sortTable(4, 'suppliers-table')">الدائن</th>
                                <th onclick="sortTable(5, 'suppliers-table')">الرصيد</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (isset($suppliers))
                                @foreach ($suppliers as $c11)
                                    @php $supBalance = (float) $c11->balance; @endphp
                                    <tr>
                                        <td>{{ $c11->id }}</td>
                                        <td style="font-weight: 700; text-align: right;">{{ $c11->supplier }}</td>
                                        <td style="direction: ltr;">{{ $c11->tax_number ?: '-' }}</td>
                                        <td class="num-cell num-positive">{{ number_format((float) $c11->debt, 2, '.', '') }}</td>
                                        <td class="num-cell num-negative">{{ number_format((float) $c11->credit, 2, '.', '') }}</td>
                                        <td class="num-cell {{ $supBalance < 0 ? 'num-negative' : 'num-neutral' }}">
                                            {{ number_format($supBalance, 2, '.', '') }}
                                        </td>
                                        <td class="action-buttons">
                                            <button class="edit-btn"
                                                onclick="openModal({id: '{{ $c11->id }}', name: '{{ addslashes($c11->supplier) }}', tax_number: '{{ addslashes((string) $c11->tax_number) }}'}, 'supplier')">
                                                <i class="fa-solid fa-pen-to-square"></i> تعديل
                                            </button>
                                            <button class="delete-btn"
                                                onclick="confirmDelete({{ $c11->id }},'/supplier/destroy/')">
                                                <i class="fa-solid fa-trash"></i> حذف
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
                <div class="pagination" id="suppliers-pagination"></div>
            </section>

            {{-- 3. قسم الحسابات (الصناديق والبنك) --}}
            <section class="init-panel-card" data-panel="accounts">
                <div class="init-panel-header">
                    <div class="init-panel-title-wrap">
                        <span class="init-stat-icon stat-green" style="width: 36px; height: 36px; font-size: 15px;">
                            <i class="fa-solid fa-building-columns"></i>
                        </span>
                        <h3>إدارة الصناديق والبنك</h3>
                        <span class="init-count-pill">{{ $accountsCount }} حساب</span>
                    </div>
                    <button type="button" class="init-add-primary-btn" onclick="openModal1('account_add')">
                        <i class="fa-solid fa-plus"></i> إضافة حساب جديد
                    </button>
                </div>

                <div class="init-toolbar">
                    <div class="init-search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" class="search-input" placeholder="بحث في الحسابات والصناديق والبنك..."
                            onkeyup="searchTable(this, 'accounts-table')">
                    </div>
                </div>

                <div class="init-table-wrap">
                    <table id="accounts-table" class="init-table">
                        <thead>
                            <tr>
                                <th onclick="sortTable(0, 'accounts-table')">الرقم</th>
                                <th onclick="sortTable(1, 'accounts-table')">اسم الحساب</th>
                                <th onclick="sortTable(2, 'accounts-table')">الفرع</th>
                                <th onclick="sortTable(3, 'accounts-table')">مدين (وارد)</th>
                                <th onclick="sortTable(4, 'accounts-table')">دائن (صادر)</th>
                                <th onclick="sortTable(5, 'accounts-table')">الرصيد الحالي</th>
                                <th onclick="sortTable(6, 'accounts-table')">النوع</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (isset($data1))
                                @foreach ($data1 as $c)
                                    @php
                                        $accBranch = $branchesById[$c->branch_id]->branch ?? '-';
                                        $accBalance = (float) $c->balance;
                                    @endphp
                                    <tr>
                                        <td>{{ $c->id }}</td>
                                        <td style="font-weight: 700; text-align: right;">{{ $c->account }}</td>
                                        <td>{{ $accBranch }}</td>
                                        <td class="num-cell num-positive">{{ number_format((float) $c->debt, 2, '.', '') }}</td>
                                        <td class="num-cell num-negative">{{ number_format((float) $c->credit, 2, '.', '') }}</td>
                                        <td class="num-cell {{ $accBalance < 0 ? 'num-negative' : 'num-neutral' }}">
                                            {{ number_format($accBalance, 2, '.', '') }}
                                        </td>
                                        <td>
                                            @if ($c->type == 'box')
                                                <span class="init-badge badge-box"><i class="fa-solid fa-vault"></i> صندوق</span>
                                            @else
                                                <span class="init-badge badge-bank"><i class="fa-solid fa-building-columns"></i> بنك</span>
                                            @endif
                                        </td>
                                        <td class="action-buttons">
                                            <button class="edit-btn"
                                                onclick="openModal({id: '{{ $c->id }}', name: '{{ addslashes($c->account) }}', type: '{{ $c->type }}'}, 'account')">
                                                <i class="fa-solid fa-pen-to-square"></i> تعديل
                                            </button>
                                            <button class="delete-btn"
                                                onclick="confirmDelete({{ $c->id }},'/account/destroy/')">
                                                <i class="fa-solid fa-trash"></i> حذف
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
                <div class="pagination" id="accounts-pagination"></div>
            </section>

            {{-- 4. قسم الأقسام --}}
            <section class="init-panel-card" data-panel="departments">
                <div class="init-panel-header">
                    <div class="init-panel-title-wrap">
                        <span class="init-stat-icon stat-purple" style="width: 36px; height: 36px; font-size: 15px;">
                            <i class="fa-solid fa-layer-group"></i>
                        </span>
                        <h3>إدارة الأقسام</h3>
                        <span class="init-count-pill">{{ $departmentsCount }} قسم</span>
                    </div>
                    <button type="button" class="init-add-primary-btn" onclick="openModal1('department_add')">
                        <i class="fa-solid fa-plus"></i> إضافة قسم جديد
                    </button>
                </div>

                <div class="init-toolbar">
                    <div class="init-search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" class="search-input" placeholder="بحث في الأقسام..."
                            onkeyup="searchTable(this, 'departments-table')">
                    </div>
                </div>

                <div class="init-table-wrap">
                    <table id="departments-table" class="init-table">
                        <thead>
                            <tr>
                                <th onclick="sortTable(0, 'departments-table')">الرقم</th>
                                <th onclick="sortTable(1, 'departments-table')">القسم</th>
                                <th onclick="sortTable(2, 'departments-table')">عدد الأصناف</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (isset($departments))
                                @foreach ($departments as $dept)
                                    <tr>
                                        <td>{{ $dept->id }}</td>
                                        <td style="font-weight: 700;">{{ $dept->name }}</td>
                                        <td><span class="init-badge badge-count">{{ $dept->items->count() }} صنف</span></td>
                                        <td class="action-buttons">
                                            <button class="edit-btn"
                                                onclick="openModal({id: '{{ $dept->id }}', name: '{{ addslashes($dept->name) }}'}, 'department')">
                                                <i class="fa-solid fa-pen-to-square"></i> تعديل
                                            </button>
                                            <button class="delete-btn"
                                                onclick="confirmDelete({{ $dept->id }},'/department/destroy/')">
                                                <i class="fa-solid fa-trash"></i> حذف
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
                <div class="pagination" id="departments-pagination"></div>
            </section>

            {{-- 5. قسم وحدات القياس --}}
            <section class="init-panel-card" data-panel="units">
                <div class="init-panel-header">
                    <div class="init-panel-title-wrap">
                        <span class="init-stat-icon stat-teal" style="width: 36px; height: 36px; font-size: 15px;">
                            <i class="fa-solid fa-scale-balanced"></i>
                        </span>
                        <h3>إدارة وحدات القياس</h3>
                        <span class="init-count-pill">{{ $unitsCount }} وحدة</span>
                    </div>
                    <button type="button" class="init-add-primary-btn" onclick="openModal1('unit_add')">
                        <i class="fa-solid fa-plus"></i> إضافة وحدة قياس
                    </button>
                </div>

                <div class="init-toolbar">
                    <div class="init-search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" class="search-input" placeholder="بحث في وحدات القياس..."
                            onkeyup="searchTable(this, 'units-table')">
                    </div>
                </div>

                <div class="init-table-wrap">
                    <table id="units-table" class="init-table">
                        <thead>
                            <tr>
                                <th onclick="sortTable(0, 'units-table')">الرقم</th>
                                <th onclick="sortTable(1, 'units-table')">وحدة القياس</th>
                                <th onclick="sortTable(2, 'units-table')">عدد الأصناف</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (isset($units))
                                @foreach ($units as $unit)
                                    <tr>
                                        <td>{{ $unit->id }}</td>
                                        <td><span class="init-badge badge-unit">{{ $unit->name }}</span></td>
                                        <td><span class="init-badge badge-count">{{ $unit->items_count }} صنف</span></td>
                                        <td class="action-buttons">
                                            <button class="edit-btn"
                                                onclick="openModal({id: '{{ $unit->id }}', name: '{{ addslashes($unit->name) }}'}, 'unit')">
                                                <i class="fa-solid fa-pen-to-square"></i> تعديل
                                            </button>
                                            <button class="delete-btn"
                                                onclick="confirmDelete({{ $unit->id }},'/unit/destroy/')">
                                                <i class="fa-solid fa-trash"></i> حذف
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
                <div class="pagination" id="units-pagination"></div>
            </section>

            {{-- 6. قسم الكاشيرات --}}
            <section class="init-panel-card" data-panel="cashers">
                <div class="init-panel-header">
                    <div class="init-panel-title-wrap">
                        <span class="init-stat-icon stat-amber" style="width: 36px; height: 36px; font-size: 15px;">
                            <i class="fa-solid fa-cash-register"></i>
                        </span>
                        <h3>إدارة الكاشيرات</h3>
                        <span class="init-count-pill">{{ $cashersCount }} كاشير</span>
                    </div>
                    <button type="button" class="init-add-primary-btn" onclick="openModal1('cashir_add')">
                        <i class="fa-solid fa-plus"></i> إضافة كاشير جديد
                    </button>
                </div>

                <div class="init-toolbar">
                    <div class="init-search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" class="search-input" placeholder="بحث في الكاشيرات..."
                            onkeyup="searchTable(this, 'casher-table')">
                    </div>
                </div>

                <div class="init-table-wrap">
                    <table id="casher-table" class="init-table">
                        <thead>
                            <tr>
                                <th onclick="sortTable(0, 'casher-table')">الرقم</th>
                                <th onclick="sortTable(1, 'casher-table')">اسم الكاشير</th>
                                <th onclick="sortTable(2, 'casher-table')">الفرع</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (isset($casher))
                                @foreach ($casher as $c12)
                                    @php $casherBranchName = $branchesById[$c12->branch_id]->branch ?? '-'; @endphp
                                    <tr>
                                        <td>{{ $c12->id }}</td>
                                        <td style="font-weight: 700;">{{ $c12->casher }}</td>
                                        <td>{{ $casherBranchName }}</td>
                                        <td class="action-buttons">
                                            <button class="edit-btn"
                                                onclick="openModal({id: '{{ $c12->id }}', casher: '{{ addslashes($c12->casher) }}', branch_id: '{{ $c12->branch_id }}', branch: '{{ addslashes($casherBranchName) }}'}, 'casher')">
                                                <i class="fa-solid fa-pen-to-square"></i> تعديل
                                            </button>
                                            <button class="delete-btn"
                                                onclick="confirmDelete({{ $c12->id }},'/casher/destroy/')">
                                                <i class="fa-solid fa-trash"></i> حذف
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
                <div class="pagination" id="casher-pagination"></div>
            </section>

            {{-- 7. قسم الفروع --}}
            <section class="init-panel-card" data-panel="branches">
                <div class="init-panel-header">
                    <div class="init-panel-title-wrap">
                        <span class="init-stat-icon stat-indigo" style="width: 36px; height: 36px; font-size: 15px;">
                            <i class="fa-solid fa-store"></i>
                        </span>
                        <h3>إدارة الفروع</h3>
                        <span class="init-count-pill">{{ $branchesCount }} فرع</span>
                    </div>
                    <button type="button" class="init-add-primary-btn" onclick="openModal1('branch_add')">
                        <i class="fa-solid fa-plus"></i> إضافة فرع جديد
                    </button>
                </div>

                <div class="init-toolbar">
                    <div class="init-search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" class="search-input" placeholder="بحث في الفروع..."
                            onkeyup="searchTable(this, 'branches-table')">
                    </div>
                </div>

                <div class="init-table-wrap">
                    <table id="branches-table" class="init-table">
                        <thead>
                            <tr>
                                <th onclick="sortTable(0, 'branches-table')">الرقم</th>
                                <th onclick="sortTable(1, 'branches-table')">اسم الفرع</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (isset($branchs))
                                @foreach ($branchs as $b)
                                    <tr>
                                        <td>{{ $b->id }}</td>
                                        <td style="font-weight: 700;">{{ $b->branch }}</td>
                                        <td class="action-buttons">
                                            <button class="edit-btn"
                                                onclick="openModal({id: '{{ $b->id }}', name: '{{ addslashes($b->branch) }}'}, 'branch')">
                                                <i class="fa-solid fa-pen-to-square"></i> تعديل
                                            </button>
                                            <button class="delete-btn"
                                                onclick="confirmDelete({{ $b->id }},'/branch/destroy/')">
                                                <i class="fa-solid fa-trash"></i> حذف
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
                <div class="pagination" id="branches-pagination"></div>
            </section>
        </div>
    </div>

    <!-- منطقة طباعة وتصدير نموذج الجرد ونموذج حساب قيمة مخزون آخر المدة -->
    <div id="inventory-sheet-print-area">
        @include('components.report-header')

        <h2 id="inventory-sheet-title" style="text-align: center; margin: 10px 0 15px 0; color: #222;">
            نموذج جرد المخزون الفعلي
        </h2>

        <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px; background: #f8f9fa; border: 1px solid #333; border-radius: 4px; padding: 10px 15px; margin-bottom: 12px; font-size: 13px;">
            <div><strong>الفرع:</strong> ........................................</div>
            <div><strong>القسم:</strong> <span id="inventory-sheet-dept-label">جميع أقسام المخزون</span></div>
            <div><strong>التاريخ:</strong> <span id="inventory-sheet-date-label"></span></div>
            <div><strong>عدد الأصناف:</strong> <span id="inventory-sheet-count-label">0</span></div>
        </div>

        <table id="inventory-sheet-table">
            <thead id="inventory-sheet-thead">
                <tr>
                    <th style="width: 82px;">القسم</th>
                    <th style="width: 45px;">م</th>
                    <th>الصنف</th>
                    <th style="width: 110px;">وحدة القياس</th>
                    <th style="width: 130px;">الكمية الفعلية</th>
                    <th style="width: 180px;">ملاحظات</th>
                </tr>
            </thead>
            <tbody id="inventory-sheet-tbody">
            </tbody>
        </table>

        <div style="display: flex; justify-content: space-between; margin-top: 35px; padding: 0 20px; font-size: 14px; font-weight: bold;">
            <div style="text-align: center;">
                <p>أمين المستودع / لجنة الجرد</p>
                <p style="margin-top: 30px;">........................................</p>
            </div>
            <div style="text-align: center;">
                <p>المراجع / المحاسب</p>
                <p style="margin-top: 30px;">........................................</p>
            </div>
            <div style="text-align: center;">
                <p>اعتماد الإدارة</p>
                <p style="margin-top: 30px;">........................................</p>
            </div>
        </div>
    </div>

    <!-- النافذة المنبثقة (Modal) -->
    <div id="myModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <div id="modalFormContent"></div>
        </div>
    </div>

    <!-- عنصر التوست (Toast) -->
    <div id="toast"></div>

    <script>
        const modal = document.getElementById("myModal");
        const closeBtn = document.querySelector(".close");
        const modalFormContent = document.getElementById("modalFormContent");

        function switchInitTab(tabName) {
            const tabButtons = document.querySelectorAll('#initTabsGrid .init-stat-card');
            const panels = document.querySelectorAll('.init-panel-card');

            tabButtons.forEach((btn) => {
                btn.classList.toggle('active', btn.getAttribute('data-tab') === tabName);
            });

            panels.forEach((panel) => {
                if (tabName === 'all') {
                    panel.classList.add('active');
                } else {
                    panel.classList.toggle('active', panel.getAttribute('data-panel') === tabName);
                }
            });

            try {
                sessionStorage.setItem('init_active_tab', tabName);
            } catch (e) {}
        }

        document.addEventListener('DOMContentLoaded', function () {
            let savedTab = 'items';
            try {
                savedTab = sessionStorage.getItem('init_active_tab') || 'items';
            } catch (e) {}
            switchInitTab(savedTab);
        });

        function escapeInitAttr(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function openModal(record, type) {
            const safeName = escapeInitAttr(record.name);
            const safeCasher = escapeInitAttr(record.casher);
            const safeTaxNumber = escapeInitAttr(record.tax_number);
            const safeUnitPrice = escapeInitAttr(record.unit_price);
            let formHtml = "";
            if (type === "branch") {
                formHtml = `
                    <form id="editForm" class="init-modal-form" action="{{ route('branch.update') }}" method="POST">
                        @csrf
                        <h2><i class="fa-solid fa-store"></i> تعديل بيانات الفرع</h2>
                        <input type="hidden" id="branchId" name="id" value="${escapeInitAttr(record.id)}">
                        <div class="init-modal-field">
                            <label for="branchOldName">الاسم السابق:</label>
                            <input type="text" id="branchOldName" name="oldName" value="${safeName}" disabled>
                        </div>
                        <div class="init-modal-field">
                            <label for="branchNewName">الاسم الجديد:</label>
                            <input type="text" id="branchNewName" name="newName" value="${safeName}" placeholder="أدخل الاسم الجديد" required>
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات</button>
                    </form>
                `;
            } else if (type === "account") {
                formHtml = `
                    <form id="editForm" class="init-modal-form" action="{{ route('account.update') }}" method="POST">
                        @csrf
                        <h2><i class="fa-solid fa-building-columns"></i> تعديل بيانات الحساب</h2>
                        <input type="hidden" id="accountId" name="id" value="${escapeInitAttr(record.id)}">
                        <div class="init-modal-field">
                            <label for="accountOldName">الاسم السابق:</label>
                            <input type="text" id="accountOldName" name="oldName" value="${safeName}" disabled>
                        </div>
                        <div class="init-modal-field">
                            <label for="accountNewName">الاسم الجديد:</label>
                            <input type="text" id="accountNewName" name="newName" value="${safeName}" placeholder="أدخل الاسم الجديد" required>
                        </div>
                        <div class="init-modal-field">
                            <label for="type">نوع الحساب:</label>
                            <select id="type" name="type" required>
                                <option value="box" ${record.type === 'box' ? 'selected' : ''}>صندوق</option>
                                <option value="bank" ${record.type === 'bank' ? 'selected' : ''}>بنك</option>
                            </select>
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات</button>
                    </form>
                `;
            } else if (type === "department") {
                formHtml = `
                    <form id="editForm" class="init-modal-form" action="{{ route('department.update') }}" method="POST">
                        @csrf
                        <h2><i class="fa-solid fa-layer-group"></i> تعديل بيانات القسم</h2>
                        <input type="hidden" id="departmentId" name="id" value="${escapeInitAttr(record.id)}">
                        <div class="init-modal-field">
                            <label for="departmentOldName">الاسم السابق:</label>
                            <input type="text" id="departmentOldName" name="oldName" value="${safeName}" disabled>
                        </div>
                        <div class="init-modal-field">
                            <label for="departmentNewName">الاسم الجديد:</label>
                            <input type="text" id="departmentNewName" name="newName" value="${safeName}" placeholder="أدخل اسم القسم الجديد" required>
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات</button>
                    </form>
                `;
            } else if (type === "unit") {
                formHtml = `
                    <form id="editForm" class="init-modal-form" action="{{ route('unit.update') }}" method="POST">
                        @csrf
                        <h2><i class="fa-solid fa-scale-balanced"></i> تعديل وحدة القياس</h2>
                        <input type="hidden" id="unitId" name="id" value="${escapeInitAttr(record.id)}">
                        <div class="init-modal-field">
                            <label for="unitOldName">الاسم السابق:</label>
                            <input type="text" id="unitOldName" name="oldName" value="${safeName}" disabled>
                        </div>
                        <div class="init-modal-field">
                            <label for="unitNewName">الاسم الجديد:</label>
                            <input type="text" id="unitNewName" name="newName" value="${safeName}" placeholder="أدخل اسم وحدة القياس" required>
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات</button>
                    </form>
                `;
            } else if (type === "category") {
                formHtml = `
                    <form id="editForm" class="init-modal-form" action="{{ route('items.update') }}" method="POST">
                        @csrf
                        <h2><i class="fa-solid fa-boxes-stacked"></i> تعديل بيانات الصنف</h2>
                        <input type="hidden" id="categoryId" name="id" value="${escapeInitAttr(record.id)}">
                        <div class="init-modal-field">
                            <label for="categoryOldName">الاسم السابق:</label>
                            <input type="text" id="categoryOldName" name="oldName" value="${safeName}" disabled>
                        </div>
                        <div class="init-modal-field">
                            <label for="categoryNewName">الاسم الجديد:</label>
                            <input type="text" id="categoryNewName" name="newName" value="${safeName}" placeholder="أدخل الاسم الجديد" required>
                        </div>
                        <div class="init-modal-grid-2">
                            <div class="init-modal-field">
                                <label for="department_id">القسم:</label>
                                <select id="department_id" name="department_id" required>
                                    <option value="">-- اختر القسم --</option>
                                    @if (isset($departments))
                                        @foreach ($departments as $dept)
                                            <option value="{{ $dept->id }}" ${String(record.department_id) === '{{ $dept->id }}' ? 'selected' : ''}>{{ $dept->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="init-modal-field">
                                <label for="edit_unit_id">وحدة القياس:</label>
                                <select id="edit_unit_id" name="unit_id">
                                    <option value="">-- اختر وحدة القياس --</option>
                                    @if (isset($units))
                                        @foreach ($units as $unit)
                                            <option value="{{ $unit->id }}" ${String(record.unit_id) === '{{ $unit->id }}' ? 'selected' : ''}>{{ $unit->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>
                        <div class="init-modal-field">
                            <label for="edit_unit_price">سعر الوحدة المسجل (قبل الضريبة):</label>
                            <input type="number" step="any" min="0" id="edit_unit_price" name="unit_price" value="${safeUnitPrice}" placeholder="اختياري — يُستخدم عند عدم وجود فاتورة">
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات</button>
                    </form>
                `;
            } else if (type === "casher") {
                formHtml = `
                    <form id="editForm" class="init-modal-form" action="{{ route('casher.update') }}" method="POST">
                        @csrf
                        <h2><i class="fa-solid fa-cash-register"></i> تعديل بيانات الكاشير</h2>
                        <input type="hidden" id="id" name="id" value="${escapeInitAttr(record.id)}">
                        <div class="init-modal-field">
                            <label for="casherOldName">الاسم السابق:</label>
                            <input type="text" id="casherOldName" name="oldName" value="${safeCasher}" disabled>
                        </div>
                        <div class="init-modal-field">
                            <label for="casherNewName">الاسم الجديد:</label>
                            <input type="text" id="casherNewName" name="newName" value="${safeCasher}" placeholder="أدخل الاسم الجديد" required>
                        </div>
                        <div class="init-modal-field">
                            <label for="branch">الفرع:</label>
                            <select id="branch" name="branch" required>
                                @if (isset($branchs))
                                    @foreach ($branchs as $b)
                                        <option value="{{ $b->id }}" ${String(record.branch_id) === '{{ $b->id }}' ? 'selected' : ''}>{{ $b->branch }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات</button>
                    </form>
                `;
            } else if (type === "supplier") {
                formHtml = `
                    <form id="editForm" class="init-modal-form" action="{{ route('supplier.update') }}" method="POST">
                        @csrf
                        <h2><i class="fa-solid fa-truck-field"></i> تعديل بيانات المورد</h2>
                        <input type="hidden" id="supplierid" name="id" value="${escapeInitAttr(record.id)}">
                        <div class="init-modal-field">
                            <label for="supplier_oldname">الاسم السابق:</label>
                            <input type="text" id="supplier_oldname" name="oldName" value="${safeName}" disabled>
                        </div>
                        <div class="init-modal-field">
                            <label for="supplier_newname">الاسم الجديد:</label>
                            <input type="text" id="supplier_newname" name="newName" value="${safeName}" placeholder="أدخل الاسم الجديد" required>
                        </div>
                        <div class="init-modal-field">
                            <label for="supplier_tax_number">الرقم الضريبي:</label>
                            <input type="text" id="supplier_tax_number" name="tax_number" value="${safeTaxNumber}" placeholder="أدخل الرقم الضريبي للمورد">
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات</button>
                    </form>
                `;
            }

            modalFormContent.innerHTML = formHtml;
            if (typeof initAllSearchableSelects === 'function') {
                initAllSearchableSelects(modalFormContent);
            }
            modal.style.display = "block";
        }

        function closeModal() {
            modal.style.display = "none";
            modalFormContent.innerHTML = "";
        }

        function showToast(message) {
            const toast = document.getElementById("toast");
            toast.innerText = message;
            toast.classList.add("show");
            setTimeout(() => {
                toast.classList.remove("show");
            }, 2000);
        }

        function confirmDelete(id, pa) {
            if (confirm('هل أنت متأكد أنك تريد حذف هذا السجل؟')) {
                window.location.href = pa + id;
            }
        }

        function filterItemsTable() {
            const searchInput = document.getElementById('items-search-input');
            const deptFilter = document.getElementById('items-dept-filter');
            const filterText = (searchInput ? searchInput.value : '').toLowerCase().trim();
            const selectedDept = deptFilter ? deptFilter.value : '';
            const table = document.getElementById('categories-table');
            if (!table) return;
            const rows = table.getElementsByTagName('tr');

            for (let i = 1; i < rows.length; i++) {
                const row = rows[i];
                const rowDept = row.getAttribute('data-dept-id') || '';
                const cells = row.getElementsByTagName('td');
                let textMatch = false;

                if (filterText === '') {
                    textMatch = true;
                } else {
                    for (let j = 0; j < cells.length - 1; j++) {
                        if (cells[j] && cells[j].innerText.toLowerCase().indexOf(filterText) > -1) {
                            textMatch = true;
                            break;
                        }
                    }
                }

                const deptMatch = (selectedDept === '' || rowDept === selectedDept);
                row.style.display = (textMatch && deptMatch) ? '' : 'none';
            }
        }

        function prepareInventorySheet(mode = 'count') {
            const searchInput = document.getElementById('items-search-input');
            const deptFilter = document.getElementById('items-dept-filter');
            const filterText = (searchInput ? searchInput.value : '').toLowerCase().trim();
            const selectedDept = deptFilter ? deptFilter.value : '';
            const selectedDeptText = (deptFilter && selectedDept !== '')
                ? deptFilter.options[deptFilter.selectedIndex].text
                : 'جميع أقسام المخزون (باستثناء الخضار والفواكه والمصروفات)';

            const sourceTable = document.getElementById('categories-table');
            const targetThead = document.getElementById('inventory-sheet-thead');
            const targetTbody = document.getElementById('inventory-sheet-tbody');
            const titleEl = document.getElementById('inventory-sheet-title');
            if (!sourceTable || !targetTbody || !targetThead) return 0;

            if (mode === 'valuation') {
                titleEl.innerText = 'نموذج حساب قيمة مخزون آخر المدة';
                targetThead.innerHTML = `
                    <tr>
                        <th style="width: 82px;">القسم</th>
                        <th style="width: 45px;">م</th>
                        <th>الصنف</th>
                        <th style="width: 120px;">وحدة القياس</th>
                        <th style="width: 130px;">سعر الوحدة</th>
                        <th style="width: 150px;">الإجمالي</th>
                    </tr>
                `;
            } else {
                titleEl.innerText = 'نموذج جرد المخزون الفعلي';
                targetThead.innerHTML = `
                    <tr>
                        <th style="width: 82px;">القسم</th>
                        <th style="width: 45px;">م</th>
                        <th>الصنف</th>
                        <th style="width: 120px;">وحدة القياس</th>
                        <th style="width: 130px;">الكمية الفعلية</th>
                        <th style="width: 180px;">ملاحظات</th>
                    </tr>
                `;
            }

            targetTbody.innerHTML = '';
            const rows = Array.from(sourceTable.querySelectorAll('tbody tr'));
            const matchedItems = [];

            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            rows.forEach(row => {
                const rowDept = row.getAttribute('data-dept-id') || '';
                const parsedDeptSort = parseInt(row.getAttribute('data-dept-sort') ?? '', 10);
                const rowDeptSort = Number.isNaN(parsedDeptSort) ? 9999 : parsedDeptSort;
                const parsedDeptId = parseInt(rowDept, 10);
                const unitPrice = row.getAttribute('data-unit-price') || '';
                const cells = row.getElementsByTagName('td');
                if (cells.length < 4) return;

                const deptName = cells[2].innerText.trim() || 'غير مصنف';

                // استثناء قسم الخضار والفواكه (2) وقسم المصروفات العمومية والإدارية (10) وقسم المسحوبات والمصروفات المستحقة (29) افتراضياً إلا إذا تم اختياره صراحةً
                if (selectedDept === '') {
                    if (
                        rowDept === '2' ||
                        rowDept === '10' ||
                        rowDept === '29' ||
                        deptName.includes('خضار') ||
                        deptName.includes('مصروفات') ||
                        deptName.includes('مسحوبات')
                    ) {
                        return;
                    }
                } else if (rowDept !== selectedDept) {
                    return;
                }

                if (filterText !== '') {
                    let matched = false;
                    for (let j = 0; j < 4; j++) {
                        if (cells[j] && cells[j].innerText.toLowerCase().indexOf(filterText) > -1) {
                            matched = true;
                            break;
                        }
                    }
                    if (!matched) return;
                }

                matchedItems.push({
                    id: parseInt(cells[0].innerText.trim(), 10) || 0,
                    deptId: Number.isNaN(parsedDeptId) ? 9999 : parsedDeptId,
                    deptSort: rowDeptSort,
                    deptName: deptName,
                    name: cells[1].innerText.trim(),
                    unit: cells[3].innerText.trim(),
                    unitPrice: unitPrice
                });
            });

            matchedItems.sort((a, b) => {
                if (a.deptSort !== b.deptSort) return a.deptSort - b.deptSort;
                if (a.deptId !== b.deptId) return a.deptId - b.deptId;
                return a.id - b.id;
            });

            const deptGroups = [];
            matchedItems.forEach(item => {
                const lastGroup = deptGroups[deptGroups.length - 1];
                if (!lastGroup || lastGroup.deptId !== item.deptId) {
                    deptGroups.push({
                        deptId: item.deptId,
                        deptName: item.deptName,
                        items: [item]
                    });
                } else {
                    lastGroup.items.push(item);
                }
            });

            let count = 0;

            deptGroups.forEach((group, groupIndex) => {
                if (groupIndex > 0) {
                    for (let r = 0; r < 2; r++) {
                        const emptyTr = document.createElement('tr');
                        emptyTr.innerHTML = `
                            <td style="height: 26px;">&nbsp;</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        `;
                        targetTbody.appendChild(emptyTr);
                    }
                }

                const isGrayDept = (groupIndex % 2) === 1;
                const rowBgColor = isGrayDept ? '#f1f5f9' : '#ffffff';
                const deptCellBgColor = isGrayDept ? '#e2e8f0' : '#ffffff';
                const groupRowSpan = group.items.length;

                group.items.forEach((item, itemIdx) => {
                    count++;
                    const tr = document.createElement('tr');
                    tr.style.backgroundColor = rowBgColor;

                    const deptCellHtml = itemIdx === 0
                        ? `<td class="inv-sheet-dept-cell" rowspan="${groupRowSpan}" style="width: 82px; font-weight: bold; text-align: center; vertical-align: middle; background-color: ${deptCellBgColor};">${escapeHtml(group.deptName)}</td>`
                        : '';

                    if (mode === 'valuation') {
                        const formattedUnitPrice = item.unitPrice !== ''
                            ? parseFloat(item.unitPrice).toFixed(2)
                            : '';
                        tr.innerHTML = `
                            ${deptCellHtml}
                            <td>${count}</td>
                            <td style="text-align: right; font-weight: 600;">${escapeHtml(item.name)}</td>
                            <td>${escapeHtml(item.unit)}</td>
                            <td style="font-weight: bold; color: #0056b3;">${formattedUnitPrice}</td>
                            <td></td>
                        `;
                    } else {
                        tr.innerHTML = `
                            ${deptCellHtml}
                            <td>${count}</td>
                            <td style="text-align: right; font-weight: 600;">${escapeHtml(item.name)}</td>
                            <td>${escapeHtml(item.unit)}</td>
                            <td></td>
                            <td></td>
                        `;
                    }
                    targetTbody.appendChild(tr);
                });
            });

            document.getElementById('inventory-sheet-dept-label').innerText = selectedDeptText;
            document.getElementById('inventory-sheet-date-label').innerText = new Date().toISOString().split('T')[0];
            document.getElementById('inventory-sheet-count-label').innerText = count;

            return count;
        }

        function printInventorySheet(mode = 'count') {
            const count = prepareInventorySheet(mode);
            if (count === 0) {
                alert('لا توجد أصناف مطابقة للطباعة.');
                return;
            }
            window.print();
        }

        function exportInventorySheet(mode = 'count') {
            const count = prepareInventorySheet(mode);
            if (count === 0) {
                alert('لا توجد أصناف مطابقة للتصدير.');
                return;
            }
            const todayStr = new Date().toISOString().split('T')[0];
            const filePrefix = mode === 'valuation'
                ? 'نموذج_حساب_قيمة_مخزون_آخر_المدة'
                : 'نموذج_جرد_المخزون';
            exportTableToExcel('inventory-sheet-table', `${filePrefix}_${todayStr}`);
        }

        closeBtn.onclick = closeModal;
        window.onclick = function(event) {
            if (event.target === modal) {
                closeModal();
            }
        };

        function openModal1(type) {
            let formHtml = "";
            if (type === "branch_add") {
                formHtml = `
                    <form method="POST" class="init-modal-form" action="{{ route('branch.store') }}">
                        @csrf
                        <h3><i class="fa-solid fa-store"></i> إضافة فرع جديد</h3>
                        <div class="init-modal-field">
                            <label for="branch_name">اسم الفرع:</label>
                            <input type="text" id="branch_name" name="branch_name" placeholder="أدخل اسم الفرع" required>
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-plus"></i> إضافة الفرع</button>
                    </form>
                `;
            } else if (type === "account_add") {
                formHtml = `
                    <form action="{{ route('account.store') }}" class="init-modal-form" method="POST">
                        @csrf
                        <h3><i class="fa-solid fa-building-columns"></i> إضافة حساب (صندوق / بنك)</h3>
                        <div class="init-modal-field">
                            <label for="account">اسم الحساب:</label>
                            <input type="text" id="account" name="account_name" placeholder="مثال: صندوق الفرع أو بنك الراجحي" required>
                        </div>
                        <div class="init-modal-grid-2">
                            <div class="init-modal-field">
                                <label for="branch">الفرع:</label>
                                <select id="branch" name="branch" required>
                                    @if (isset($branchs))
                                        @foreach ($branchs as $bc)
                                            <option value="{{ $bc->id }}">{{ $bc->branch }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="init-modal-field">
                                <label for="type">نوع الحساب:</label>
                                <select id="type" name="type" required>
                                    <option value="box">صندوق</option>
                                    <option value="bank">بنك</option>
                                </select>
                            </div>
                        </div>
                        <div class="init-modal-field">
                            <label for="opening_balance">الرصيد الافتتاحي:</label>
                            <input type="number" step="0.01" id="opening_balance" name="opening_balance" value="0" required>
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-plus"></i> إضافة الحساب</button>
                    </form>
                `;
            } else if (type === "department_add") {
                formHtml = `
                    <form action="{{ route('department.store') }}" class="init-modal-form" method="POST">
                        @csrf
                        <h3><i class="fa-solid fa-layer-group"></i> إضافة قسم جديد</h3>
                        <div class="init-modal-field">
                            <label for="department_name">اسم القسم:</label>
                            <input type="text" id="department_name" name="department_name" placeholder="أدخل اسم القسم" required>
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-plus"></i> إضافة القسم</button>
                    </form>
                `;
            } else if (type === "unit_add") {
                formHtml = `
                    <form action="{{ route('unit.store') }}" class="init-modal-form" method="POST">
                        @csrf
                        <h3><i class="fa-solid fa-scale-balanced"></i> إضافة وحدة قياس</h3>
                        <div class="init-modal-field">
                            <label for="unit_name">اسم وحدة القياس:</label>
                            <input type="text" id="unit_name" name="unit_name" placeholder="مثال: كيلو، كرتون، علبة" required>
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-plus"></i> إضافة الوحدة</button>
                    </form>
                `;
            } else if (type === "category_add") {
                formHtml = `
                    <form action="{{ route('items.store') }}" class="init-modal-form" method="POST">
                        @csrf
                        <h3><i class="fa-solid fa-boxes-stacked"></i> إضافة صنف جديد</h3>
                        <div class="init-modal-field">
                            <label for="category-name">اسم الصنف:</label>
                            <input type="text" id="category-name" name="category_name" placeholder="أدخل اسم الصنف" required>
                        </div>
                        <div class="init-modal-grid-2">
                            <div class="init-modal-field">
                                <label for="department_id">القسم:</label>
                                <select id="department_id" name="department_id" required>
                                    <option value="">-- اختر القسم --</option>
                                    @if (isset($departments))
                                        @foreach ($departments as $dept)
                                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="init-modal-field">
                                <label for="unit_id">وحدة القياس:</label>
                                <select id="unit_id" name="unit_id">
                                    <option value="">-- اختر وحدة القياس --</option>
                                    @if (isset($units))
                                        @foreach ($units as $unit)
                                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>
                        <div class="init-modal-field">
                            <label for="unit_price">سعر الوحدة المسجل (قبل الضريبة):</label>
                            <input type="number" step="any" min="0" id="unit_price" name="unit_price" placeholder="اختياري">
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-plus"></i> إضافة الصنف</button>
                    </form>
                `;
            } else if (type === "cashir_add") {
                formHtml = `
                    <form action="{{ route('casher.store') }}" class="init-modal-form" method="POST">
                        @csrf
                        <h3><i class="fa-solid fa-cash-register"></i> إضافة كاشير جديد</h3>
                        <div class="init-modal-field">
                            <label for="casher">اسم الكاشير:</label>
                            <input type="text" id="casher" name="casher" placeholder="أدخل اسم الكاشير" required>
                        </div>
                        <div class="init-modal-field">
                            <label for="branch">الفرع:</label>
                            <select id="branch" name="branch" required>
                                @if (isset($branchs))
                                    @foreach ($branchs as $b)
                                        <option value="{{ $b->id }}">{{ $b->branch }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-plus"></i> إضافة الكاشير</button>
                    </form>
                `;
            } else if (type === "supplier_add") {
                formHtml = `
                    <form action="{{ route('supplier.store') }}" class="init-modal-form" method="POST">
                        @csrf
                        <h3><i class="fa-solid fa-truck-field"></i> إضافة مورد جديد</h3>
                        <div class="init-modal-field">
                            <label for="supplier">اسم المورد:</label>
                            <input type="text" id="supplier" name="supplier" placeholder="أدخل اسم المورد" required>
                        </div>
                        <div class="init-modal-field">
                            <label for="tax_number">الرقم الضريبي:</label>
                            <input type="text" id="tax_number" name="tax_number" placeholder="اختياري (15 رقماً)">
                        </div>
                        <div class="init-modal-grid-2">
                            <div class="init-modal-field">
                                <label for="debt">المدين (رصيد افتتاحي):</label>
                                <input type="number" step="0.01" id="debt" name="debt" value="0" required>
                            </div>
                            <div class="init-modal-field">
                                <label for="credit">الدائن (رصيد افتتاحي):</label>
                                <input type="number" step="0.01" id="credit" name="credit" value="0" required>
                            </div>
                        </div>
                        <button type="submit" class="init-modal-submit"><i class="fa-solid fa-plus"></i> إضافة المورد</button>
                    </form>
                `;
            }

            modalFormContent.innerHTML = formHtml;
            modal.style.display = "block";
        }
    </script>
@endsection
