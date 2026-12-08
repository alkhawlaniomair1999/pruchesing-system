@extends('include.app')
@section('title')
    كشف حساب مورد
@endsection

@section('page')
    كشف حساب مورد
@endsection

@section('main')
    <style>
        .statement-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 14px;
        }

        .statement-table th, .statement-table td {
            border: 1px solid #ccc;
            padding: 10px 8px;
            text-align: center;
        }

        .statement-table thead th {
            background-color: #2563eb;
            color: #000000 !important;
            font-weight: 600;
        }

        .statement-table tfoot th, .statement-table tfoot td {
            background-color: #f1f3f5;
            color: #000000 !important;
            font-weight: bold;
        }

        .prev-balance-row td {
            background-color: #fff8e1;
            font-weight: bold;
        }

        .amount-credit {
            color: #16a34a;
            font-weight: bold;
        }

        .amount-debit {
            color: #dc2626;
            font-weight: bold;
        }

        .amount-balance {
            color: #1d4ed8;
            font-weight: bold;
        }

        .badge-type {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-invoice {
            background-color: #e3f2fd;
            color: #0d47a1;
        }

        .badge-payment {
            background-color: #fbe9e7;
            color: #b71c1c;
        }

        .badge-supply {
            background-color: #e8f5e9;
            color: #1b5e20;
        }

        .badge-detail {
            background-color: #f3e5f5;
            color: #4a148c;
        }

        .badge-discount {
            background-color: #dcfce7;
            color: #166534;
        }
    </style>

    <div class="btn-toolbar">
        <button class="print_btn btn-print-action" onclick="window.print()">
            <i class="fa-solid fa-print"></i> طباعة التقرير
        </button>
        <button class="print_btn btn-excel-action" onclick="exportTableToExcel('supplier-statement-table', 'كشف_حساب_مورد_{{ $supplier->supplier }}_{{ $dateFrom }}_{{ $dateTo }}')">
            <i class="fa-solid fa-file-excel"></i> تصدير إكسل
        </button>
        <button class="print_btn btn-back-action" onclick="window.location.href='{{ route('reports.index') }}'">
            <i class="fa-solid fa-arrow-right"></i> عودة للتقارير
        </button>
    </div>

    <div class="page-border printable-content">
        {{-- الترويسة الرسمية --}}
        @include('components.report-header')

        <h2 style="text-align: center; margin-bottom: 15px; color: #222;">
            <i class="fa-solid fa-file-invoice-dollar" style="color: #007bff;"></i> كشف حساب مورد
        </h2>

        {{-- بيانات المورد والفترة --}}
        <div class="report-meta">
            <div class="report-meta-item">
                <span>اسم المورد:</span>
                <strong>{{ $supplier->supplier }}</strong>
            </div>
            <div class="report-meta-item">
                <span>الرقم الضريبي للمورد:</span>
                <strong>{{ $supplier->tax_number ?: '-' }}</strong>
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
                <span>تاريخ التقرير:</span>
                <strong>{{ date('Y-m-d H:i') }}</strong>
            </div>
        </div>

        {{-- جدول كشف الحساب --}}
        <table class="statement-table" id="supplier-statement-table">
            <thead>
                <tr>
                    <th style="width: 40px;">#</th>
                    <th style="width: 100px;">التاريخ</th>
                    <th style="width: 110px;">نوع الحركة</th>
                    <th style="width: 100px;">رقم الفاتورة</th>
                    <th style="min-width: 200px;">البيان / التفاصيل</th>
                    <th style="width: 110px;">مدين (سداد)</th>
                    <th style="width: 110px;">دائن (فواتير)</th>
                    <th style="width: 120px;">الرصيد المستحق</th>
                </tr>
            </thead>
            <tbody>
                {{-- صف الرصيد السابق قبل تاريخ البداية --}}
                <tr class="prev-balance-row">
                    <td>-</td>
                    <td>ما قبل {{ $dateFrom }}</td>
                    <td><span class="badge-type" style="background:#fff3cd; color:#856404;">رصيد سابق</span></td>
                    <td>-</td>
                    <td class="text-right">رصيد ما قبل الفترة المحددة</td>
                    <td class="{{ ($previousDebit ?? 0) > 0 ? 'amount-debit' : '' }}">
                        {{ ($previousDebit ?? 0) > 0 ? number_format($previousDebit, 2) : '-' }}
                    </td>
                    <td class="{{ ($previousCredit ?? 0) > 0 ? 'amount-credit' : '' }}">
                        {{ ($previousCredit ?? 0) > 0 ? number_format($previousCredit, 2) : '-' }}
                    </td>
                    <td class="amount-balance">{{ number_format($previousBalance, 2) }}</td>
                </tr>

                {{-- الحركات خلال الفترة --}}
                @php $counter = 1; @endphp
                @forelse ($calculatedMovements as $move)
                    <tr>
                        <td>{{ $counter++ }}</td>
                        <td>{{ $move['date'] }}</td>
                        <td>
                            @if($move['type'] == 'فاتورة مشتريات')
                                <span class="badge-type badge-invoice">{{ $move['type'] }}</span>
                            @elseif($move['type'] == 'سند دفع')
                                <span class="badge-type badge-payment">{{ $move['type'] }}</span>
                            @elseif($move['type'] == 'توريد آجل')
                                <span class="badge-type badge-supply">{{ $move['type'] }}</span>
                            @elseif($move['type'] == 'خصم سداد')
                                <span class="badge-type badge-discount">{{ $move['type'] }}</span>
                            @else
                                <span class="badge-type badge-detail">{{ $move['type'] }}</span>
                            @endif
                        </td>
                        <td style="font-weight: {{ $move['invoice_number'] !== '-' ? 'bold' : 'normal' }};">
                            {{ $move['invoice_number'] }}
                        </td>
                        <td class="text-right">{{ $move['description'] }}</td>
                        <td class="{{ $move['debit'] > 0 ? 'amount-debit' : '' }}">
                            {{ $move['debit'] > 0 ? number_format($move['debit'], 2) : '-' }}
                        </td>
                        <td class="{{ $move['credit'] > 0 ? 'amount-credit' : '' }}">
                            {{ $move['credit'] > 0 ? number_format($move['credit'], 2) : '-' }}
                        </td>
                        <td class="amount-balance">{{ number_format($move['balance'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="padding: 25px; color: #888;">
                            لا توجد حركات مسجلة لهذا المورد خلال هذه الفترة.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" class="text-right" style="font-size: 15px;">إجمالي حركات الفترة:</th>
                    <th class="amount-debit">{{ number_format($totalDebit, 2) }}</th>
                    <th class="amount-credit">{{ number_format($totalCredit, 2) }}</th>
                    <th>-</th>
                </tr>
                <tr>
                    <th colspan="5" class="text-right" style="font-size: 15px;">الإجمالي الكلي شاملاً الرصيد السابق:</th>
                    <th class="amount-debit">{{ number_format($totalDebit + ($previousDebit ?? 0), 2) }}</th>
                    <th class="amount-credit">{{ number_format($totalCredit + ($previousCredit ?? 0), 2) }}</th>
                    <th>-</th>
                </tr>
                <tr style="background-color: #e9ecef; font-size: 16px;">
                    <th colspan="5" class="text-right">
                        صافي الرصيد النهائي المستحق للمورد:
                    </th>
                    <th colspan="3" class="amount-balance" style="font-size: 17px;">
                        {{ number_format($finalBalance, 2) }} ريال
                        <span style="font-size: 12px; font-weight: normal; color: #555;">
                            ({{ $finalBalance >= 0 ? 'مستحق للمورد' : 'مستحق على المورد' }})
                        </span>
                    </th>
                </tr>
            </tfoot>
        </table>
    </div>
@endsection
