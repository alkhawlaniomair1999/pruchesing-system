@extends('include.app')
@section('title')
    التقرير التفصيلي للتسجيل اليومي
@endsection

@section('page')
    التقرير التفصيلي للتسجيل اليومي
@endsection

@section('main')
    <style>
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 13px;
        }

        .details-table th,
        .details-table td {
            border: 1px solid #ccc;
            padding: 8px 6px;
            text-align: center;
        }

        .details-table thead th {
            background-color: #2563eb;
            color: #fff;
            font-weight: 600;
            white-space: nowrap;
        }

        .details-table tfoot th {
            background-color: #e8f0fe;
            font-weight: bold;
            font-size: 14px;
            color: #000;
        }
    </style>

    <div class="btn-toolbar">
        <button class="print_btn btn-print-action" onclick="window.print()">
            <i class="fa-solid fa-print"></i> طباعة التقرير
        </button>
        <button class="print_btn btn-excel-action"
            onclick="exportTableToExcel('details-report-table', 'التقرير_التفصيلي_للتسجيل_اليومي_{{ $dateFrom }}_{{ $dateTo }}')">
            <i class="fa-solid fa-file-excel"></i> تصدير إكسل
        </button>
        <button class="print_btn btn-back-action" onclick="window.location.href='{{ route('reports.index') }}'">
            <i class="fa-solid fa-arrow-right"></i> عودة للتقارير
        </button>
    </div>

    <div class="page-border printable-content">
        @include('components.report-header')

        <h2 style="text-align: center; margin-bottom: 15px; color: #222;">
            <i class="fa-solid fa-list-check" style="color: #4169E1;"></i> التقرير التفصيلي للتسجيل اليومي
        </h2>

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
                <span>الفرع:</span>
                <strong>{{ $selectedBranch->branch ?? 'جميع الفروع' }}</strong>
            </div>
            <div class="report-meta-item">
                <span>القسم:</span>
                <strong>{{ $selectedDepartment->name ?? 'جميع الأقسام' }}</strong>
            </div>
            <div class="report-meta-item">
                <span>طريقة الدفع:</span>
                <strong>
                    @if ($selectedPaymentMethod === 'cash')
                        نقد
                    @elseif ($selectedPaymentMethod === 'credit')
                        آجل
                    @else
                        الكل
                    @endif
                </strong>
            </div>
            <div class="report-meta-item">
                <span>عدد السجلات:</span>
                <strong>{{ $reportRows->count() }}</strong>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table class="details-table" id="details-report-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>التاريخ</th>
                        <th>رقم الفاتورة</th>
                        <th>التفصيل</th>
                        <th>الصنف</th>
                        <th>الكمية</th>
                        <th>الوحدة</th>
                        <th>سعر الوحدة</th>
                        <th>الحساب / المورد</th>
                        <th>مورد الضريبة</th>
                        <th>الرقم الضريبي</th>
                        <th>المبلغ قبل الضريبة</th>
                        <th>مبلغ الضريبة</th>
                        <th>الإجمالي</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportRows as $index => $row)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td style="white-space: nowrap;">{{ $row['date'] }}</td>
                            <td>{{ $row['invoice_number'] }}</td>
                            <td class="text-right">{{ $row['detail'] }}</td>
                            <td class="text-right">{{ $row['item'] }}</td>
                            <td>{{ $row['quantity'] !== null ? number_format((float) $row['quantity'], 2) : '-' }}</td>
                            <td>{{ $row['unit'] ?: '-' }}</td>
                            <td>{{ $row['unit_price'] !== null ? number_format($row['unit_price'], 2) : '-' }}</td>
                            <td class="text-right">{{ $row['account'] }}</td>
                            <td class="text-right">{{ $row['has_tax'] ? $row['tax_supplier'] : '-' }}</td>
                            <td>{{ $row['has_tax'] ? $row['tax_supplier_number'] : '-' }}</td>
                            <td class="amount-before">{{ number_format($row['price_before_tax'], 2) }}</td>
                            <td class="amount-tax">{{ number_format($row['tax_amount'], 2) }}</td>
                            <td class="amount-total">{{ number_format($row['total'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" style="padding: 30px; color: #888; text-align: center;">
                                <i class="fa-solid fa-circle-info" style="font-size: 20px; display: block; margin-bottom: 8px;"></i>
                                لا توجد سجلات في الفترة المحددة.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="11" style="text-align: right; padding-right: 16px;">
                            <i class="fa-solid fa-calculator"></i> الإجمالي الكلي:
                        </th>
                        <th class="amount-before">{{ number_format($totalBeforeTax, 2) }}</th>
                        <th class="amount-tax">{{ number_format($totalTax, 2) }}</th>
                        <th class="amount-total">{{ number_format($grandTotal, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="summary-box">
            <table style="width: 100%; border-collapse: collapse; box-shadow: none;">
                <tr>
                    <td style="color: #155724; text-align: right; width: 50%;">إجمالي المشتريات النقدية:</td>
                    <td style="color: #155724; text-align: left;">{{ number_format($cashTotal, 2) }} ريال</td>
                </tr>
                <tr>
                    <td style="color: #856404; text-align: right;">إجمالي المشتريات الآجلة:</td>
                    <td style="color: #856404; text-align: left;">{{ number_format($creditTotal, 2) }} ريال</td>
                </tr>
                <tr>
                    <td style="color: #0056b3; text-align: right;">إجمالي المبالغ قبل الضريبة:</td>
                    <td style="color: #0056b3; text-align: left;">{{ number_format($totalBeforeTax, 2) }} ريال</td>
                </tr>
                <tr>
                    <td style="color: #dc3545; text-align: right;">إجمالي مبالغ الضريبة:</td>
                    <td style="color: #dc3545; text-align: left;">{{ number_format($totalTax, 2) }} ريال</td>
                </tr>
                <tr style="border-top: 2px solid #28a745;">
                    <td style="color: #28a745; text-align: right; font-size: 16px;">الإجمالي العام:</td>
                    <td style="color: #28a745; text-align: left; font-size: 17px;">{{ number_format($grandTotal, 2) }} ريال</td>
                </tr>
            </table>
        </div>
    </div>
@endsection
