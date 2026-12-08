@extends('include.app')
@section('title')
    تقرير المخزون
@endsection

@section('page')
    تقرير المخزون
@endsection
@section('main')
    @php
        $branchCount = $branches->count();
        $isSingleBranch = $isSingleBranch ?? ($branchCount === 1);
        $singleBranch = $isSingleBranch ? $branches->first() : null;

        // فهرسة سريعة للبيانات حسب (item_id + branch_id) لتجنب الحلقات المتداخلة وضمان عدم تكرار الخلايا
        $prevMap = [];
        foreach ($prevInventories ?? [] as $inv) {
            $k = $inv->item_id . '_' . $inv->branch_id;
            $prevMap[$k]['sum'] = round(($prevMap[$k]['sum'] ?? 0.0) + (float) $inv->last_inventory, 2);
            $prevMap[$k]['records'][] = $inv;
        }

        $currMap = [];
        foreach ($inventories ?? [] as $inv) {
            $k = $inv->item_id . '_' . $inv->branch_id;
            $currMap[$k]['sum'] = round(($currMap[$k]['sum'] ?? 0.0) + (float) $inv->last_inventory, 2);
            $currMap[$k]['records'][] = $inv;
        }

        $detailsMap = [];
        foreach ($details ?? [] as $d) {
            $k = $d->item_id . '_' . $d->branch_id;
            $detailsMap[$k] = round(($detailsMap[$k] ?? 0.0) + (float) $d->total_sum, 2);
        }

        $grandFirstByBranch = [];
        $grandPurchasedByBranch = [];
        $grandAvailByBranch = [];
        $grandLastByBranch = [];
        $grandOutByBranch = [];
        foreach ($branches as $b) {
            $grandFirstByBranch[$b->id] = 0.0;
            $grandPurchasedByBranch[$b->id] = 0.0;
            $grandAvailByBranch[$b->id] = 0.0;
            $grandLastByBranch[$b->id] = 0.0;
            $grandOutByBranch[$b->id] = 0.0;
        }

        $grandFirstTotal = 0.0;
        $grandPurchasedTotal = 0.0;
        $grandAvailTotal = 0.0;
        $grandLastTotal = 0.0;
        $grandOutTotal = 0.0;

        // تجميع الأصناف حسب القسم لعرض القسم في عمود مدمج (rowspan) مرة واحدة مع تدرج لوني خفيف لكل قسم
        $deptGroups = [];
        foreach ($items ?? [] as $idx => $item) {
            $unitName = $item->unit?->name ?? '';
            $deptIdKey = (string) ($item->department_id ?? 'uncategorized');
            $deptName = $item->department?->name ?? 'أصناف غير مصنفة';

            $rowFirstTotal = 0.0;
            $rowPurchasedTotal = 0.0;
            $rowAvailTotal = 0.0;
            $rowLastTotal = 0.0;
            $rowOutTotal = 0.0;
            $branchCells = [];

            foreach ($branches as $b) {
                $k = $item->id . '_' . $b->id;
                $hasPrev = isset($prevMap[$k]);
                $firstVal = $hasPrev ? (float) $prevMap[$k]['sum'] : 0.0;
                $prevTipParts = [];
                foreach ($prevMap[$k]['records'] ?? [] as $pr) {
                    if (($pr->entry_type ?? 'amount') === 'quantity') {
                        $prevTipParts[] = 'الكمية: ' . number_format((float) $pr->quantity, 2) . ($unitName !== '' ? ' ' . $unitName : '') . ' × السعر: ' . number_format((float) $pr->resolved_unit_price, 2);
                    }
                }

                $hasPurch = isset($detailsMap[$k]);
                $purchVal = $hasPurch ? (float) $detailsMap[$k] : 0.0;
                $availVal = round($firstVal + $purchVal, 2);

                $hasCurr = isset($currMap[$k]);
                $lastVal = $hasCurr ? (float) $currMap[$k]['sum'] : 0.0;
                $currTipParts = [];
                foreach ($currMap[$k]['records'] ?? [] as $cr) {
                    if (($cr->entry_type ?? 'amount') === 'quantity') {
                        $srcLabel = $cr->price_source === 'last_invoice'
                            ? 'سعر آخر فاتورة قبل الضريبة'
                            : ($cr->price_source === 'manual'
                                ? 'سعر يدوي'
                                : ($cr->price_source === 'item_price' ? 'سعر الصنف المسجل' : 'لا توجد فاتورة'));
                        $currTipParts[] = 'الكمية: ' . number_format((float) $cr->quantity, 2) . ($unitName !== '' ? ' ' . $unitName : '') . ' × ' . $srcLabel . ': ' . number_format((float) $cr->resolved_unit_price, 2);
                    }
                }

                $outVal = round($availVal - $lastVal, 2);

                $branchCells[$b->id] = [
                    'has_prev' => $hasPrev,
                    'first' => $firstVal,
                    'prev_tip' => implode(' | ', $prevTipParts),
                    'has_purch' => $hasPurch,
                    'purchased' => $purchVal,
                    'avail' => $availVal,
                    'has_curr' => $hasCurr,
                    'last' => $lastVal,
                    'curr_tip' => implode(' | ', $currTipParts),
                    'out' => $outVal,
                ];

                $rowFirstTotal = round($rowFirstTotal + $firstVal, 2);
                $rowPurchasedTotal = round($rowPurchasedTotal + $purchVal, 2);
                $rowAvailTotal = round($rowAvailTotal + $availVal, 2);
                $rowLastTotal = round($rowLastTotal + $lastVal, 2);
                $rowOutTotal = round($rowOutTotal + $outVal, 2);

                $grandFirstByBranch[$b->id] = round($grandFirstByBranch[$b->id] + $firstVal, 2);
                $grandPurchasedByBranch[$b->id] = round($grandPurchasedByBranch[$b->id] + $purchVal, 2);
                $grandAvailByBranch[$b->id] = round($grandAvailByBranch[$b->id] + $availVal, 2);
                $grandLastByBranch[$b->id] = round($grandLastByBranch[$b->id] + $lastVal, 2);
                $grandOutByBranch[$b->id] = round($grandOutByBranch[$b->id] + $outVal, 2);
            }

            $grandFirstTotal = round($grandFirstTotal + $rowFirstTotal, 2);
            $grandPurchasedTotal = round($grandPurchasedTotal + $rowPurchasedTotal, 2);
            $grandAvailTotal = round($grandAvailTotal + $rowAvailTotal, 2);
            $grandLastTotal = round($grandLastTotal + $rowLastTotal, 2);
            $grandOutTotal = round($grandOutTotal + $rowOutTotal, 2);

            $isZeroRow = ($rowFirstTotal == 0.0 && $rowPurchasedTotal == 0.0 && $rowLastTotal == 0.0 && $rowOutTotal == 0.0);

            if (! isset($deptGroups[$deptIdKey])) {
                $deptGroups[$deptIdKey] = [
                    'dept_key' => $deptIdKey,
                    'dept_name' => $deptName,
                    'rows' => [],
                ];
            }

            $deptGroups[$deptIdKey]['rows'][] = [
                'num' => $idx + 1,
                'item_name' => $item->item,
                'dept_name' => $deptName,
                'unit_name' => $unitName ?: '—',
                'branches' => $branchCells,
                'first_total' => $rowFirstTotal,
                'purchased_total' => $rowPurchasedTotal,
                'avail_total' => $rowAvailTotal,
                'last_total' => $rowLastTotal,
                'out_total' => $rowOutTotal,
                'is_zero' => $isZeroRow,
            ];
        }
        $deptGroups = array_values($deptGroups);
    @endphp

    <style>
        .inv-report-toolbar {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 18px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }

        .inv-filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
            justify-content: space-between;
        }

        .inv-filter-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: flex-end;
        }

        .inv-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .inv-field label {
            font-size: 12px;
            font-weight: 700;
            color: #475569;
        }

        .inv-field select,
        .inv-field input[type="text"] {
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13px;
            background: #fff;
        }

        .inv-branch-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .inv-branch-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .inv-branch-pill:has(input:checked) {
            background: #eff6ff;
            border-color: #3b82f6;
            color: #1d4ed8;
            font-weight: 600;
        }

        .inv-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 12px;
            margin: 14px 0 18px;
        }

        .inv-kpi-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
            text-align: center;
            border-top: 3px solid #3b82f6;
        }

        .inv-kpi-card.kpi-amber { border-top-color: #f59e0b; }
        .inv-kpi-card.kpi-indigo { border-top-color: #6366f1; }
        .inv-kpi-card.kpi-emerald { border-top-color: #10b981; }
        .inv-kpi-card.kpi-rose { border-top-color: #ef4444; }

        .inv-kpi-label {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .inv-kpi-value {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
        }

        .inv-table-wrapper {
            overflow-x: auto;
            background: #fff;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
        }

        #tableID {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        #tableID th,
        #tableID td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: center;
            vertical-align: middle;
        }

        #tableID thead th {
            background: #1e293b;
            color: #fff;
            font-weight: 700;
        }

        #tableID thead tr.sub-header th {
            background: #334155;
            font-size: 12px;
        }

        /* تبادل لوني هادئ وواضح بين الأبيض والرصاصي لكل قسم لسهولة التمييز والطباعة */
        #tableID tbody.dept-tbody {
            border-top: 2px solid #94a3b8;
        }

        #tableID tbody.dept-theme-0 tr { background-color: #ffffff; }
        #tableID tbody.dept-theme-0 td.dept-merged-cell { background-color: #ffffff; color: #0f172a; }

        #tableID tbody.dept-theme-1 tr { background-color: #f1f5f9; }
        #tableID tbody.dept-theme-1 td.dept-merged-cell { background-color: #e2e8f0; color: #0f172a; }

        #tableID tbody.dept-tbody tr:hover td:not(.dept-merged-cell) {
            filter: brightness(0.965);
        }

        #tableID td.dept-merged-cell {
            font-weight: 800;
            font-size: 12.5px;
            width: 78px;
            min-width: 68px;
            max-width: 86px;
            white-space: normal;
            overflow-wrap: break-word;
            padding: 6px 5px;
            border-left: 2px solid #94a3b8;
            line-height: 1.45;
        }

        #tableID td.item-col {
            text-align: right;
            font-weight: 600;
            color: #0f172a;
            min-width: 170px;
        }

        #tableID td.col-total-highlight {
            font-weight: 700;
            color: #0f172a;
            background-color: rgba(15, 23, 42, 0.04);
        }

        #tableID td.col-consumed {
            font-weight: 700;
            color: #b91c1c;
            background-color: rgba(239, 68, 68, 0.06);
        }

        #tableID td.col-last-inv {
            font-weight: 700;
            color: #047857;
            background-color: rgba(16, 185, 129, 0.07);
        }

        #tableID tfoot td {
            background: #e2e8f0;
            font-weight: 800;
            color: #0f172a;
            font-size: 14px;
            border-top: 2px solid #475569;
        }

        .inv-report-heading {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin: 12px 0;
        }

        .inv-branch-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #e0f2fe;
            color: #0369a1;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            .inv-table-wrapper {
                overflow: visible !important;
                border: none !important;
            }
            #tableID th,
            #tableID td {
                border: 1px solid #475569 !important;
                padding: 5px 6px !important;
                font-size: 11px !important;
            }
            #tableID thead th {
                background: #e2e8f0 !important;
                color: #000 !important;
            }
        }
    </style>

    <div class="inv-report-toolbar no-print">
        <div class="inv-filter-row" style="margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0;">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button class="print_btn" onclick="window.print()">طباعة <i class="fa-solid fa-print"></i></button>
                <button class="print_btn" style="background-color: #28a745;"
                    onclick="exportTableToExcel('tableID', 'تقرير المخزون {{ $month }}-{{ $year }}')">
                    أكسل <i class="fa-solid fa-file-excel"></i>
                </button>
                <button class="print_btn" onclick="window.location.href='{{ url('reports') }}'">
                    عودة <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
            <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                <input type="text" id="invSearchInput" placeholder="بحث سريع في الأصناف أو الأقسام..."
                    oninput="filterInventoryReportRows()"
                    style="padding:7px 12px; border:1px solid #cbd5e1; border-radius:8px; min-width:230px; font-size:13px;">
                <label style="display:inline-flex; align-items:center; gap:6px; font-size:13px; font-weight:600; color:#334155; cursor:pointer;">
                    <input type="checkbox" id="hideZeroRowsCheckbox" onchange="filterInventoryReportRows()" style="width:15px; height:15px;">
                    <span>إخفاء الأصناف الصفرية</span>
                </label>
            </div>
        </div>

        <form action="{{ route('reports.inventory') }}" method="POST">
            @csrf
            <div class="inv-filter-row">
                <div class="inv-filter-group">
                    <div class="inv-field">
                        <label for="filter_month">الشهر:</label>
                        <select name="month" id="filter_month">
                            @for ($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ (int) $month === $m ? 'selected' : '' }}>{{ $m }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="inv-field">
                        <label for="filter_year">السنة:</label>
                        <select name="year" id="filter_year">
                            @for ($y = 2023; $y <= now()->year; $y++)
                                <option value="{{ $y }}" {{ (int) $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="inv-field">
                        <label>الفروع المعروضة (فرع واحد أو عدة فروع):</label>
                        <div class="inv-branch-pills">
                            @foreach ($allBranches ?? $branches as $ab)
                                <label class="inv-branch-pill">
                                    <input type="checkbox" name="branch_ids[]" value="{{ $ab->id }}"
                                        {{ in_array((int) $ab->id, $selectedBranchIds ?? [], true) ? 'checked' : '' }}>
                                    <span>{{ $ab->branch }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <button type="submit" class="print_btn" style="background-color:#0d6efd;">
                    <i class="fa-solid fa-filter"></i> تحديث التقرير
                </button>
            </div>
        </form>
    </div>

    <div class="printable-content">
        @include('components.report-header')

        <div class="inv-report-heading">
            <h2 style="margin:0;">تقرير المخزون لشهر: {{ $year }}/{{ str_pad((string) $month, 2, '0', STR_PAD_LEFT) }}</h2>
            <span class="inv-branch-badge">
                <i class="fa-solid fa-store"></i>
                @if ($isSingleBranch && $singleBranch)
                    الفرع: {{ $singleBranch->branch }}
                @else
                    الفروع المحددة ({{ $branchCount }}): {{ $branches->pluck('branch')->implode(' ، ') }}
                @endif
            </span>
        </div>

        <div class="inv-kpi-grid">
            <div class="inv-kpi-card">
                <div class="inv-kpi-label">إجمالي رصيد أول المدة</div>
                <div class="inv-kpi-value">{{ number_format($grandFirstTotal, 2) }}</div>
            </div>
            <div class="inv-kpi-card kpi-amber">
                <div class="inv-kpi-label">إجمالي نزل خلال الشهر</div>
                <div class="inv-kpi-value">{{ number_format($grandPurchasedTotal, 2) }}</div>
            </div>
            <div class="inv-kpi-card kpi-indigo">
                <div class="inv-kpi-label">الإجمالي المتاح</div>
                <div class="inv-kpi-value">{{ number_format($grandAvailTotal, 2) }}</div>
            </div>
            <div class="inv-kpi-card kpi-emerald">
                <div class="inv-kpi-label">إجمالي رصيد آخر المدة</div>
                <div class="inv-kpi-value">{{ number_format($grandLastTotal, 2) }}</div>
            </div>
            <div class="inv-kpi-card kpi-rose">
                <div class="inv-kpi-label">إجمالي المنصرف</div>
                <div class="inv-kpi-value">{{ number_format($grandOutTotal, 2) }}</div>
            </div>
        </div>

        <div class="inv-table-wrapper">
            <table id="tableID">
                @if ($isSingleBranch && $singleBranch)
                    {{-- عرض محسّن ومختصر بدون أي تكرار عند اختيار فرع واحد مع دمج عمود القسم --}}
                    <thead>
                        <tr>
                            <th style="width:78px;">القسم</th>
                            <th style="width:45px;">#</th>
                            <th>الصنف</th>
                            <th>الوحدة</th>
                            <th>رصيد أول المدة</th>
                            <th>نزل خلال الشهر</th>
                            <th>الإجمالي</th>
                            <th>رصيد آخر المدة</th>
                            <th>المنصرف</th>
                        </tr>
                    </thead>
                    @foreach ($deptGroups as $gIdx => $group)
                        @php
                            $themeClass = 'dept-theme-' . ($gIdx % 2);
                            $rowCount = count($group['rows']);
                        @endphp
                        <tbody class="dept-tbody {{ $themeClass }}">
                            @foreach ($group['rows'] as $rIdx => $row)
                                @php
                                    $cell = $row['branches'][$singleBranch->id];
                                @endphp
                                <tr class="inv-data-row"
                                    data-search="{{ mb_strtolower($row['item_name'] . ' ' . $row['dept_name']) }}"
                                    data-zero="{{ $row['is_zero'] ? '1' : '0' }}">
                                    @if ($rIdx === 0)
                                        <td class="dept-merged-cell" rowspan="{{ $rowCount }}">{{ $group['dept_name'] }}</td>
                                    @endif
                                    <td>{{ $row['num'] }}</td>
                                    <td class="item-col">{{ $row['item_name'] }}</td>
                                    <td>{{ $row['unit_name'] }}</td>
                                    <td @if($cell['prev_tip'] !== '') title="{{ $cell['prev_tip'] }}" @endif>
                                        {{ $cell['has_prev'] ? number_format($cell['first'], 2) : '0.00' }}
                                    </td>
                                    <td>{{ $cell['has_purch'] ? number_format($cell['purchased'], 2) : '0.00' }}</td>
                                    <td class="col-total-highlight">{{ number_format($cell['avail'], 2) }}</td>
                                    <td class="col-last-inv" @if($cell['curr_tip'] !== '') title="{{ $cell['curr_tip'] }}" @endif>
                                        {{ $cell['has_curr'] ? number_format($cell['last'], 2) : '0.00' }}
                                    </td>
                                    <td class="col-consumed">{{ number_format($cell['out'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                    <tfoot>
                        <tr>
                            <td colspan="4">الإجمالي الكلي ({{ $singleBranch->branch }})</td>
                            <td>{{ number_format($grandFirstTotal, 2) }}</td>
                            <td>{{ number_format($grandPurchasedTotal, 2) }}</td>
                            <td>{{ number_format($grandAvailTotal, 2) }}</td>
                            <td>{{ number_format($grandLastTotal, 2) }}</td>
                            <td>{{ number_format($grandOutTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                @else
                    {{-- عرض مقارن متعدد الفروع مع دمج عمود القسم وتدرج لوني خفيف لكل قسم --}}
                    @php
                        $colspanPerGroup = $branchCount + 1;
                    @endphp
                    <thead>
                        <tr>
                            <th rowspan="2" style="width:78px;">القسم</th>
                            <th rowspan="2">الصنف</th>
                            <th rowspan="2">الوحدة</th>
                            <th colspan="{{ $colspanPerGroup }}">رصيد أول المدة</th>
                            <th colspan="{{ $colspanPerGroup }}">نزل خلال الشهر</th>
                            <th colspan="{{ $colspanPerGroup }}">الإجمالي</th>
                            <th colspan="{{ $colspanPerGroup }}">رصيد آخر المدة</th>
                            <th colspan="{{ $colspanPerGroup }}">المنصرف</th>
                        </tr>
                        <tr class="sub-header">
                            @for ($g = 0; $g < 5; $g++)
                                @foreach ($branches as $b)
                                    <th>{{ $b->branch }}</th>
                                @endforeach
                                <th>الإجمالي</th>
                            @endfor
                        </tr>
                    </thead>
                    @foreach ($deptGroups as $gIdx => $group)
                        @php
                            $themeClass = 'dept-theme-' . ($gIdx % 2);
                            $rowCount = count($group['rows']);
                        @endphp
                        <tbody class="dept-tbody {{ $themeClass }}">
                            @foreach ($group['rows'] as $rIdx => $row)
                                <tr class="inv-data-row"
                                    data-search="{{ mb_strtolower($row['item_name'] . ' ' . $row['dept_name']) }}"
                                    data-zero="{{ $row['is_zero'] ? '1' : '0' }}">
                                    @if ($rIdx === 0)
                                        <td class="dept-merged-cell" rowspan="{{ $rowCount }}">{{ $group['dept_name'] }}</td>
                                    @endif
                                    <td class="item-col">{{ $row['item_name'] }}</td>
                                    <td>{{ $row['unit_name'] }}</td>

                                    {{-- رصيد أول المدة --}}
                                    @foreach ($branches as $b)
                                        @php $c = $row['branches'][$b->id]; @endphp
                                        <td @if($c['prev_tip'] !== '') title="{{ $c['prev_tip'] }}" @endif>
                                            {{ $c['has_prev'] ? number_format($c['first'], 2) : '' }}
                                        </td>
                                    @endforeach
                                    <td class="col-total-highlight">{{ number_format($row['first_total'], 2) }}</td>

                                    {{-- نزل خلال الشهر --}}
                                    @foreach ($branches as $b)
                                        @php $c = $row['branches'][$b->id]; @endphp
                                        <td>{{ $c['has_purch'] ? number_format($c['purchased'], 2) : '' }}</td>
                                    @endforeach
                                    <td class="col-total-highlight">{{ number_format($row['purchased_total'], 2) }}</td>

                                    {{-- الإجمالي --}}
                                    @foreach ($branches as $b)
                                        @php $c = $row['branches'][$b->id]; @endphp
                                        <td>{{ number_format($c['avail'], 2) }}</td>
                                    @endforeach
                                    <td class="col-total-highlight">{{ number_format($row['avail_total'], 2) }}</td>

                                    {{-- رصيد آخر المدة --}}
                                    @foreach ($branches as $b)
                                        @php $c = $row['branches'][$b->id]; @endphp
                                        <td @if($c['curr_tip'] !== '') title="{{ $c['curr_tip'] }}" @endif>
                                            {{ $c['has_curr'] ? number_format($c['last'], 2) : '' }}
                                        </td>
                                    @endforeach
                                    <td class="col-last-inv">{{ number_format($row['last_total'], 2) }}</td>

                                    {{-- المنصرف --}}
                                    @foreach ($branches as $b)
                                        @php $c = $row['branches'][$b->id]; @endphp
                                        <td>{{ number_format($c['out'], 2) }}</td>
                                    @endforeach
                                    <td class="col-consumed">{{ number_format($row['out_total'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                    <tfoot>
                        <tr>
                            <td colspan="3">الإجمالي الكلي</td>
                            @foreach ($branches as $b)
                                <td>{{ number_format($grandFirstByBranch[$b->id], 2) }}</td>
                            @endforeach
                            <td>{{ number_format($grandFirstTotal, 2) }}</td>

                            @foreach ($branches as $b)
                                <td>{{ number_format($grandPurchasedByBranch[$b->id], 2) }}</td>
                            @endforeach
                            <td>{{ number_format($grandPurchasedTotal, 2) }}</td>

                            @foreach ($branches as $b)
                                <td>{{ number_format($grandAvailByBranch[$b->id], 2) }}</td>
                            @endforeach
                            <td>{{ number_format($grandAvailTotal, 2) }}</td>

                            @foreach ($branches as $b)
                                <td>{{ number_format($grandLastByBranch[$b->id], 2) }}</td>
                            @endforeach
                            <td>{{ number_format($grandLastTotal, 2) }}</td>

                            @foreach ($branches as $b)
                                <td>{{ number_format($grandOutByBranch[$b->id], 2) }}</td>
                            @endforeach
                            <td>{{ number_format($grandOutTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script>
        function filterInventoryReportRows() {
            const query = (document.getElementById('invSearchInput')?.value || '').trim().toLowerCase();
            const hideZero = document.getElementById('hideZeroRowsCheckbox')?.checked || false;
            const deptBodies = document.querySelectorAll('#tableID tbody.dept-tbody');

            deptBodies.forEach(function (tbody) {
                const deptCell = tbody.querySelector('td.dept-merged-cell');
                const rows = Array.from(tbody.querySelectorAll('tr.inv-data-row'));
                const visibleRows = [];

                rows.forEach(function (row) {
                    const text = row.getAttribute('data-search') || '';
                    const isZero = row.getAttribute('data-zero') === '1';
                    const visible = (query === '' || text.includes(query)) && (!hideZero || !isZero);
                    row.style.display = visible ? '' : 'none';
                    if (visible) {
                        visibleRows.push(row);
                    }
                });

                if (visibleRows.length === 0) {
                    tbody.style.display = 'none';
                } else {
                    tbody.style.display = '';
                    if (deptCell) {
                        const firstVisibleRow = visibleRows[0];
                        if (deptCell.parentElement !== firstVisibleRow) {
                            firstVisibleRow.insertBefore(deptCell, firstVisibleRow.firstElementChild);
                        }
                        deptCell.rowSpan = visibleRows.length;
                    }
                }
            });
        }

        function exportTableToExcel(tableID, filename = 'excel_data') {
            const table = document.getElementById(tableID);
            const workbook = XLSX.utils.table_to_book(table, {
                sheet: "Sheet1"
            });

            if (!workbook.Workbook) workbook.Workbook = {};
            if (!workbook.Workbook.Views) workbook.Workbook.Views = [{}];
            workbook.Workbook.Views[0].RTL = true;
            if (workbook.Sheets["Sheet1"]) {
                workbook.Sheets["Sheet1"]['!dir'] = 'rtl';
            }

            XLSX.writeFile(workbook, `${filename}.xlsx`);
        }
    </script>
@endsection
