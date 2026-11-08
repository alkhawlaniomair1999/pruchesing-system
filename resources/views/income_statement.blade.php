@extends('include.app')
@section('title')
    قائمة الأرباح والخسائر - مفصلة
@endsection

@section('page')
    تقرير قائمة الدخل التفصيلية
@endsection

@section('main')
    <style>
        .page-border {
            max-width: 950px;
        }

        .statement-banner {
            border: 2px solid #000;
            margin-bottom: 16px;
            text-align: center;
        }

        .statement-banner .title-bar {
            background-color: #c5d6d8;
            padding: 10px;
            font-size: 20px;
            font-weight: bold;
            border-bottom: 2px solid #000;
            color: #000;
        }

        .statement-banner .period-bar {
            background-color: #fff;
            padding: 8px;
            font-size: 18px;
            font-weight: bold;
            color: #000;
        }

        .section-badge {
            background-color: #b7ccce;
            color: #000;
            padding: 8px 16px;
            font-size: 17px;
            font-weight: bold;
            margin: 16px 0 10px 0;
            border-right: 5px solid #1f4e5f;
            text-align: right;
        }

        .income-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 14px;
        }

        .income-table th,
        .income-table td {
            border: 1px solid #9db2b5;
            padding: 7px 12px;
            text-align: center;
        }

        .income-table .dept-title-row th {
            background-color: #215161 !important;
            color: #fff !important;
            font-size: 16px;
            font-weight: bold;
            padding: 9px;
            text-align: center;
        }

        .income-table tbody tr {
            background-color: #b9cdd0;
        }

        .income-table tbody tr:nth-child(even) {
            background-color: #aec4c7;
        }

        .income-table td.item-name-cell {
            font-weight: 600;
            color: #000;
            width: 50%;
        }

        .income-table td.amount-cell {
            font-weight: bold;
            color: #000;
            width: 25%;
            direction: ltr;
        }

        .income-table td.percent-cell {
            font-weight: bold;
            color: #000;
            width: 25%;
            direction: ltr;
        }

        .income-table tr.subtotal-row td,
        .income-table tr.subtotal-row th {
            background-color: #d4e2ba !important;
            font-weight: bold;
            font-size: 15px;
            border-top: 2px solid #555;
            border-bottom: 2px solid #555;
        }

        .income-table tr.subtotal-row .red-text {
            color: #c00000 !important;
            direction: ltr;
        }

        .major-summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 16px;
            margin: 10px 0;
            font-size: 17px;
            font-weight: bold;
            border: 1px solid #333;
        }

        .major-summary-row.light-olive {
            background-color: #c4be97;
            color: #000;
        }

        .major-summary-row.dark-olive {
            background-color: #494529;
            color: #fff;
        }

        .btn-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
            max-width: 950px;
            margin-left: auto;
            margin-right: auto;
        }

        .print_btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            font-size: 15px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            color: #fff;
            width: auto;
            height: auto;
        }

        .btn-print-action {
            background-color: #007bff;
        }

        .btn-excel-action {
            background-color: #28a745;
        }

        .btn-back-action {
            background-color: #6c757d;
        }

        .inline-filter-form {
            display: flex;
            align-items: flex-end;
            gap: 10px;
            flex-wrap: wrap;
            background: #fff;
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid #ddd;
            max-width: 950px;
            margin: 0 auto 15px auto;
        }

        .inline-filter-form .field-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .inline-filter-form label {
            font-size: 13px;
            font-weight: bold;
        }

        .inline-filter-form input {
            padding: 7px 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
        }

        @media print {
            body * {
                visibility: hidden;
            }
            .printable-content,
            .printable-content * {
                visibility: visible;
            }
            .printable-content {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                max-width: 100%;
                margin: 0;
                padding: 10px;
                border: 2px solid #000;
            }
            .btn-toolbar,
            .inline-filter-form,
            nav,
            .sidebar,
            header,
            .navbar {
                display: none !important;
            }
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>

    {{-- شريط تعديل الفترة والمبيعات السريع --}}
    <form action="{{ route('reports.income_statement') }}" method="POST" class="inline-filter-form">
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
            <label for="sales_revenue">إيرادات المبيعات (ق.ض):</label>
            <input type="number" step="0.01" min="0" name="sales_revenue" id="sales_revenue" value="{{ $salesRevenue }}" required>
        </div>
        <div class="field-group">
            <label for="other_revenue">إيرادات أخرى:</label>
            <input type="number" step="0.01" min="0" name="other_revenue" id="other_revenue" value="{{ $otherRevenue }}">
        </div>
        <div class="field-group">
            <label for="casher_plus">زيادة الكاشير:</label>
            <input type="number" step="0.01" min="0" name="casher_plus" id="casher_plus" value="{{ $casherPlus }}">
        </div>
        <button type="submit" class="print_btn btn-print-action" style="padding: 8px 16px;">
            <i class="fa-solid fa-rotate"></i> تحديث التقرير
        </button>
    </form>

    <div class="btn-toolbar">
        <div style="display: flex; gap: 10px;">
            <button class="print_btn btn-print-action" onclick="window.print()">
                <i class="fa-solid fa-print"></i> طباعة التقرير
            </button>
            <button class="print_btn btn-excel-action" onclick="exportTableToExcel('income-statement-table', 'قائمة_الدخل_التفصيلية_{{ $dateFrom }}_{{ $dateTo }}')">
                <i class="fa-solid fa-file-excel"></i> تصدير إكسل
            </button>
        </div>
        <button class="print_btn btn-back-action" onclick="window.location.href='{{ route('reports.index') }}'">
            <i class="fa-solid fa-arrow-right"></i> عودة للتقارير
        </button>
    </div>

    <div class="page-border printable-content">
        {{-- الترويسة الرسمية للنظام --}}
        @include('components.report-header')

        {{-- عنوان القائمة والفترة --}}
        <div class="statement-banner">
            <div class="title-bar">
                قائمة الأرباح والخسائر لمطعم {{ $appSettings->company_name ?? 'ياز' }} - مفصلة
            </div>
            <div class="period-bar">
                عن الفترة من {{ \Carbon\Carbon::parse($dateFrom)->format('j/n/Y') }} وحتى {{ \Carbon\Carbon::parse($dateTo)->format('j/n/Y') }}
            </div>
        </div>

        <table class="income-table" id="income-statement-table">
            <tbody>
                {{-- أولاً: الإيرادات --}}
                <tr>
                    <td colspan="3" class="section-badge" style="background-color: #b7ccce; text-align: right; font-size: 17px; font-weight: bold;">
                        الايــــــــــــــــــــرادات
                    </td>
                </tr>
                <tr>
                    <td class="item-name-cell">إيرادات المبيعات ق.ض</td>
                    <td class="amount-cell">{{ number_format($salesRevenue, 2) }}</td>
                    <td class="percent-cell"></td>
                </tr>
                <tr>
                    <td class="item-name-cell">إيرادات اخرى</td>
                    <td class="amount-cell">{{ $otherRevenue > 0 ? number_format($otherRevenue, 2) : '' }}</td>
                    <td class="percent-cell"></td>
                </tr>
                <tr>
                    <td class="item-name-cell">زيادة الكاشير</td>
                    <td class="amount-cell">{{ $casherPlus > 0 ? number_format($casherPlus, 2) : '' }}</td>
                    <td class="percent-cell"></td>
                </tr>
                <tr class="subtotal-row">
                    <td>اجمالي المبيعات</td>
                    <td class="amount-cell">{{ number_format($totalSales, 2) }}</td>
                    <td class="percent-cell">100.00%</td>
                </tr>

                {{-- ثانياً: تكلفة البضاعة المباعة --}}
                <tr>
                    <td colspan="3" class="section-badge" style="background-color: #b7ccce; text-align: right; font-size: 17px; font-weight: bold;">
                        تكلفة البضاعة المباعة
                    </td>
                </tr>

                @foreach ($cogsDepartments as $dept)
                    <tr class="dept-title-row">
                        <th colspan="3">{{ $dept['name'] }}</th>
                    </tr>
                    @foreach ($dept['items'] as $item)
                        <tr>
                            <td class="item-name-cell">{{ $item['name'] }}</td>
                            <td class="amount-cell">{{ number_format($item['amount'], 2) }}</td>
                            <td class="percent-cell">{{ number_format($item['dept_percent'], 2) }}%</td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td>الإجمالي</td>
                        <td class="red-text">{{ number_format($dept['total'], 2) }}</td>
                        <td class="red-text">{{ number_format($dept['sales_percent'], 2) }}%</td>
                    </tr>
                @endforeach

                {{-- إجمالي تكلفة البضاعة المباعة ومجمل الربح --}}
                <tr style="background-color: #c4be97; font-size: 16px; font-weight: bold;">
                    <td style="background-color: #c4be97; padding: 10px;">اجمالي تكلفة البضاعة المباعة</td>
                    <td style="background-color: #c4be97; padding: 10px; direction: ltr;">{{ number_format($totalCogs, 2) }}</td>
                    <td style="background-color: #c4be97; padding: 10px; color: #3d5229; direction: ltr;">{{ number_format($cogsSalesPercent, 2) }}%</td>
                </tr>
                <tr style="background-color: #494529; color: #fff; font-size: 17px; font-weight: bold;">
                    <td style="background-color: #494529; color: #fff; padding: 10px;">مجمل الربح</td>
                    <td style="background-color: #494529; color: #fff; padding: 10px; direction: ltr;">{{ number_format($grossProfit, 2) }}</td>
                    <td style="background-color: #494529; color: #fff; padding: 10px; direction: ltr;">{{ number_format($grossProfitPercent, 2) }}%</td>
                </tr>

                {{-- ثالثاً: مصروفات عمومية وإدارية --}}
                <tr>
                    <td colspan="3" class="section-badge" style="background-color: #b7ccce; text-align: right; font-size: 17px; font-weight: bold;">
                        مصروفات عمومية وإدارية
                    </td>
                </tr>
                <tr class="dept-title-row">
                    <th colspan="3">المصروفات العمومية والإدارية</th>
                </tr>
                @foreach ($gaItems as $gaItem)
                    <tr>
                        <td class="item-name-cell">{{ $gaItem['name'] }}</td>
                        <td class="amount-cell">{{ number_format($gaItem['amount'], 2) }}</td>
                        <td class="percent-cell">{{ number_format($gaItem['dept_percent'], 2) }}%</td>
                    </tr>
                @endforeach
                <tr class="subtotal-row">
                    <td>الإجمالي</td>
                    <td class="red-text">{{ number_format($totalGaExpenses, 2) }}</td>
                    <td class="red-text">{{ number_format($gaSalesPercent, 2) }}%</td>
                </tr>

                {{-- إجمالي المصاريف العمومية والإدارية وصافي الربح --}}
                <tr style="background-color: #c4be97; font-size: 16px; font-weight: bold;">
                    <td style="background-color: #c4be97; padding: 10px;">اجمالي المصاريف العمومية والإدارية</td>
                    <td style="background-color: #c4be97; padding: 10px; direction: ltr;">{{ number_format($totalGaExpenses, 2) }}</td>
                    <td style="background-color: #c4be97; padding: 10px; color: #3d5229; direction: ltr;">{{ number_format($gaSalesPercent, 2) }}%</td>
                </tr>
                <tr style="background-color: #494529; color: #fff; font-size: 17px; font-weight: bold;">
                    <td style="background-color: #494529; color: #fff; padding: 10px;">صافي الربح</td>
                    <td style="background-color: #494529; color: #fff; padding: 10px; direction: ltr;">{{ number_format($netProfit, 2) }}</td>
                    <td style="background-color: #494529; color: #fff; padding: 10px; direction: ltr;">{{ number_format($netProfitPercent, 2) }}%</td>
                </tr>

                {{-- رابعاً: يخصم من الأرباح --}}
                @if (!empty($deductedItems))
                    <tr>
                        <td colspan="3" class="section-badge" style="background-color: #b7ccce; text-align: right; font-size: 17px; font-weight: bold;">
                            يخصم من الأرباح
                        </td>
                    </tr>
                    <tr class="dept-title-row">
                        <th colspan="3">بنود تخصم من الأرباح</th>
                    </tr>
                    @foreach ($deductedItems as $dItem)
                        <tr>
                            <td class="item-name-cell">{{ $dItem['name'] }}</td>
                            <td class="amount-cell">{{ $dItem['amount'] > 0 ? number_format($dItem['amount'], 2) : '' }}</td>
                            <td class="percent-cell"></td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
    </div>
@endsection
