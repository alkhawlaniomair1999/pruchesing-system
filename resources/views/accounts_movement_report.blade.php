@extends('include.app')
@section('title')
    تقرير حركة الصناديق والبنك
@endsection

@section('page')
    تقرير حركة الصناديق والبنك
@endsection

@section('main')
    <style>
        .movement-filter-bar {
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

        .movement-filter-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 160px;
        }

        .movement-filter-field label {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin: 0;
        }

        .movement-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin: 14px 0 18px;
        }

        .movement-kpi-card {
            background: #f8fafc;
            border: 1px solid #dbe4f0;
            border-radius: 10px;
            padding: 12px 14px;
            text-align: center;
        }

        .movement-kpi-card span {
            display: block;
            font-size: 12.5px;
            color: #64748b;
            margin-bottom: 4px;
            font-weight: 600;
        }

        .movement-kpi-card strong {
            font-size: 17px;
            color: #0f172a;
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
        }

        .statement-table thead th {
            background-color: #1e3a8a;
            color: #ffffff !important;
            font-weight: 700;
        }

        .statement-table tfoot th,
        .statement-table tfoot td {
            background-color: #f1f5f9;
            color: #0f172a !important;
            font-weight: 700;
        }

        .prev-balance-row td {
            background-color: #fffbeb;
            font-weight: 700;
        }

        .amount-inflow {
            color: #15803d;
            font-weight: 700;
        }

        .amount-outflow {
            color: #dc2626;
            font-weight: 700;
        }

        .amount-balance {
            color: #1d4ed8;
            font-weight: 700;
        }

        .account-ledger-section {
            margin-top: 24px;
            padding-top: 14px;
            border-top: 2px solid #e2e8f0;
        }

        .account-ledger-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 8px;
        }

        .account-ledger-title h3 {
            margin: 0;
            font-size: 16px;
            color: #1e3a8a;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .badge-type {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .badge-casher-cash { background: #dcfce7; color: #166534; }
        .badge-casher-bank { background: #dbeafe; color: #1e40af; }
        .badge-detail-out { background: #fee2e2; color: #991b1b; }
        .badge-detail-in { background: #d1fae5; color: #065f46; }
        .badge-payment { background: #ffedd5; color: #9a3412; }
        .badge-supply { background: #f3e8ff; color: #6b21a8; }
        .badge-transfer-in { background: #ccfbf1; color: #115e59; }
        .badge-transfer-out { background: #fce7f3; color: #9d174d; }

        @media print {
            .no-print,
            .btn-toolbar,
            .movement-filter-bar {
                display: none !important;
            }
        }
    </style>

    <div class="btn-toolbar no-print">
        <button class="print_btn btn-print-action" onclick="window.print()">
            <i class="fa-solid fa-print"></i> طباعة التقرير
        </button>
        <button class="print_btn btn-excel-action" onclick="exportTableToExcel('accounts-movement-export-table', 'حركة_الصناديق_والبنك_{{ $dateFrom }}_{{ $dateTo }}')">
            <i class="fa-solid fa-file-excel"></i> تصدير إكسل
        </button>
        <button class="print_btn btn-back-action" onclick="window.location.href='{{ route('reports.index') }}'">
            <i class="fa-solid fa-arrow-right"></i> عودة للتقارير
        </button>
    </div>

    <form action="{{ route('reports.accounts_movement') }}" method="GET" class="movement-filter-bar no-print">
        <div class="movement-filter-field" style="min-width: 220px;">
            <label for="filter_account_id">الحساب:</label>
            <select name="account_id" id="filter_account_id">
                <option value="">-- جميع الصناديق والبنك --</option>
                @foreach ($allAccounts as $acc)
                    <option value="{{ $acc->id }}" {{ (int) ($accountId ?? 0) === (int) $acc->id ? 'selected' : '' }}>
                        {{ $acc->account }} ({{ $acc->type === 'bank' ? 'بنك' : 'صندوق' }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="movement-filter-field">
            <label for="filter_account_type">نوع الحساب:</label>
            <select name="account_type" id="filter_account_type">
                <option value="all" {{ ($accountType ?? 'all') === 'all' ? 'selected' : '' }}>الكل (صناديق وبنك)</option>
                <option value="box" {{ ($accountType ?? 'all') === 'box' ? 'selected' : '' }}>الصناديق فقط</option>
                <option value="bank" {{ ($accountType ?? 'all') === 'bank' ? 'selected' : '' }}>البنك فقط</option>
            </select>
        </div>
        <div class="movement-filter-field">
            <label for="filter_date_from">من تاريخ:</label>
            <input type="date" name="date_from" id="filter_date_from" value="{{ $dateFrom }}" required>
        </div>
        <div class="movement-filter-field">
            <label for="filter_date_to">إلى تاريخ:</label>
            <input type="date" name="date_to" id="filter_date_to" value="{{ $dateTo }}" required>
        </div>
        <button type="submit" class="btn btn-primary" style="padding: 9px 18px; border-radius: 6px;">
            <i class="fa-solid fa-rotate"></i> تحديث التقرير
        </button>
    </form>

    <div class="page-border printable-content">
        @include('components.report-header')

        <h2 style="text-align: center; margin-bottom: 12px; color: #1e293b;">
            <i class="fa-solid fa-building-columns" style="color: #1d4ed8;"></i>
            تقرير حركة الصناديق والبنك
            @if ($selectedAccount)
                — {{ $selectedAccount->account }}
            @endif
        </h2>

        <div class="report-meta">
            <div class="report-meta-item">
                <span>الحساب:</span>
                <strong>
                    @if ($selectedAccount)
                        {{ $selectedAccount->account }} ({{ $selectedAccount->type === 'bank' ? 'بنك' : 'صندوق' }})
                    @elseif ($accountType === 'box')
                        جميع الصناديق
                    @elseif ($accountType === 'bank')
                        جميع حسابات البنك
                    @else
                        جميع الصناديق والبنك
                    @endif
                </strong>
            </div>
            <div class="report-meta-item">
                <span>من تاريخ:</span>
                <strong>{{ $dateFrom }}</strong>
            </div>
            <div class="report-meta-item">
                <span>إلى تاريخ:</span>
                <strong>{{ $dateTo }}</strong>
            </div>
            <div class="report-meta-item">
                <span>عدد الحركات:</span>
                <strong>{{ $summaryTotals['movements_count'] }}</strong>
            </div>
        </div>

        <div class="movement-kpi-grid">
            <div class="movement-kpi-card">
                <span>الرصيد السابق (ما قبل {{ $dateFrom }})</span>
                <strong style="color: #b45309;">{{ number_format($summaryTotals['previous_balance'], 2) }}</strong>
            </div>
            <div class="movement-kpi-card">
                <span>إجمالي الوارد (+) خلال الفترة</span>
                <strong style="color: #15803d;">{{ number_format($summaryTotals['period_inflow'], 2) }}</strong>
            </div>
            <div class="movement-kpi-card">
                <span>إجمالي الصادر (-) خلال الفترة</span>
                <strong style="color: #dc2626;">{{ number_format($summaryTotals['period_outflow'], 2) }}</strong>
            </div>
            <div class="movement-kpi-card">
                <span>صافي حركة الفترة</span>
                <strong style="color: {{ $summaryTotals['net_change'] >= 0 ? '#15803d' : '#dc2626' }};">
                    {{ number_format($summaryTotals['net_change'], 2) }}
                </strong>
            </div>
            <div class="movement-kpi-card">
                <span>الرصيد النهائي كما في {{ $dateTo }}</span>
                <strong style="color: #1d4ed8;">{{ number_format($summaryTotals['ending_balance'], 2) }}</strong>
            </div>
        </div>

        {{-- جدول الملخص الشامل لأرصدة الصناديق والبنك --}}
        <h3 style="margin: 14px 0 6px; font-size: 15.5px; color: #1e3a8a;">
            <i class="fa-solid fa-table-list"></i> ملخص أرصدة وحركة الحسابات
        </h3>
        <table class="statement-table" id="accounts-summary-table">
            <thead>
                <tr>
                    <th>الحساب</th>
                    <th>النوع</th>
                    <th>الفرع</th>
                    <th>الرصيد السابق</th>
                    <th>إجمالي الوارد (+)</th>
                    <th>إجمالي الصادر (-)</th>
                    <th>صافي الحركة</th>
                    <th>الرصيد بنهاية الفترة</th>
                    <th>الرصيد الحالي بالنظام</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($accountLedgers as $ledger)
                    @php $acc = $ledger['account']; @endphp
                    <tr>
                        <td style="font-weight: 700;">{{ $acc->account }}</td>
                        <td>
                            @if ($acc->type === 'bank')
                                <span class="badge-type badge-casher-bank">بنك</span>
                            @else
                                <span class="badge-type badge-casher-cash">صندوق</span>
                            @endif
                        </td>
                        <td>{{ $acc->branch?->branch ?? '-' }}</td>
                        <td>{{ number_format($ledger['previous_balance'], 2) }}</td>
                        <td class="amount-inflow">{{ number_format($ledger['period_inflow'], 2) }}</td>
                        <td class="amount-outflow">{{ number_format($ledger['period_outflow'], 2) }}</td>
                        <td style="font-weight: 700; color: {{ $ledger['net_change'] >= 0 ? '#15803d' : '#dc2626' }};">
                            {{ number_format($ledger['net_change'], 2) }}
                        </td>
                        <td class="amount-balance">{{ number_format($ledger['ending_balance'], 2) }}</td>
                        <td style="font-weight: 700;">{{ number_format($ledger['current_balance'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="padding: 20px; color: #64748b;">لا توجد حسابات مطابقة للتصفية المحددة.</td>
                    </tr>
                @endforelse
            </tbody>
            @if (count($accountLedgers) > 1)
                <tfoot>
                    <tr>
                        <th colspan="3">الإجمالي الكلي</th>
                        <th>{{ number_format($summaryTotals['previous_balance'], 2) }}</th>
                        <th class="amount-inflow">{{ number_format($summaryTotals['period_inflow'], 2) }}</th>
                        <th class="amount-outflow">{{ number_format($summaryTotals['period_outflow'], 2) }}</th>
                        <th>{{ number_format($summaryTotals['net_change'], 2) }}</th>
                        <th class="amount-balance">{{ number_format($summaryTotals['ending_balance'], 2) }}</th>
                        <th>{{ number_format($summaryTotals['current_balance'], 2) }}</th>
                    </tr>
                </tfoot>
            @endif
        </table>

        {{-- الجداول التفصيلية لحركات كل حساب --}}
        @foreach ($accountLedgers as $ledgerIdx => $ledger)
            @php $acc = $ledger['account']; @endphp
            <div class="account-ledger-section">
                <div class="account-ledger-title">
                    <h3>
                        <i class="fa-solid {{ $acc->type === 'bank' ? 'fa-building-columns' : 'fa-cash-register' }}"></i>
                        {{ $acc->account }}
                        <span style="font-size: 12.5px; color: #475569; font-weight: 600;">
                            ({{ $acc->type === 'bank' ? 'حساب بنكي' : 'صندوق نقدي' }}{{ $acc->branch ? ' — '.$acc->branch->branch : '' }})
                        </span>
                    </h3>
                    <div style="font-size: 13px; color: #334155;">
                        عدد الحركات: <strong>{{ count($ledger['movements']) }}</strong>
                        | الرصيد بنهاية الفترة: <strong style="color: #1d4ed8;">{{ number_format($ledger['ending_balance'], 2) }}</strong>
                    </div>
                </div>

                <table class="statement-table" @if ($ledgerIdx === 0 && count($accountLedgers) === 1) id="accounts-movement-export-table" @endif>
                    <thead>
                        <tr>
                            <th style="width: 42px;">#</th>
                            <th style="width: 100px;">التاريخ</th>
                            <th style="width: 145px;">نوع الحركة</th>
                            <th style="width: 110px;">المرجع / الفاتورة</th>
                            <th style="min-width: 220px;">البيان / التفاصيل</th>
                            <th style="width: 115px;">وارد (+)</th>
                            <th style="width: 115px;">صادر (-)</th>
                            <th style="width: 125px;">الرصيد التراكمي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="prev-balance-row">
                            <td>-</td>
                            <td>ما قبل {{ $dateFrom }}</td>
                            <td><span class="badge-type" style="background: #fef3c7; color: #92400e;">رصيد سابق</span></td>
                            <td>-</td>
                            <td style="text-align: right;">الرصيد الافتتاحي / المرحّل قبل الفترة المحددة</td>
                            <td>-</td>
                            <td>-</td>
                            <td class="amount-balance">{{ number_format($ledger['previous_balance'], 2) }}</td>
                        </tr>
                        @forelse ($ledger['movements'] as $mIdx => $move)
                            <tr>
                                <td>{{ $mIdx + 1 }}</td>
                                <td>{{ $move['date'] }}</td>
                                <td><span class="badge-type {{ $move['badge_class'] }}">{{ $move['type'] }}</span></td>
                                <td>{{ $move['reference'] }}</td>
                                <td style="text-align: right;">{{ $move['description'] }}</td>
                                <td class="{{ $move['inflow'] > 0 ? 'amount-inflow' : '' }}">
                                    {{ $move['inflow'] > 0 ? number_format($move['inflow'], 2) : '-' }}
                                </td>
                                <td class="{{ $move['outflow'] > 0 ? 'amount-outflow' : '' }}">
                                    {{ $move['outflow'] > 0 ? number_format($move['outflow'], 2) : '-' }}
                                </td>
                                <td class="amount-balance">{{ number_format($move['balance'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="padding: 18px; color: #64748b;">
                                    لا توجد حركات مسجلة على هذا الحساب خلال الفترة المحددة.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="5" style="text-align: right;">إجمالي حركات الفترة ({{ $acc->account }}):</th>
                            <th class="amount-inflow">{{ number_format($ledger['period_inflow'], 2) }}</th>
                            <th class="amount-outflow">{{ number_format($ledger['period_outflow'], 2) }}</th>
                            <th class="amount-balance">{{ number_format($ledger['ending_balance'], 2) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endforeach

        {{-- جدول موحد مخفي لتصدير جميع الحركات دفعة واحدة إلى إكسل عند عرض أكثر من حساب --}}
        @if (count($accountLedgers) !== 1)
            <table id="accounts-movement-export-table" style="display: none;">
                <thead>
                    <tr>
                        <th>الحساب</th>
                        <th>النوع</th>
                        <th>التاريخ</th>
                        <th>نوع الحركة</th>
                        <th>المرجع</th>
                        <th>البيان</th>
                        <th>وارد (+)</th>
                        <th>صادر (-)</th>
                        <th>الرصيد التراكمي</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($accountLedgers as $ledger)
                        @php $acc = $ledger['account']; @endphp
                        <tr>
                            <td>{{ $acc->account }}</td>
                            <td>{{ $acc->type === 'bank' ? 'بنك' : 'صندوق' }}</td>
                            <td>ما قبل {{ $dateFrom }}</td>
                            <td>رصيد سابق</td>
                            <td>-</td>
                            <td>رصيد ما قبل الفترة</td>
                            <td>0.00</td>
                            <td>0.00</td>
                            <td>{{ number_format($ledger['previous_balance'], 2, '.', '') }}</td>
                        </tr>
                        @foreach ($ledger['movements'] as $move)
                            <tr>
                                <td>{{ $acc->account }}</td>
                                <td>{{ $acc->type === 'bank' ? 'بنك' : 'صندوق' }}</td>
                                <td>{{ $move['date'] }}</td>
                                <td>{{ $move['type'] }}</td>
                                <td>{{ $move['reference'] }}</td>
                                <td>{{ $move['description'] }}</td>
                                <td>{{ number_format($move['inflow'], 2, '.', '') }}</td>
                                <td>{{ number_format($move['outflow'], 2, '.', '') }}</td>
                                <td>{{ number_format($move['balance'], 2, '.', '') }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
