@extends('include.app')
@section('title')
    تقرير المقارنة بين شهرين
@endsection

@section('page')
    تقرير المقارنة بين شهرين
@endsection

@section('main')
    <style>
        .comparison-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
            font-size: 13.5px;
        }

        .comparison-table th,
        .comparison-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: center;
        }

        .comparison-table thead th {
            background-color: #1e3a8a;
            color: #fff;
            font-weight: 700;
        }

        .comparison-table tfoot th {
            background-color: #e2e8f0;
            color: #0f172a;
            font-weight: 700;
            font-size: 14px;
            border-top: 2px solid #1e3a8a;
        }

        .section-heading {
            background: #eff6ff;
            border-right: 5px solid #2563eb;
            color: #1e3a8a;
            padding: 9px 16px;
            font-size: 16px;
            font-weight: 700;
            margin: 18px 0 10px 0;
            border-radius: 4px;
        }

        .diff-pos {
            color: #16a34a;
            font-weight: 700;
            direction: ltr;
        }

        .diff-neg {
            color: #dc2626;
            font-weight: 700;
            direction: ltr;
        }

        .diff-zero {
            color: #64748b;
            font-weight: 600;
            direction: ltr;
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
            margin-bottom: 16px;
        }

        .inline-filter-form .field-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .inline-filter-form label {
            font-size: 12px;
            font-weight: 700;
        }

        @media print {
            .inline-filter-form {
                display: none !important;
            }
        }
    </style>

    <div class="btn-toolbar">
        <button class="print_btn btn-print-action" onclick="window.print()">
            <i class="fa-solid fa-print"></i> طباعة التقرير
        </button>
        <button class="print_btn btn-excel-action"
            onclick="exportTableToExcel('comparison-full-table', 'تقرير_مقارنة_{{ $month1 }}_{{ $year1 }}_مع_{{ $month2 }}_{{ $year2 }}')">
            <i class="fa-solid fa-file-excel"></i> تصدير الأقسام والأصناف (Excel)
        </button>
        <button class="print_btn btn-back-action" onclick="window.location.href='{{ route('reports.index') }}'">
            <i class="fa-solid fa-arrow-right"></i> عودة للتقارير
        </button>
    </div>

    <form action="{{ route('reports.monthly_comparison') }}" method="POST" class="inline-filter-form">
        @csrf
        <div class="field-group">
            <label for="month1">الشهر الأول:</label>
            <select name="month1" id="month1">
                @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ $m == $month1 ? 'selected' : '' }}>{{ $m }}</option>
                @endfor
            </select>
        </div>
        <div class="field-group">
            <label for="year1">سنة 1:</label>
            <select name="year1" id="year1">
                @for ($y = 2023; $y <= now()->year; $y++)
                    <option value="{{ $y }}" {{ $y == $year1 ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>
        <div class="field-group">
            <label for="month2">الشهر الثاني:</label>
            <select name="month2" id="month2">
                @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ $m == $month2 ? 'selected' : '' }}>{{ $m }}</option>
                @endfor
            </select>
        </div>
        <div class="field-group">
            <label for="year2">سنة 2:</label>
            <select name="year2" id="year2">
                @for ($y = 2023; $y <= now()->year; $y++)
                    <option value="{{ $y }}" {{ $y == $year2 ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>
        <div class="field-group">
            <label for="branch_id">الفرع:</label>
            <select name="branch_id" id="branch_id">
                <option value="">جميع الفروع</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" {{ $branchId == $branch->id ? 'selected' : '' }}>
                        {{ $branch->branch }}
                    </option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="print_btn btn-print-action" style="margin-bottom: 0;">
            <i class="fa-solid fa-rotate"></i> تحديث المقارنة
        </button>
    </form>

    <div class="page-border printable-content">
        @include('components.report-header')

        <h2 style="text-align: center; margin-bottom: 14px; color: #0f172a;">
            <i class="fa-solid fa-scale-balanced" style="color: #2563eb;"></i>
            تقرير المقارنة بين ({{ $period1Label }}) و ({{ $period2Label }})
        </h2>

        <div class="report-meta">
            <div class="report-meta-item">
                <span>الشهر الأول:</span>
                <strong>{{ $period1Label }}</strong>
            </div>
            <div class="report-meta-item">
                <span>الشهر الثاني:</span>
                <strong>{{ $period2Label }}</strong>
            </div>
            <div class="report-meta-item">
                <span>الفرع:</span>
                <strong>{{ $selectedBranch->branch ?? 'جميع الفروع' }}</strong>
            </div>
        </div>

        {{-- 1. مقارنة المبيعات وعمليات الكاشير --}}
        <div class="section-heading">أولاً: مقارنة المبيعات وعمليات الكاشير</div>
        <table class="comparison-table">
            <thead>
                <tr>
                    <th>البيان</th>
                    <th>{{ $period1Label }}</th>
                    <th>{{ $period2Label }}</th>
                    <th>الفرق (التغير)</th>
                    <th>نسبة التغير %</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($casherComparison as $row)
                    @php
                        $diffClass = $row['diff'] > 0 ? 'diff-pos' : ($row['diff'] < 0 ? 'diff-neg' : 'diff-zero');
                        $sign = $row['diff'] > 0 ? '+' : '';
                    @endphp
                    <tr>
                        <td class="text-right" style="font-weight: 700;">{{ $row['label'] }}</td>
                        <td>{{ number_format($row['val1'], 2) }}</td>
                        <td>{{ number_format($row['val2'], 2) }}</td>
                        <td class="{{ $diffClass }}">{{ $sign }}{{ number_format($row['diff'], 2) }}</td>
                        <td class="{{ $diffClass }}">{{ $sign }}{{ number_format($row['percent'], 2) }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- 2. ملخص مقارنة الأقسام --}}
        <div class="section-heading">ثانياً: ملخص مقارنة المشتريات والمنصرف حسب الأقسام</div>
        <table class="comparison-table">
            <thead>
                <tr>
                    <th rowspan="2">#</th>
                    <th rowspan="2">القسم</th>
                    <th colspan="4">المشتريات (نزل خلال الشهر)</th>
                    <th colspan="4">المنصرف الفعلي</th>
                </tr>
                <tr>
                    <th>{{ $period1Label }}</th>
                    <th>{{ $period2Label }}</th>
                    <th>الفرق</th>
                    <th>التغير %</th>
                    <th>{{ $period1Label }}</th>
                    <th>{{ $period2Label }}</th>
                    <th>الفرق</th>
                    <th>التغير %</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($departmentRows as $idx => $dept)
                    @php
                        $pDiffClass = $dept['purchases_diff'] > 0 ? 'diff-neg' : ($dept['purchases_diff'] < 0 ? 'diff-pos' : 'diff-zero');
                        $pSign = $dept['purchases_diff'] > 0 ? '+' : '';
                        $cDiffClass = $dept['consumed_diff'] > 0 ? 'diff-neg' : ($dept['consumed_diff'] < 0 ? 'diff-pos' : 'diff-zero');
                        $cSign = $dept['consumed_diff'] > 0 ? '+' : '';
                    @endphp
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="text-right" style="font-weight: 700;">{{ $dept['name'] }}</td>
                        <td>{{ number_format($dept['purchases1'], 2) }}</td>
                        <td>{{ number_format($dept['purchases2'], 2) }}</td>
                        <td class="{{ $pDiffClass }}">{{ $pSign }}{{ number_format($dept['purchases_diff'], 2) }}</td>
                        <td class="{{ $pDiffClass }}">{{ $pSign }}{{ number_format($dept['purchases_percent'], 2) }}%</td>
                        <td>{{ number_format($dept['consumed1'], 2) }}</td>
                        <td>{{ number_format($dept['consumed2'], 2) }}</td>
                        <td class="{{ $cDiffClass }}">{{ $cSign }}{{ number_format($dept['consumed_diff'], 2) }}</td>
                        <td class="{{ $cDiffClass }}">{{ $cSign }}{{ number_format($dept['consumed_percent'], 2) }}%</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                @php
                    $gpSign = $grandPurchasesDiff > 0 ? '+' : '';
                    $gcSign = $grandConsumedDiff > 0 ? '+' : '';
                @endphp
                <tr>
                    <th colspan="2" class="text-right">الإجمالي العام لجميع الأقسام</th>
                    <th>{{ number_format($grandPurchases1, 2) }}</th>
                    <th>{{ number_format($grandPurchases2, 2) }}</th>
                    <th style="direction: ltr;">{{ $gpSign }}{{ number_format($grandPurchasesDiff, 2) }}</th>
                    <th style="direction: ltr;">{{ $gpSign }}{{ number_format($grandPurchasesPercent, 2) }}%</th>
                    <th>{{ number_format($grandConsumed1, 2) }}</th>
                    <th>{{ number_format($grandConsumed2, 2) }}</th>
                    <th style="direction: ltr;">{{ $gcSign }}{{ number_format($grandConsumedDiff, 2) }}</th>
                    <th style="direction: ltr;">{{ $gcSign }}{{ number_format($grandConsumedPercent, 2) }}%</th>
                </tr>
            </tfoot>
        </table>

        {{-- 3. المقارنة التفصيلية للأصناف حسب الأقسام --}}
        <div class="section-heading">ثالثاً: المقارنة التفصيلية للأصناف حسب الأقسام</div>
        <table class="comparison-table" id="comparison-full-table">
            <thead>
                <tr>
                    <th rowspan="2">الصنف</th>
                    <th colspan="4">المشتريات (نزل خلال الشهر)</th>
                    <th colspan="4">المنصرف الفعلي</th>
                </tr>
                <tr>
                    <th>{{ $period1Label }}</th>
                    <th>{{ $period2Label }}</th>
                    <th>الفرق</th>
                    <th>التغير %</th>
                    <th>{{ $period1Label }}</th>
                    <th>{{ $period2Label }}</th>
                    <th>الفرق</th>
                    <th>التغير %</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($departmentRows as $dept)
                    <tr class="dept-header">
                        <th colspan="9">قسم: {{ $dept['name'] }}</th>
                    </tr>
                    @foreach ($dept['items'] as $item)
                        @php
                            $ipClass = $item['purchases_diff'] > 0 ? 'diff-neg' : ($item['purchases_diff'] < 0 ? 'diff-pos' : 'diff-zero');
                            $ipSign = $item['purchases_diff'] > 0 ? '+' : '';
                            $icClass = $item['consumed_diff'] > 0 ? 'diff-neg' : ($item['consumed_diff'] < 0 ? 'diff-pos' : 'diff-zero');
                            $icSign = $item['consumed_diff'] > 0 ? '+' : '';
                        @endphp
                        <tr>
                            <td class="text-right">{{ $item['name'] }}</td>
                            <td>{{ number_format($item['purchases1'], 2) }}</td>
                            <td>{{ number_format($item['purchases2'], 2) }}</td>
                            <td class="{{ $ipClass }}">{{ $ipSign }}{{ number_format($item['purchases_diff'], 2) }}</td>
                            <td class="{{ $ipClass }}">{{ $ipSign }}{{ number_format($item['purchases_percent'], 2) }}%</td>
                            <td>{{ number_format($item['consumed1'], 2) }}</td>
                            <td>{{ number_format($item['consumed2'], 2) }}</td>
                            <td class="{{ $icClass }}">{{ $icSign }}{{ number_format($item['consumed_diff'], 2) }}</td>
                            <td class="{{ $icClass }}">{{ $icSign }}{{ number_format($item['consumed_percent'], 2) }}%</td>
                        </tr>
                    @endforeach
                    @php
                        $dpSign = $dept['purchases_diff'] > 0 ? '+' : '';
                        $dcSign = $dept['consumed_diff'] > 0 ? '+' : '';
                    @endphp
                    <tr class="dept-total">
                        <th class="text-right">إجمالي {{ $dept['name'] }}</th>
                        <th>{{ number_format($dept['purchases1'], 2) }}</th>
                        <th>{{ number_format($dept['purchases2'], 2) }}</th>
                        <th style="direction: ltr;">{{ $dpSign }}{{ number_format($dept['purchases_diff'], 2) }}</th>
                        <th style="direction: ltr;">{{ $dpSign }}{{ number_format($dept['purchases_percent'], 2) }}%</th>
                        <th>{{ number_format($dept['consumed1'], 2) }}</th>
                        <th>{{ number_format($dept['consumed2'], 2) }}</th>
                        <th style="direction: ltr;">{{ $dcSign }}{{ number_format($dept['consumed_diff'], 2) }}</th>
                        <th style="direction: ltr;">{{ $dcSign }}{{ number_format($dept['consumed_percent'], 2) }}%</th>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th class="text-right">الإجمالي العام</th>
                    <th>{{ number_format($grandPurchases1, 2) }}</th>
                    <th>{{ number_format($grandPurchases2, 2) }}</th>
                    <th style="direction: ltr;">{{ $gpSign }}{{ number_format($grandPurchasesDiff, 2) }}</th>
                    <th style="direction: ltr;">{{ $gpSign }}{{ number_format($grandPurchasesPercent, 2) }}%</th>
                    <th>{{ number_format($grandConsumed1, 2) }}</th>
                    <th>{{ number_format($grandConsumed2, 2) }}</th>
                    <th style="direction: ltr;">{{ $gcSign }}{{ number_format($grandConsumedDiff, 2) }}</th>
                    <th style="direction: ltr;">{{ $gcSign }}{{ number_format($grandConsumedPercent, 2) }}%</th>
                </tr>
            </tfoot>
        </table>
    </div>
@endsection
