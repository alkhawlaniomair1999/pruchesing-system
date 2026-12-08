@extends('include.app')
@section('title')
    تقرير الضريبة
@endsection

@section('page')
    تقرير الضريبة
@endsection

@section('main')
    <style>
        .tax-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 14px;
        }

        .tax-table th, .tax-table td {
            border: 1px solid #ccc;
            padding: 10px 8px;
            text-align: center;
        }

        .tax-table thead th {
            background-color: #16a34a;
            color: #fff;
            font-weight: 600;
        }

        .tax-table tfoot th, .tax-table tfoot td {
            background-color: #f1f3f5;
            color: #000000 !important;
            font-weight: bold;
            font-size: 14px;
        }

        .amount-after {
            color: #16a34a;
            font-weight: bold;
        }

        .total-row {
            background-color: #e8f5e9 !important;
            font-size: 15px;
        }
    </style>

    <div class="btn-toolbar">
        <button class="print_btn btn-print-action" onclick="window.print()">
            <i class="fa-solid fa-print"></i> طباعة التقرير
        </button>
        <button class="print_btn btn-excel-action" onclick="exportTableToExcel('tax-report-table', 'تقرير_الضريبة_{{ $dateFrom }}_{{ $dateTo }}')">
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
            <i class="fa-solid fa-percent" style="color: #28a745;"></i> تقرير الضريبة
        </h2>

        {{-- بيانات الفترة --}}
        <div class="report-meta">
            <div class="report-meta-item">
                <span>من تاريخ:</span>
                <strong>{{ $dateFrom }}</strong>
            </div>
            <div class="report-meta-item">
                <span>إلى تاريخ:</span>
                <strong>{{ $dateTo }}</strong>
            </div>
            <div class="report-meta-item">
                <span>عدد السجلات:</span>
                <strong>{{ $reportRows->count() }}</strong>
            </div>
            <div class="report-meta-item">
                <span>تاريخ التقرير:</span>
                <strong>{{ date('Y-m-d H:i') }}</strong>
            </div>
        </div>

        {{-- جدول التقرير --}}
        <table class="tax-table" id="tax-report-table">
            <thead>
                <tr>
                    <th style="width: 40px;">#</th>
                    <th style="width: 100px;">تاريخ الفاتورة</th>
                    <th style="width: 110px;">رقم الفاتورة</th>
                    <th style="min-width: 150px;">اسم المورد</th>
                    <th style="width: 140px;">الرقم الضريبي للمورد</th>
                    <th style="width: 130px;">المبلغ قبل الضريبة</th>
                    <th style="width: 130px;">مبلغ الضريبة (15%)</th>
                    <th style="width: 130px;">المبلغ بعد الضريبة</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reportRows as $index => $row)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $row['date'] }}</td>
                        <td style="font-weight: {{ $row['invoice_number'] !== '-' ? 'bold' : 'normal' }};">
                            {{ $row['invoice_number'] }}
                        </td>
                        <td class="text-right">{{ $row['supplier_name'] }}</td>
                        <td>{{ $row['supplier_tax_number'] ?? '-' }}</td>
                        <td class="amount-before">{{ number_format($row['amount_before_tax'], 2) }}</td>
                        <td class="amount-tax">{{ number_format($row['tax_amount'], 2) }}</td>
                        <td class="amount-after">{{ number_format($row['amount_after_tax'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="padding: 30px; color: #888; text-align: center;">
                            <i class="fa-solid fa-circle-info" style="font-size: 20px; display: block; margin-bottom: 8px;"></i>
                            لا توجد فواتير ضريبية في الفترة المحددة.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <th colspan="5" style="text-align: right; padding-right: 16px; font-size: 15px;">
                        <i class="fa-solid fa-calculator"></i> الإجمالي الكلي:
                    </th>
                    <th class="amount-before">{{ number_format($totalBeforeTax, 2) }}</th>
                    <th class="amount-tax">{{ number_format($totalTax, 2) }}</th>
                    <th class="amount-after">{{ number_format($totalAfterTax, 2) }}</th>
                </tr>
            </tfoot>
        </table>

        {{-- ملخص إجمالي --}}
        <div style="margin-top: 20px; padding: 16px; background: #f8f9fa; border-radius: 8px; border: 1px solid #dee2e6;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 8px; font-size: 15px; font-weight: bold; color: #0056b3; text-align: right; width: 50%;">
                        إجمالي المبالغ قبل الضريبة:
                    </td>
                    <td style="padding: 8px; font-size: 16px; font-weight: bold; color: #0056b3; text-align: left;">
                        {{ number_format($totalBeforeTax, 2) }} ريال
                    </td>
                </tr>
                <tr>
                    <td style="padding: 8px; font-size: 15px; font-weight: bold; color: #dc3545; text-align: right;">
                        إجمالي مبالغ الضريبة (15%):
                    </td>
                    <td style="padding: 8px; font-size: 16px; font-weight: bold; color: #dc3545; text-align: left;">
                        {{ number_format($totalTax, 2) }} ريال
                    </td>
                </tr>
                <tr style="border-top: 2px solid #28a745;">
                    <td style="padding: 10px 8px; font-size: 16px; font-weight: bold; color: #28a745; text-align: right;">
                        إجمالي المبالغ بعد الضريبة:
                    </td>
                    <td style="padding: 10px 8px; font-size: 17px; font-weight: bold; color: #28a745; text-align: left;">
                        {{ number_format($totalAfterTax, 2) }} ريال
                    </td>
                </tr>
            </table>
        </div>
    </div>
@endsection
