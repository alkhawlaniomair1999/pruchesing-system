@extends('include.app')
@section('title')
    ملخص قائمة الدخل المختصرة
@endsection

@section('page')
    تقرير ملخص قائمة الدخل المختصرة
@endsection

@section('main')
    <style>
        .page-border {
            max-width: 820px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        }

        .brief-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            font-size: 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            overflow: hidden;
        }

        .brief-table th,
        .brief-table td {
            border: 1px solid #cbd5e1;
            padding: 11px 14px;
            text-align: center;
        }

        .brief-table .table-main-header th {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%) !important;
            color: #ffffff !important;
            font-size: 17px;
            font-weight: 700;
            padding: 12px;
        }

        .brief-table .table-sub-header th {
            background-color: #f1f5f9 !important;
            color: #1e293b !important;
            font-size: 14.5px;
            font-weight: 700;
        }

        .brief-table tbody tr {
            background-color: #ffffff;
        }

        .brief-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .brief-table .row-revenue td {
            background-color: #eff6ff !important;
            color: #1e3a8a;
            font-weight: 700;
        }

        .brief-table .row-expense td {
            color: #0f172a;
            font-weight: 600;
        }

        .brief-table .row-expense .val-expense {
            color: #dc2626;
            font-weight: 700;
            direction: ltr;
        }

        .brief-table .row-gross-profit td {
            background-color: #0f766e !important;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 16px;
        }

        .brief-table .row-net-profit td {
            background-color: #15803d !important;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 16.5px;
        }

        .section-banner {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: #ffffff;
            text-align: center;
            padding: 10px 16px;
            font-size: 16.5px;
            font-weight: 700;
            border-radius: 8px;
            margin: 22px 0 12px 0;
        }

        .ltr-num {
            direction: ltr;
            font-weight: 700;
        }

        .inline-filter-form {
            display: flex;
            align-items: flex-end;
            gap: 10px;
            flex-wrap: wrap;
            background: #fff;
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            max-width: 820px;
            margin: 0 auto 15px auto;
        }

        .inline-filter-form .field-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .inline-filter-form label {
            font-size: 12.5px;
            font-weight: 700;
        }

        @media print {
            .inline-filter-form {
                display: none !important;
            }
        }
    </style>

    <form action="{{ route('reports.income_statement_brief') }}" method="POST" class="inline-filter-form">
        @csrf
        <div class="field-group">
            <label for="date_from">من تاريخ:</label>
            <input type="date" name="date_from" id="date_from" value="{{ $dateFrom }}" required>
        </div>
        <div class="field-group">
            <label for="date_to">إلى تاريخ:</label>
            <input type="date" name="date_to" id="date_to" value="{{ $dateTo }}" required>
        </div>
        <div class="field-group">
            <label>مبيعات الكواشير ق.ض (تلقائي):</label>
            <input type="text" value="{{ number_format($salesRevenue, 2) }}" disabled>
        </div>
        <div class="field-group">
            <label for="other_revenue">إيرادات أخرى:</label>
            <input type="number" step="0.01" min="0" name="other_revenue" id="other_revenue" value="{{ $otherRevenue }}">
        </div>
        <div class="field-group">
            <label for="casher_plus">زيادة الكاشير:</label>
            <input type="number" step="0.01" min="0" name="casher_plus" id="casher_plus" value="{{ $casherPlus }}">
        </div>
        <button type="submit" class="print_btn btn-print-action" style="padding: 8px 16px; margin-bottom: 0;">
            <i class="fa-solid fa-rotate"></i> تحديث
        </button>
    </form>

    <div class="btn-toolbar" style="max-width: 820px; margin: 0 auto 15px auto; justify-content: space-between;">
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button class="print_btn btn-print-action" onclick="window.print()">
                <i class="fa-solid fa-print"></i> طباعة الملخص
            </button>
            <button class="print_btn btn-excel-action"
                onclick="exportTableToExcel('brief-income-export', 'ملخص_قائمة_الدخل_{{ $dateFrom }}_{{ $dateTo }}')">
                <i class="fa-solid fa-file-excel"></i> تصدير إكسل
            </button>
            <form action="{{ route('reports.income_statement_summary') }}" method="POST" style="display: inline;">
                @csrf
                <input type="hidden" name="date_from" value="{{ $dateFrom }}">
                <input type="hidden" name="date_to" value="{{ $dateTo }}">
                <input type="hidden" name="sales_revenue" value="{{ $salesRevenue }}">
                <input type="hidden" name="other_revenue" value="{{ $otherRevenue }}">
                <input type="hidden" name="casher_plus" value="{{ $casherPlus }}">
                <button type="submit" class="print_btn" style="background-color: #0d9488;">
                    <i class="fa-solid fa-layer-group"></i> التجميعية حسب القسم
                </button>
            </form>
            <form action="{{ route('reports.income_statement') }}" method="POST" style="display: inline;">
                @csrf
                <input type="hidden" name="date_from" value="{{ $dateFrom }}">
                <input type="hidden" name="date_to" value="{{ $dateTo }}">
                <input type="hidden" name="sales_revenue" value="{{ $salesRevenue }}">
                <input type="hidden" name="other_revenue" value="{{ $otherRevenue }}">
                <input type="hidden" name="casher_plus" value="{{ $casherPlus }}">
                <button type="submit" class="print_btn" style="background-color: #6f42c1;">
                    <i class="fa-solid fa-list-ul"></i> التفصيلية
                </button>
            </form>
        </div>
        <button class="print_btn btn-back-action" onclick="window.location.href='{{ route('reports.index') }}'">
            <i class="fa-solid fa-arrow-right"></i> عودة للتقارير
        </button>
    </div>

    <div class="page-border printable-content" id="brief-income-export">
        @include('components.report-header')

        {{-- الجدول الأول: ملخص قائمة الدخل --}}
        <table class="brief-table">
            <thead>
                <tr class="table-main-header">
                    <th colspan="3">ملخص قائمة الدخل عن شهر ({{ $monthNameAr }}) {{ $year }}م</th>
                </tr>
                <tr class="table-sub-header">
                    <th style="width: 46%;">البيان</th>
                    <th style="width: 32%;">المبلغ</th>
                    <th style="width: 22%;">النسبة</th>
                </tr>
            </thead>
            <tbody>
                <tr class="row-revenue">
                    <td>الإيرادات (ق.ض)</td>
                    <td class="ltr-num">{{ number_format($totalSales, 2) }}</td>
                    <td class="ltr-num">100.00%</td>
                </tr>
                <tr class="row-expense">
                    <td>تكلفة البضاعة المباعة</td>
                    <td class="val-expense">{{ number_format($totalCogs, 2) }}</td>
                    <td class="val-expense">{{ number_format($cogsSalesPercent, 2) }}%</td>
                </tr>
                <tr class="row-gross-profit">
                    <td>مجمل الربح</td>
                    <td class="ltr-num">{{ number_format($grossProfit, 2) }}</td>
                    <td class="ltr-num">{{ number_format($grossProfitPercent, 2) }}%</td>
                </tr>
                <tr class="row-expense">
                    <td>المصروفات العمومية والإدارية</td>
                    <td class="val-expense">{{ number_format($totalGaExpenses, 2) }}</td>
                    <td class="val-expense">{{ number_format($gaSalesPercent, 2) }}%</td>
                </tr>
                <tr class="row-net-profit">
                    <td>صافي الربح</td>
                    <td class="ltr-num">{{ number_format($netProfit, 2) }}</td>
                    <td class="ltr-num">{{ number_format($netProfitPercent, 2) }}%</td>
                </tr>
            </tbody>
        </table>

        {{-- الجدول الثاني: تقسيم الربح --}}
        <table class="brief-table">
            <thead>
                <tr class="table-sub-header">
                    <th style="width: 46%;">تقسيم الربح</th>
                    <th style="width: 22%;">النسبة</th>
                    <th style="width: 32%;">المبلغ</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="font-weight: 700;">نسبة التشغيل</td>
                    <td class="ltr-num" style="color: #2563eb;">10.00%</td>
                    <td class="ltr-num" style="color: #0f172a;">SAR {{ number_format($operatingShare, 2) }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">جبران</td>
                    <td class="ltr-num" style="color: #2563eb;">45.00%</td>
                    <td class="ltr-num" style="color: #0f172a;">SAR {{ number_format($jibranShare, 2) }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">فهد</td>
                    <td class="ltr-num" style="color: #2563eb;">45.00%</td>
                    <td class="ltr-num" style="color: #0f172a;">SAR {{ number_format($fahadShare, 2) }}</td>
                </tr>
            </tbody>
        </table>

        {{-- الجدول الثالث: الصافي بعد خصم الضيافة --}}
        <div class="section-banner">الصافي بعد خصم الضيافة</div>

        <table class="brief-table">
            <thead>
                <tr class="table-sub-header">
                    <th style="width: 46%;">البيان</th>
                    <th style="width: 22%;">مصروف الضيافة</th>
                    <th style="width: 32%;">الصافي بعد خصم الضيافة</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="font-weight: 700;">جبران</td>
                    <td class="ltr-num" style="color: #dc2626;">{{ number_format($jibranHospitality, 2) }}</td>
                    <td class="ltr-num" style="color: #15803d; font-size: 15.5px;">SAR {{ number_format($jibranNetAfterHospitality, 2) }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">مصروف ضيافة د فهد ظفران</td>
                    <td class="ltr-num" style="color: #dc2626;">{{ number_format($fahadHospitality, 2) }}</td>
                    <td class="ltr-num" style="color: #15803d; font-size: 15.5px;">SAR {{ number_format($fahadNetAfterHospitality, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
@endsection
