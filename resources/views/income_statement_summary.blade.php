@extends('include.app')
@section('title')
    قائمة الدخل التجميعية حسب القسم
@endsection

@section('page')
    تقرير قائمة الدخل التجميعية حسب القسم
@endsection

@section('main')
    <style>
        .page-border {
            max-width: 960px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        }

        .statement-banner {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 18px;
            text-align: center;
        }

        .statement-banner .title-bar {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            padding: 12px;
            font-size: 19px;
            font-weight: 700;
            color: #ffffff;
        }

        .statement-banner .period-bar {
            background-color: #f8fafc;
            padding: 9px;
            font-size: 16px;
            font-weight: 700;
            color: #1e293b;
            border-top: 1px solid #cbd5e1;
        }

        .section-badge {
            background-color: #eff6ff !important;
            color: #1e3a8a !important;
            padding: 9px 16px;
            font-size: 16px;
            font-weight: 700;
            border-right: 5px solid #2563eb;
            text-align: right !important;
        }

        .income-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 14px;
            border: 1px solid #cbd5e1;
        }

        .income-table th,
        .income-table td {
            border: 1px solid #cbd5e1;
            padding: 9px 12px;
            text-align: center;
        }

        .income-table .dept-title-row th {
            background-color: #1e293b !important;
            color: #ffffff !important;
            font-size: 15px;
            font-weight: 700;
            padding: 9px;
            text-align: center;
        }

        .income-table tbody tr {
            background-color: #ffffff;
        }

        .income-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .income-table td.item-name-cell {
            font-weight: 700;
            color: #0f172a;
            width: 50%;
            text-align: right;
        }

        .income-table td.amount-cell {
            font-weight: 700;
            color: #0f172a;
            width: 25%;
            direction: ltr;
        }

        .income-table td.percent-cell {
            font-weight: 700;
            color: #334155;
            width: 25%;
            direction: ltr;
        }

        .income-table tr.subtotal-row td,
        .income-table tr.subtotal-row th {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
            font-weight: 700;
            font-size: 15px;
            border-top: 2px solid #94a3b8;
            border-bottom: 2px solid #94a3b8;
        }

        .income-table tr.subtotal-row .red-text {
            color: #dc2626 !important;
            direction: ltr;
        }

        .row-total-cost td {
            background-color: #fef3c7 !important;
            color: #92400e !important;
            font-size: 15.5px;
            font-weight: 700;
            padding: 10px 12px !important;
        }

        .row-profit-highlight td {
            background-color: #0f766e !important;
            color: #ffffff !important;
            font-size: 16.5px;
            font-weight: 700;
            padding: 11px 12px !important;
        }

        .row-net-profit-highlight td {
            background-color: #15803d !important;
            color: #ffffff !important;
            font-size: 17px;
            font-weight: 700;
            padding: 11px 12px !important;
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
            max-width: 960px;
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

    <form action="{{ route('reports.income_statement_summary') }}" method="POST" class="inline-filter-form">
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
            <i class="fa-solid fa-rotate"></i> تحديث التقرير
        </button>
    </form>

    <div class="btn-toolbar" style="max-width: 960px; margin: 0 auto 15px auto; justify-content: space-between;">
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button class="print_btn btn-print-action" onclick="window.print()">
                <i class="fa-solid fa-print"></i> طباعة التقرير
            </button>
            <button class="print_btn btn-excel-action"
                onclick="exportTableToExcel('income-summary-table', 'قائمة_الدخل_حسب_القسم_{{ $dateFrom }}_{{ $dateTo }}')">
                <i class="fa-solid fa-file-excel"></i> تصدير إكسل
            </button>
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
            <form action="{{ route('reports.income_statement_brief') }}" method="POST" style="display: inline;">
                @csrf
                <input type="hidden" name="date_from" value="{{ $dateFrom }}">
                <input type="hidden" name="date_to" value="{{ $dateTo }}">
                <input type="hidden" name="sales_revenue" value="{{ $salesRevenue }}">
                <input type="hidden" name="other_revenue" value="{{ $otherRevenue }}">
                <input type="hidden" name="casher_plus" value="{{ $casherPlus }}">
                <button type="submit" class="print_btn" style="background-color: #0284c7;">
                    <i class="fa-solid fa-compress"></i> المختصرة (ملخص وتقسيم الربح)
                </button>
            </form>
        </div>
        <button class="print_btn btn-back-action" onclick="window.location.href='{{ route('reports.index') }}'">
            <i class="fa-solid fa-arrow-right"></i> عودة للتقارير
        </button>
    </div>

    <div class="page-border printable-content">
        @include('components.report-header')

        <div class="statement-banner">
            <div class="title-bar">
                قائمة الأرباح والخسائر لمطعم {{ $appSettings->company_name ?? 'ياز' }} - تجميعية حسب القسم
            </div>
            <div class="period-bar">
                عن الفترة من {{ \Carbon\Carbon::parse($dateFrom)->format('j/n/Y') }} وحتى {{ \Carbon\Carbon::parse($dateTo)->format('j/n/Y') }}
            </div>
        </div>

        <table class="income-table" id="income-summary-table">
            <tbody>
                {{-- أولاً: الإيرادات --}}
                <tr>
                    <td colspan="3" class="section-badge">أولاً: الإيرادات والمبيعات</td>
                </tr>
                <tr>
                    <td class="item-name-cell">إيرادات المبيعات ق.ض</td>
                    <td class="amount-cell">{{ number_format($salesRevenue, 2) }}</td>
                    <td class="percent-cell"></td>
                </tr>
                @if ($otherRevenue > 0)
                    <tr>
                        <td class="item-name-cell">إيرادات أخرى</td>
                        <td class="amount-cell">{{ number_format($otherRevenue, 2) }}</td>
                        <td class="percent-cell"></td>
                    </tr>
                @endif
                @if ($casherPlus > 0)
                    <tr>
                        <td class="item-name-cell">زيادة الكاشير</td>
                        <td class="amount-cell">{{ number_format($casherPlus, 2) }}</td>
                        <td class="percent-cell"></td>
                    </tr>
                @endif
                <tr class="subtotal-row">
                    <td style="text-align: right;">إجمالي المبيعات</td>
                    <td class="amount-cell" style="color: #1d4ed8;">{{ number_format($totalSales, 2) }}</td>
                    <td class="percent-cell" style="color: #1d4ed8;">100.00%</td>
                </tr>

                {{-- ثانياً: تكلفة البضاعة المباعة حسب القسم --}}
                <tr>
                    <td colspan="3" class="section-badge">ثانياً: تكلفة البضاعة المباعة (تجميعي حسب القسم)</td>
                </tr>
                <tr class="dept-title-row">
                    <th style="text-align: right;">القسم</th>
                    <th>المنصرف (التكلفة)</th>
                    <th>النسبة من المبيعات %</th>
                </tr>
                @foreach ($cogsDepartments as $dept)
                    <tr>
                        <td class="item-name-cell">{{ $dept['name'] }}</td>
                        <td class="amount-cell" style="color: #dc2626;">{{ number_format($dept['total'], 2) }}</td>
                        <td class="percent-cell" style="color: #dc2626;">{{ number_format($dept['sales_percent'], 2) }}%</td>
                    </tr>
                @endforeach

                <tr class="row-total-cost">
                    <td style="text-align: right;">إجمالي تكلفة البضاعة المباعة</td>
                    <td style="direction: ltr;">{{ number_format($totalCogs, 2) }}</td>
                    <td style="direction: ltr;">{{ number_format($cogsSalesPercent, 2) }}%</td>
                </tr>
                <tr class="row-profit-highlight">
                    <td style="text-align: right;">مجمل الربح</td>
                    <td style="direction: ltr;">{{ number_format($grossProfit, 2) }}</td>
                    <td style="direction: ltr;">{{ number_format($grossProfitPercent, 2) }}%</td>
                </tr>

                {{-- ثالثاً: مصروفات عمومية وإدارية وصافي الربح (مفصلة حسب الصنف) --}}
                <tr>
                    <td colspan="3" class="section-badge">ثالثاً: المصروفات العمومية والإدارية وصافي الربح</td>
                </tr>
                <tr class="dept-title-row">
                    <th style="text-align: right;">بند المصروف العمومي والإداري</th>
                    <th>المبلغ</th>
                    <th>النسبة من المصروفات %</th>
                </tr>
                @forelse ($gaItems as $gaItem)
                    <tr>
                        <td class="item-name-cell">{{ $gaItem['name'] }}</td>
                        <td class="amount-cell">{{ number_format($gaItem['amount'], 2) }}</td>
                        <td class="percent-cell">{{ number_format($gaItem['dept_percent'], 2) }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="text-align: center; color: #64748b;">لا توجد مصروفات عمومية وإدارية مسجلة خلال هذه الفترة</td>
                    </tr>
                @endforelse
                <tr class="subtotal-row">
                    <td style="text-align: right;">الإجمالي</td>
                    <td class="red-text">{{ number_format($totalGaExpenses, 2) }}</td>
                    <td class="red-text">{{ number_format($gaSalesPercent, 2) }}%</td>
                </tr>
                <tr class="row-total-cost">
                    <td style="text-align: right;">إجمالي المصروفات العمومية والإدارية</td>
                    <td style="direction: ltr;">{{ number_format($totalGaExpenses, 2) }}</td>
                    <td style="direction: ltr;">{{ number_format($gaSalesPercent, 2) }}%</td>
                </tr>
                <tr class="row-net-profit-highlight">
                    <td style="text-align: right;">صافي الربح</td>
                    <td style="direction: ltr;">{{ number_format($netProfit, 2) }}</td>
                    <td style="direction: ltr;">{{ number_format($netProfitPercent, 2) }}%</td>
                </tr>

                @if ($totalDeducted != 0)
                    <tr>
                        <td colspan="3" class="section-badge">رابعاً: يخصم من الأرباح</td>
                    </tr>
                    <tr class="dept-title-row">
                        <th colspan="3">بنود تخصم من الأرباح</th>
                    </tr>
                    @foreach ($deductedItems as $dItem)
                        <tr>
                            <td class="item-name-cell">{{ $dItem['name'] }}</td>
                            <td class="amount-cell">{{ number_format($dItem['amount'], 2) }}</td>
                            <td class="percent-cell"></td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td style="text-align: right;">إجمالي ما يخصم من الأرباح</td>
                        <td class="red-text">{{ number_format($totalDeducted, 2) }}</td>
                        <td class="red-text">{{ $totalSales > 0 ? number_format(($totalDeducted / $totalSales) * 100, 2) : '0.00' }}%</td>
                    </tr>
                    <tr class="row-net-profit-highlight">
                        <td style="text-align: right;">صافي الربح بعد الخصميات</td>
                        <td style="direction: ltr;">{{ number_format($finalNetProfit, 2) }}</td>
                        <td style="direction: ltr;">{{ number_format($finalNetProfitPercent, 2) }}%</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
@endsection
