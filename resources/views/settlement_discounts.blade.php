@extends('include.app')
@section('title')
    خصم سداد الفواتير
@endsection

@section('page')
    خصم سداد الفواتير
@endsection

@section('main')
    <style>
        .discount-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(215px, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }

        .discount-stat-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            text-align: center;
        }

        .discount-stat-card .stat-label {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 6px;
            font-weight: 600;
        }

        .discount-stat-card .stat-value {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
        }

        .invoice-preview-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 16px;
            margin: 14px 0;
        }

        .invoice-preview-banner {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 12px;
            font-size: 14px;
            color: #065f46;
        }

        .badge-discount-tag {
            background: #dcfce7;
            color: #166534;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }
    </style>

    @if (session('success'))
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">
            <i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul style="margin: 0; padding-right: 20px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 15px;">
            <h2 style="margin: 0;">
                <i class="fa-solid fa-percent" style="color: #059669;"></i>
                خصم سداد الفواتير (تخفيض رصيد المورد وأسعار الأصناف في التقارير)
            </h2>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ url('/pay') }}" class="button_add" style="text-decoration: none; background: #2563eb;">
                    <i class="fa-solid fa-hand-holding-dollar"></i> قيد تسديد
                </a>
                <a href="{{ url('/details') }}" class="button_add" style="text-decoration: none; background: #475569;">
                    <i class="fa-solid fa-calendar-check"></i> التسجيل اليومي
                </a>
            </div>
        </div>

        {{-- بطاقات ملخص خصومات السداد --}}
        @php
            $totalDiscountsCount = $discounts->count();
            $totalOriginalInvoices = $discounts->sum('original_invoice_total');
            $totalDiscountAmount = $discounts->sum('discount_amount');
            $totalNetAfterDiscount = max($totalOriginalInvoices - $totalDiscountAmount, 0);
        @endphp
        <div class="discount-summary-grid no-print">
            <div class="discount-stat-card">
                <div class="stat-label">عدد عمليات خصم السداد</div>
                <div class="stat-value" style="color: #1d4ed8;">{{ $totalDiscountsCount }}</div>
            </div>
            <div class="discount-stat-card">
                <div class="stat-label">إجمالي الفواتير الأصلية (في التسجيل اليومي)</div>
                <div class="stat-value" style="color: #334155;">{{ number_format((float) $totalOriginalInvoices, 2) }}</div>
            </div>
            <div class="discount-stat-card">
                <div class="stat-label">إجمالي مبالغ الخصم المكتسبة</div>
                <div class="stat-value" style="color: #059669;">{{ number_format((float) $totalDiscountAmount, 2) }}</div>
            </div>
            <div class="discount-stat-card">
                <div class="stat-label">صافي الفواتير بعد الخصم (في التقارير)</div>
                <div class="stat-value" style="color: #0284c7;">{{ number_format((float) $totalNetAfterDiscount, 2) }}</div>
            </div>
        </div>

        {{-- نموذج إضافة خصم سداد --}}
        <div class="custom-form-container no-print">
            <div class="custom-form-header">
                <button type="button" id="toggleButton" onclick="toggleForm()">-</button>
                <h2 class="custom-form-title">نموذج إضافة خصم سداد فاتورة</h2>
                <p></p>
            </div>

            <form action="{{ route('settlement-discounts.store') }}" method="POST" id="settlement-discount-form">
                @csrf
                <div class="form-grid">
                    <div class="form-group">
                        <label for="invoice_selector">رقم الفاتورة:</label>
                        <select name="invoice_number" id="invoice_selector" required onchange="onInvoiceSelected(this.value)">
                            <option value="" disabled selected>-- ابحث واختر رقم الفاتورة --</option>
                            @foreach ($invoicesMap as $invNo => $invData)
                                <option value="{{ $invNo }}"
                                        data-supplier-id="{{ $invData['supplier_id'] ?? '' }}"
                                        {{ old('invoice_number') == $invNo ? 'selected' : '' }}>
                                    فاتورة رقم ({{ $invNo }}) - {{ $invData['date'] }} - {{ $invData['supplier_name'] }} - قيمة الفاتورة: {{ number_format($invData['original_total'], 2) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="supplier_selector">اسم المورد:</label>
                        <select name="supplier_id" id="supplier_selector" required>
                            <option value="" disabled selected>-- ابحث واختر المورد --</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->supplier }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="discount_amount_input">مبلغ الخصم:</label>
                        <input type="number" step="0.01" min="0.01" name="discount_amount" id="discount_amount_input"
                               value="{{ old('discount_amount') }}" required placeholder="أدخل مبلغ الخصم..."
                               oninput="renderInvoiceDiscountPreview()">
                    </div>

                    <div class="form-group">
                        <label for="discount_date_input">التاريخ:</label>
                        <input type="date" name="discount_date" id="discount_date_input"
                               value="{{ old('discount_date', now()->subDay()->toDateString()) }}" required>
                    </div>

                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label for="discount_notes_input">ملاحظات / البيان (اختياري):</label>
                        <input type="text" name="notes" id="discount_notes_input"
                               value="{{ old('notes') }}" placeholder="مثال: خصم سداد نقدي على الفاتورة...">
                    </div>
                </div>

                {{-- جدول معاينة أثر الخصم على أصناف الفاتورة في التقارير --}}
                <div id="invoice-preview-wrapper" class="invoice-preview-box" style="display: none;">
                    <div id="invoice-preview-banner" class="invoice-preview-banner"></div>
                    <h4 style="margin: 0 0 10px 0; color: #0f172a;">
                        <i class="fa-solid fa-table-list" style="color: #059669;"></i>
                        معاينة توزيع الخصم على أسعار أصناف الفاتورة (تبقى القيمة الأصلية في التسجيل اليومي وتنخفض فقط في التقارير ونزل خلال المدة):
                    </h4>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; background: #fff;">
                            <thead>
                                <tr style="background: #065f46; color: #fff;">
                                    <th>الصنف</th>
                                    <th>البيان</th>
                                    <th>الفرع</th>
                                    <th>الكمية</th>
                                    <th>الإجمالي الأصلي (بالتسجيل اليومي)</th>
                                    <th>سعر الوحدة الأصلي</th>
                                    <th>نصيب الصنف من الخصم</th>
                                    <th>الإجمالي بعد الخصم (في التقارير)</th>
                                    <th>سعر الوحدة بعد الخصم (في التقارير)</th>
                                </tr>
                            </thead>
                            <tbody id="invoice-preview-tbody"></tbody>
                        </table>
                    </div>
                </div>

                <button type="submit" class="button_add" style="background: #059669; margin-top: 10px;">
                    <i class="fa-solid fa-check"></i> حفظ خصم السداد
                </button>
            </form>
        </div>

        <hr style="margin: 25px 0; border-color: #e2e8f0;">

        {{-- فلتر التاريخ والبحث وأزرار الطباعة والتصدير --}}
        <form action="{{ route('settlement-discounts.index') }}" method="GET" class="no-print" style="background: #f8fafc; padding: 15px; border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 18px;">
            <div style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end;">
                <div class="form-group" style="flex: 1; min-width: 180px; margin-bottom: 0;">
                    <label for="filter_date_from">من تاريخ:</label>
                    <input type="date" id="filter_date_from" name="date_from" value="{{ $dateFrom ?? '' }}">
                </div>
                <div class="form-group" style="flex: 1; min-width: 180px; margin-bottom: 0;">
                    <label for="filter_date_to">إلى تاريخ:</label>
                    <input type="date" id="filter_date_to" name="date_to" value="{{ $dateTo ?? '' }}">
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="button_add" style="margin: 0; padding: 10px 20px;">
                        <i class="fa-solid fa-magnifying-glass"></i> تصفية بالتاريخ
                    </button>
                    @if($dateFrom || $dateTo)
                        <a href="{{ route('settlement-discounts.index') }}" class="button_add" style="margin: 0; padding: 10px 18px; background: #64748b; text-decoration: none;">
                            <i class="fa-solid fa-rotate-left"></i> عرض الكل
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="no-print" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
            <div class="search-container" style="flex: 1; min-width: 260px; margin: 0;">
                <input type="text" id="discountsSearchInput" placeholder="ابحث في سجل خصومات السداد (رقم الفاتورة، اسم المورد، التاريخ...)"
                       onkeyup="searchTable(this, 'settlement-discounts-table')">
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="button" class="print_btn btn-print-action" onclick="window.print()">
                    <i class="fa-solid fa-print"></i> طباعة السجل
                </button>
                <button type="button" class="print_btn btn-excel-action" onclick="exportTableToExcel('settlement-discounts-table', 'سجل_خصومات_السداد')">
                    <i class="fa-solid fa-file-excel"></i> تصدير إكسل
                </button>
            </div>
        </div>

        {{-- جدول سجل خصومات السداد --}}
        <div style="overflow-x: auto;">
            <table id="settlement-discounts-table">
                <thead>
                    <tr>
                        <th onclick="sortTable(0, 'settlement-discounts-table')">م</th>
                        <th onclick="sortTable(1, 'settlement-discounts-table')">التاريخ</th>
                        <th onclick="sortTable(2, 'settlement-discounts-table')">رقم الفاتورة</th>
                        <th onclick="sortTable(3, 'settlement-discounts-table')">اسم المورد</th>
                        <th onclick="sortTable(4, 'settlement-discounts-table')">قيمة الفاتورة الأصلية</th>
                        <th onclick="sortTable(5, 'settlement-discounts-table')">مبلغ الخصم</th>
                        <th onclick="sortTable(6, 'settlement-discounts-table')">صافي الفاتورة في التقارير</th>
                        <th onclick="sortTable(7, 'settlement-discounts-table')">ملاحظات</th>
                        <th class="no-print">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($discounts as $index => $disc)
                        @php
                            $origVal = round((float) $disc->original_invoice_total, 2);
                            $discVal = round((float) $disc->discount_amount, 2);
                            $netVal = max(round($origVal - $discVal, 2), 0);
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $disc->discount_date ? $disc->discount_date->format('Y-m-d') : '-' }}</td>
                            <td style="font-weight: 700;">{{ $disc->invoice_number }}</td>
                            <td style="font-weight: 700;">{{ $disc->supplier->supplier ?? '-' }}</td>
                            <td>{{ number_format($origVal, 2) }}</td>
                            <td>
                                <span class="badge-discount-tag">{{ number_format($discVal, 2) }}</span>
                            </td>
                            <td style="font-weight: 800; color: #0284c7;">{{ number_format($netVal, 2) }}</td>
                            <td>{{ $disc->notes ?: '-' }}</td>
                            <td class="actions no-print">
                                <button type="button" class="btn-edit"
                                        onclick="openEditDiscountModal({{ $disc->id }}, '{{ addslashes($disc->invoice_number) }}', {{ $disc->supplier_id }}, {{ $discVal }}, '{{ $disc->discount_date ? $disc->discount_date->format('Y-m-d') : '' }}', '{{ addslashes((string) $disc->notes) }}')">
                                    <i class="fa-solid fa-pen"></i> تعديل
                                </button>
                                <form action="{{ route('settlement-discounts.destroy', $disc->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('هل أنت متأكد من حذف خصم السداد وعكس العملية من رصيد المورد والتقارير؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-delete">
                                        <i class="fa-solid fa-trash"></i> حذف
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 22px; color: #64748b;">
                                لا توجد عمليات خصم سداد مسجلة حتى الآن.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($discounts->count() > 0)
                    <tfoot>
                        <tr style="background: #f1f5f9; font-weight: bold;">
                            <th colspan="4" style="text-align: center; color: #000;">الإجمالي</th>
                            <th style="color: #000;">{{ number_format((float) $totalOriginalInvoices, 2) }}</th>
                            <th style="color: #059669;">{{ number_format((float) $totalDiscountAmount, 2) }}</th>
                            <th style="color: #0284c7;">{{ number_format((float) $totalNetAfterDiscount, 2) }}</th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <div id="pagination-discounts" class="pagination no-print"></div>
    </div>

    {{-- نافذة تعديل خصم السداد --}}
    <div id="editDiscountModal" class="modal no-print" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeEditDiscountModal()">&times;</span>
            <h3><i class="fa-solid fa-pen-to-square"></i> تعديل خصم سداد</h3>
            <form action="{{ route('settlement-discounts.update') }}" method="POST">
                @csrf
                <input type="hidden" name="id" id="edit_discount_id">

                <div class="form-group">
                    <label for="edit_invoice_number">رقم الفاتورة:</label>
                    <input type="text" name="invoice_number" id="edit_invoice_number" required>
                </div>

                <div class="form-group">
                    <label for="edit_supplier_id">اسم المورد:</label>
                    <select name="supplier_id" id="edit_supplier_id" required>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->supplier }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="edit_discount_amount">مبلغ الخصم:</label>
                    <input type="number" step="0.01" min="0.01" name="discount_amount" id="edit_discount_amount" required>
                </div>

                <div class="form-group">
                    <label for="edit_discount_date">التاريخ:</label>
                    <input type="date" name="discount_date" id="edit_discount_date" required>
                </div>

                <div class="form-group">
                    <label for="edit_discount_notes">ملاحظات:</label>
                    <input type="text" name="notes" id="edit_discount_notes">
                </div>

                <button type="submit" class="button_add" style="background: #059669; width: 100%; margin-top: 10px;">
                    <i class="fa-solid fa-floppy-disk"></i> حفظ التعديلات
                </button>
            </form>
        </div>
    </div>

    <script>
        const invoicesDataMap = @json($invoicesMap);

        function onInvoiceSelected(invoiceNo) {
            if (!invoiceNo || !invoicesDataMap[invoiceNo]) {
                document.getElementById('invoice-preview-wrapper').style.display = 'none';
                return;
            }

            const inv = invoicesDataMap[invoiceNo];
            if (inv.supplier_id) {
                const supplierSelect = document.getElementById('supplier_selector');
                supplierSelect.value = inv.supplier_id;
                supplierSelect.dispatchEvent(new Event('change'));
            }

            const discountInput = document.getElementById('discount_amount_input');
            discountInput.max = inv.original_total;

            renderInvoiceDiscountPreview();
        }

        function renderInvoiceDiscountPreview() {
            const invoiceNo = document.getElementById('invoice_selector').value;
            const wrapper = document.getElementById('invoice-preview-wrapper');
            const banner = document.getElementById('invoice-preview-banner');
            const tbody = document.getElementById('invoice-preview-tbody');

            if (!invoiceNo || !invoicesDataMap[invoiceNo]) {
                wrapper.style.display = 'none';
                return;
            }

            const inv = invoicesDataMap[invoiceNo];
            const enteredDiscount = parseFloat(document.getElementById('discount_amount_input').value) || 0;
            const totalDiscount = Math.min(enteredDiscount + (parseFloat(inv.previous_discount) || 0), inv.original_total);
            const netInvoiceTotal = Math.max(inv.original_total - totalDiscount, 0);

            banner.innerHTML = `
                <div><strong>رقم الفاتورة:</strong> ${inv.invoice_number}</div>
                <div><strong>تاريخ الفاتورة:</strong> ${inv.date}</div>
                <div><strong>المورد:</strong> ${inv.supplier_name}</div>
                <div><strong>الإجمالي الأصلي (بالتسجيل اليومي):</strong> ${Number(inv.original_total).toFixed(2)}</div>
                <div><strong>خصم سابق:</strong> ${Number(inv.previous_discount).toFixed(2)}</div>
                <div><strong>الخصم الحالي:</strong> ${Number(enteredDiscount).toFixed(2)}</div>
                <div><strong>صافي الفاتورة في التقارير:</strong> <span style="color:#0284c7;font-weight:800;">${Number(netInvoiceTotal).toFixed(2)}</span></div>
            `;

            tbody.innerHTML = '';
            let allocated = 0;
            const count = inv.items.length;

            inv.items.forEach((item, idx) => {
                let share = 0;
                if (inv.original_total > 0 && totalDiscount > 0) {
                    if (idx === count - 1) {
                        share = Number((totalDiscount - allocated).toFixed(2));
                    } else {
                        share = Number((totalDiscount * (item.original_total / inv.original_total)).toFixed(2));
                        allocated = Number((allocated + share).toFixed(2));
                    }
                }

                const newTotal = Math.max(item.original_total - share, 0);
                const newPriceBeforeTax = item.tax === 'True' ? (newTotal / 1.15) : newTotal;
                const qtyText = item.quantity !== null ? `${Number(item.quantity).toFixed(2)} ${item.unit_name || ''}` : '-';
                const origUnitPriceText = item.original_unit_price !== null ? Number(item.original_unit_price).toFixed(2) : '-';
                const newUnitPriceText = (item.quantity !== null && item.quantity > 0)
                    ? Number(newPriceBeforeTax / item.quantity).toFixed(2)
                    : '-';

                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td style="font-weight:700;">${item.item_name}</td>
                    <td>${item.detail}</td>
                    <td>${item.branch_name}</td>
                    <td>${qtyText}</td>
                    <td>${Number(item.original_total).toFixed(2)}</td>
                    <td>${origUnitPriceText}</td>
                    <td style="color:#059669;font-weight:700;">${Number(share).toFixed(2)}</td>
                    <td style="color:#0284c7;font-weight:800;">${Number(newTotal).toFixed(2)}</td>
                    <td style="color:#0284c7;font-weight:700;">${newUnitPriceText}</td>
                `;
                tbody.appendChild(tr);
            });

            wrapper.style.display = 'block';
        }

        function openEditDiscountModal(id, invoiceNumber, supplierId, amount, date, notes) {
            document.getElementById('edit_discount_id').value = id;
            document.getElementById('edit_invoice_number').value = invoiceNumber;
            const supSelect = document.getElementById('edit_supplier_id');
            supSelect.value = supplierId;
            supSelect.dispatchEvent(new Event('change'));
            document.getElementById('edit_discount_amount').value = Number(amount).toFixed(2);
            document.getElementById('edit_discount_date').value = date;
            document.getElementById('edit_discount_notes').value = notes || '';
            document.getElementById('editDiscountModal').style.display = 'block';
        }

        function closeEditDiscountModal() {
            document.getElementById('editDiscountModal').style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (typeof paginateTable === 'function') {
                paginateTable('settlement-discounts-table', 'pagination-discounts', 15);
            }
        });
    </script>
@endsection
