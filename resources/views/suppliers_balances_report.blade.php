@extends('include.app')
@section('title')
    التقرير التجميعي لأرصدة الموردين
@endsection

@section('page')
    التقرير التجميعي لأرصدة الموردين (الرصيد ≠ 0)
@endsection

@section('main')
    <style>
        .sup-bal-filter-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 12px;
        }

        .sup-bal-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 180px;
        }

        .sup-bal-field label {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin: 0;
        }

        .sup-bal-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
            gap: 12px;
            margin: 14px 0 18px;
        }

        .sup-bal-kpi-card {
            background: #f8fafc;
            border: 1px solid #dbe4f0;
            border-radius: 10px;
            padding: 12px 14px;
            text-align: center;
        }

        .sup-bal-kpi-card span {
            display: block;
            font-size: 12.5px;
            color: #64748b;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .sup-bal-kpi-card strong {
            font-size: 18px;
            color: #0f172a;
            direction: ltr;
            display: inline-block;
        }

        .statement-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 13.5px;
        }

        .statement-table th,
        .statement-table td {
            border: 1px solid #cbd5e1;
            padding: 9px 8px;
            text-align: center;
            vertical-align: middle;
        }

        .statement-table thead th {
            background-color: #1e3a8a;
            color: #ffffff !important;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }

        .statement-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .statement-table tbody tr:hover {
            background-color: #eff6ff;
        }

        .statement-table tfoot th,
        .statement-table tfoot td {
            background-color: #e2e8f0;
            color: #0f172a !important;
            font-weight: 800;
            font-size: 14px;
            border-top: 2px solid #1e3a8a;
        }

        .num-ltr {
            direction: ltr;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .amt-owed-to { color: #dc2626; }
        .amt-owed-by { color: #15803d; }
        .amt-neutral { color: #1d4ed8; }

        .sup-status-badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-owed-to { background: #fee2e2; color: #991b1b; }
        .status-owed-by { background: #dcfce7; color: #166534; }

        .btn-open-stmt {
            background: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-open-stmt:hover {
            background: #1d4ed8;
        }

        @media print {
            .no-print,
            .btn-toolbar,
            .sup-bal-filter-bar,
            .no-print-col {
                display: none !important;
            }
        }
    </style>

    <div class="btn-toolbar no-print">
        <button class="print_btn btn-print-action" onclick="window.print()">
            <i class="fa-solid fa-print"></i> طباعة التقرير
        </button>
        <button class="print_btn btn-excel-action"
            onclick="exportTableToExcel('suppliers-balances-table', 'تقرير_أرصدة_الموردين_{{ $dateTo ?? date('Y-m-d') }}')">
            <i class="fa-solid fa-file-excel"></i> تصدير إكسل
        </button>
        <button class="print_btn btn-back-action" onclick="window.location.href='{{ route('reports.index') }}'">
            <i class="fa-solid fa-arrow-right"></i> عودة للتقارير
        </button>
    </div>

    <form action="{{ route('reports.suppliers_balances') }}" method="GET" class="sup-bal-filter-bar no-print">
        <div class="sup-bal-field" style="min-width: 230px;">
            <label for="filter_balance_type">حالة الرصيد:</label>
            <select name="balance_type" id="filter_balance_type">
                <option value="all" {{ $balanceType === 'all' ? 'selected' : '' }}>الكل (الرصيد ≠ 0)</option>
                <option value="owed_to_supplier" {{ $balanceType === 'owed_to_supplier' ? 'selected' : '' }}>مستحق للموردين فقط (دائن)</option>
                <option value="owed_by_supplier" {{ $balanceType === 'owed_by_supplier' ? 'selected' : '' }}>مستحق على الموردين فقط (مدين)</option>
            </select>
        </div>
        <div class="sup-bal-field">
            <label for="filter_date_to">حتى تاريخ (اختياري):</label>
            <input type="date" name="date_to" id="filter_date_to" value="{{ $dateTo ?? '' }}" data-allow-empty="1">
        </div>
        <button type="submit" class="btn btn-primary" style="padding: 9px 18px; border-radius: 6px;">
            <i class="fa-solid fa-rotate"></i> تحديث التقرير
        </button>
        @if ($dateTo !== null || $balanceType !== 'all')
            <a href="{{ route('reports.suppliers_balances') }}" class="btn btn-secondary" style="padding: 9px 14px; border-radius: 6px; text-decoration: none;">
                <i class="fa-solid fa-rotate-left"></i> الرصيد الحالي (الكل)
            </a>
        @endif
    </form>

    <div class="page-border printable-content">
        @include('components.report-header')

        <h2 style="text-align: center; margin-bottom: 12px; color: #1e293b;">
            <i class="fa-solid fa-users-rectangle" style="color: #b45309;"></i>
            التقرير التجميعي لأرصدة الموردين (الرصيد لا يساوي صفر)
        </h2>

        <div class="report-meta">
            <div class="report-meta-item">
                <span>نطاق التقرير:</span>
                <strong>
                    @if ($balanceType === 'owed_to_supplier')
                        الموردون المستحق لهم رصيد (دائن)
                    @elseif ($balanceType === 'owed_by_supplier')
                        الموردون المستحق عليهم رصيد (مدين)
                    @else
                        جميع الموردين ذوي الرصيد غير الصفري
                    @endif
                </strong>
            </div>
            <div class="report-meta-item">
                <span>الرصيد كما في:</span>
                <strong>{{ $dateTo ? $dateTo : 'الرصيد الحالي (' . date('Y-m-d') . ')' }}</strong>
            </div>
            <div class="report-meta-item">
                <span>عدد الموردين:</span>
                <strong>{{ $totals['count'] }} مورد</strong>
            </div>
            <div class="report-meta-item">
                <span>تاريخ الطباعة:</span>
                <strong>{{ date('Y-m-d H:i') }}</strong>
            </div>
        </div>

        <div class="sup-bal-kpi-grid">
            <div class="sup-bal-kpi-card">
                <span>عدد الموردين (رصيد ≠ 0)</span>
                <strong style="color: #1e3a8a;">{{ $totals['count'] }}</strong>
            </div>
            <div class="sup-bal-kpi-card">
                <span>إجمالي المستحق للموردين (دائن) — {{ $totals['owed_to_count'] }} مورد</span>
                <strong style="color: #dc2626;">{{ number_format($totals['total_owed_to_suppliers'], 2) }}</strong>
            </div>
            <div class="sup-bal-kpi-card">
                <span>إجمالي المستحق على الموردين (مدين) — {{ $totals['owed_by_count'] }} مورد</span>
                <strong style="color: #15803d;">{{ number_format($totals['total_owed_by_suppliers'], 2) }}</strong>
            </div>
            <div class="sup-bal-kpi-card">
                <span>صافي أرصدة الموردين</span>
                <strong style="color: {{ $totals['net_balance'] < 0 ? '#dc2626' : '#15803d' }};">
                    {{ number_format($totals['net_balance'], 2) }}
                </strong>
            </div>
        </div>

        <div class="no-print" style="margin-bottom: 10px;">
            <input type="text" class="search-input" placeholder="بحث سريع باسم المورد أو الرقم الضريبي..."
                onkeyup="searchTable(this, 'suppliers-balances-table')">
        </div>

        <table class="statement-table" id="suppliers-balances-table">
            <thead>
                <tr>
                    <th style="width: 44px;" onclick="sortTable(0, 'suppliers-balances-table')">#</th>
                    <th style="min-width: 190px;" onclick="sortTable(1, 'suppliers-balances-table')">اسم المورد</th>
                    <th style="width: 135px;" onclick="sortTable(2, 'suppliers-balances-table')">الرقم الضريبي</th>
                    <th style="width: 115px;" onclick="sortTable(3, 'suppliers-balances-table')">إجمالي المدين (سداد)</th>
                    <th style="width: 115px;" onclick="sortTable(4, 'suppliers-balances-table')">إجمالي الدائن (فواتير)</th>
                    <th style="width: 120px;" onclick="sortTable(5, 'suppliers-balances-table')">مستحق للمورد (دائن)</th>
                    <th style="width: 120px;" onclick="sortTable(6, 'suppliers-balances-table')">مستحق على المورد (مدين)</th>
                    <th style="width: 120px;" onclick="sortTable(7, 'suppliers-balances-table')">صافي الرصيد</th>
                    <th style="width: 135px;" onclick="sortTable(8, 'suppliers-balances-table')">الحالة</th>
                    <th class="no-print-col" style="width: 95px;">كشف حساب</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($supplierRows as $idx => $row)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td style="text-align: right; font-weight: 700;">{{ $row['name'] }}</td>
                        <td style="direction: ltr;">{{ $row['tax_number'] }}</td>
                        <td class="num-ltr">{{ number_format($row['debt'], 2) }}</td>
                        <td class="num-ltr">{{ number_format($row['credit'], 2) }}</td>
                        <td class="num-ltr amt-owed-to">
                            {{ $row['owed_to_supplier'] > 0 ? number_format($row['owed_to_supplier'], 2) : '-' }}
                        </td>
                        <td class="num-ltr amt-owed-by">
                            {{ $row['owed_by_supplier'] > 0 ? number_format($row['owed_by_supplier'], 2) : '-' }}
                        </td>
                        <td class="num-ltr {{ $row['is_owed_to_supplier'] ? 'amt-owed-to' : 'amt-owed-by' }}">
                            {{ number_format($row['balance'], 2) }}
                        </td>
                        <td>
                            <span class="sup-status-badge {{ $row['is_owed_to_supplier'] ? 'status-owed-to' : 'status-owed-by' }}">
                                {{ $row['status_label'] }}
                            </span>
                        </td>
                        <td class="no-print-col">
                            <form action="{{ route('reports.supplier_statement') }}" method="POST" style="margin: 0;">
                                @csrf
                                <input type="hidden" name="supplier_id" value="{{ $row['id'] }}">
                                <input type="hidden" name="date_from" value="{{ date('Y-01-01') }}">
                                <input type="hidden" name="date_to" value="{{ $dateTo ?? date('Y-m-d') }}">
                                <button type="submit" class="btn-open-stmt">
                                    <i class="fa-solid fa-file-invoice-dollar"></i> كشف
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="padding: 24px; color: #64748b;">
                            لا يوجد موردون برصيد غير صفري ضمن التصفية المحددة.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (! empty($supplierRows))
                <tfoot>
                    <tr>
                        <th colspan="3" style="text-align: right;">الإجمالي الكلي ({{ $totals['count'] }} مورد):</th>
                        <th class="num-ltr">{{ number_format($totals['total_debt'], 2) }}</th>
                        <th class="num-ltr">{{ number_format($totals['total_credit'], 2) }}</th>
                        <th class="num-ltr amt-owed-to">{{ number_format($totals['total_owed_to_suppliers'], 2) }}</th>
                        <th class="num-ltr amt-owed-by">{{ number_format($totals['total_owed_by_suppliers'], 2) }}</th>
                        <th class="num-ltr {{ $totals['net_balance'] < 0 ? 'amt-owed-to' : 'amt-owed-by' }}">
                            {{ number_format($totals['net_balance'], 2) }}
                        </th>
                        <th>-</th>
                        <th class="no-print-col"></th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endsection
