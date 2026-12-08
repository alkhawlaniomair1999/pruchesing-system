@extends('include.app')
@section('title')
    مرتجع المشتريات (فاتورة أو صنف)
@endsection

@section('page')
    مرتجع المشتريات (فاتورة أو صنف)
@endsection

@section('main')
    <style>
        .returns-mode-tabs {
            display: flex;
            gap: 12px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .returns-mode-tab {
            flex: 1;
            min-width: 240px;
            padding: 13px 18px;
            border-radius: 10px;
            border: 2px solid #cbd5e1;
            background: #f8fafc;
            color: #1e293b;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.2s ease;
        }

        .returns-mode-tab:hover {
            border-color: #2563eb;
            background: #eff6ff;
        }

        .returns-mode-tab.active {
            border-color: #1d4ed8;
            background: linear-gradient(135deg, #1e40af, #2563eb);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22);
        }

        .invoice-items-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 16px;
            margin: 14px 0;
        }

        .invoice-meta-banner {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 12px;
            font-size: 14px;
            color: #1e3a8a;
        }

        .badge-return-invoice {
            background: #dbeafe;
            color: #1e40af;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .badge-return-item {
            background: #fef3c7;
            color: #92400e;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .summary-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }

        .summary-stat-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            text-align: center;
        }

        .summary-stat-card .stat-label {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 6px;
            font-weight: 600;
        }

        .summary-stat-card .stat-value {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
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
                <i class="fa-solid fa-rotate-left" style="color: #dc2626;"></i>
                مرتجع المشتريات (مرتجع فاتورة أو مرتجع صنف)
            </h2>
            <a href="{{ url('/details') }}" class="button_add" style="text-decoration: none; background: #475569;">
                <i class="fa-solid fa-arrow-right"></i> الذهاب إلى التسجيل اليومي
            </a>
        </div>

        {{-- بطاقات ملخص المرتجعات --}}
        @php
            $totalReturnsCount = $returns->count();
            $totalReturnedQty = $returns->sum('returned_quantity');
            $totalReturnedBeforeTax = $returns->sum('price_before_tax');
            $totalReturnedTax = $returns->sum('tax_amount');
            $totalReturnedAmount = $returns->sum('total_amount');
        @endphp
        <div class="summary-cards-grid no-print">
            <div class="summary-stat-card">
                <div class="stat-label">عدد عمليات المرتجع</div>
                <div class="stat-value" style="color: #1d4ed8;">{{ $totalReturnsCount }}</div>
            </div>
            <div class="summary-stat-card">
                <div class="stat-label">إجمالي الكميات المرتجعة</div>
                <div class="stat-value" style="color: #0369a1;">{{ number_format((float) $totalReturnedQty, 2) }}</div>
            </div>
            <div class="summary-stat-card">
                <div class="stat-label">إجمالي المرتجع قبل الضريبة</div>
                <div class="stat-value" style="color: #b45309;">{{ number_format((float) $totalReturnedBeforeTax, 2) }}</div>
            </div>
            <div class="summary-stat-card">
                <div class="stat-label">إجمالي ضريبة المرتجعات</div>
                <div class="stat-value" style="color: #7c3aed;">{{ number_format((float) $totalReturnedTax, 2) }}</div>
            </div>
            <div class="summary-stat-card">
                <div class="stat-label">الإجمالي الكلي للمرتجعات</div>
                <div class="stat-value" style="color: #dc2626;">{{ number_format((float) $totalReturnedAmount, 2) }}</div>
            </div>
        </div>

        {{-- تبويبات اختيار نوع المرتجع --}}
        <div class="returns-mode-tabs no-print">
            <button type="button" id="tab-btn-invoice" class="returns-mode-tab active" onclick="switchReturnMode('invoice')">
                <i class="fa-solid fa-file-invoice"></i>
                مرتجع فاتورة (كامل الفاتورة أو أصناف محددة منها مع تحديد الكمية)
            </button>
            <button type="button" id="tab-btn-item" class="returns-mode-tab" onclick="switchReturnMode('item')">
                <i class="fa-solid fa-box-open"></i>
                مرتجع صنف (من عملية شراء أو إدخال مباشر للصنف والكمية)
            </button>
        </div>

        {{-- ============================================================== --}}
        {{-- أولاً: نموذج مرتجع فاتورة --}}
        {{-- ============================================================== --}}
        <div id="section-return-invoice" class="no-print">
            <form action="{{ route('purchase-returns.store') }}" method="POST" id="invoice-return-form">
                @csrf
                <input type="hidden" name="return_mode" value="invoice">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="invoice_selector">اختر رقم الفاتورة المسجلة:</label>
                        <select name="invoice_number" id="invoice_selector" required onchange="loadInvoiceDetails(this.value)">
                            <option value="" disabled selected>-- ابحث واختر رقم الفاتورة --</option>
                            @foreach ($invoicesMap as $invNo => $invData)
                                <option value="{{ $invNo }}">
                                    فاتورة رقم ({{ $invNo }}) - {{ $invData['date'] }} - {{ $invData['account_name'] }} ({{ $invData['payment_method_label'] }}) - المتبقي: {{ number_format($invData['remaining_total'], 2) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="invoice_return_date">تاريخ المرتجع:</label>
                        <input type="date" name="return_date" id="invoice_return_date" value="{{ old('return_date', now()->subDay()->toDateString()) }}" required>
                    </div>

                    <div class="form-group">
                        <label for="invoice_return_reason">سبب المرتجع / ملاحظات:</label>
                        <input type="text" name="reason" id="invoice_return_reason" value="{{ old('reason') }}" placeholder="مثال: مرتجع فاتورة أو تلف أصناف...">
                    </div>
                </div>

                {{-- جدول أصناف الفاتورة المختارة --}}
                <div id="invoice-items-wrapper" class="invoice-items-box" style="display: none;">
                    <div id="invoice-meta-info" class="invoice-meta-banner"></div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 8px;">
                        <h4 style="margin: 0; color: #0f172a;">
                            <i class="fa-solid fa-list-check"></i>
                            حدد الأصناف والكميات المراد إرجاعها من الفاتورة:
                        </h4>
                        <div style="display: flex; gap: 8px;">
                            <button type="button" class="button_add" style="padding: 6px 12px; font-size: 13px; background: #2563eb;" onclick="toggleAllInvoiceItems(true)">
                                <i class="fa-solid fa-check-double"></i> تحديد كامل الفاتورة
                            </button>
                            <button type="button" class="button_add" style="padding: 6px 12px; font-size: 13px; background: #64748b;" onclick="toggleAllInvoiceItems(false)">
                                <i class="fa-solid fa-xmark"></i> إلغاء التحديد
                            </button>
                        </div>
                    </div>

                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; background: #fff;">
                            <thead>
                                <tr style="background: #1e293b; color: #fff;">
                                    <th style="width: 55px;">إرجاع؟</th>
                                    <th>الصنف</th>
                                    <th>البيان الأصلي</th>
                                    <th>الفرع</th>
                                    <th>الكمية الأصلية</th>
                                    <th>المتبقي للإرجاع</th>
                                    <th style="width: 170px;">الكمية المرتجعة</th>
                                    <th>الإجمالي الأصلي</th>
                                    <th style="width: 180px;">مبلغ المرتجع (شامل الضريبة)</th>
                                </tr>
                            </thead>
                            <tbody id="invoice-items-tbody">
                            </tbody>
                            <tfoot>
                                <tr style="background: #f1f5f9; font-weight: bold;">
                                    <th colspan="8" style="text-align: left; color: #0f172a;">إجمالي مبلغ المرتجع المحدد من الفاتورة:</th>
                                    <th id="invoice-selected-total" style="color: #dc2626; font-size: 16px;">0.00</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <button type="submit" class="button_add" style="background: #dc2626; margin-top: 10px;">
                    <i class="fa-solid fa-rotate-left"></i> اعتماد وحفظ مرتجع الفاتورة
                </button>
            </form>
        </div>

        {{-- ============================================================== --}}
        {{-- ثانياً: نموذج مرتجع صنف --}}
        {{-- ============================================================== --}}
        <div id="section-return-item" class="no-print" style="display: none;">
            <form action="{{ route('purchase-returns.store') }}" method="POST" id="item-return-form">
                @csrf
                <input type="hidden" name="return_mode" value="item">

                <div class="form-grid">
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label for="original_detail_selector">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            اختيار من عملية شراء سابقة (اختياري - يعبئ بيانات الصنف والسعر والحساب تلقائياً):
                        </label>
                        <select name="original_detail_id" id="original_detail_selector" onchange="fillFromOriginalDetail(this.value)">
                            <option value="">-- إدخال مرتجع صنف مباشر بدون ربط بعملية محددة --</option>
                            @foreach ($purchaseRecordsJson as $detId => $rec)
                                <option value="{{ $detId }}">
                                    [{{ $rec['date'] }}] {{ $rec['item_name'] }}
                                    @if($rec['invoice_number']) - فاتورة ({{ $rec['invoice_number'] }}) @endif
                                    - الكمية المتبقية: {{ $rec['remaining_quantity'] !== null ? number_format((float) $rec['remaining_quantity'], 2).' '.$rec['unit_name'] : 'غير محددة' }}
                                    - المتبقي: {{ number_format((float) $rec['remaining_total'], 2) }}
                                    - ({{ $rec['account_name'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="item_return_item_id">الصنف:</label>
                        <select name="item_id" id="item_return_item_id" required onchange="updateItemReturnUnitLabel()">
                            <option value="" disabled selected>اختر الصنف</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}" data-unit="{{ $item->unit->name ?? '' }}" {{ old('item_id') == $item->id ? 'selected' : '' }}>
                                    {{ $item->item }} {{ $item->unit ? '(' . $item->unit->name . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="item_return_quantity">
                            الكمية المرتجعة
                            <span id="item_return_unit_badge" style="color: #0284c7; font-weight: bold;"></span>:
                        </label>
                        <input type="number" step="0.001" min="0.001" name="returned_quantity" id="item_return_quantity"
                               value="{{ old('returned_quantity') }}" placeholder="أدخل الكمية المرتجعة..."
                               oninput="recalcItemReturnTotal()">
                    </div>

                    <div class="form-group">
                        <label for="item_return_unit_price">سعر الوحدة الشامل (لحساب الإجمالي تلقائياً):</label>
                        <input type="number" step="0.0001" min="0" id="item_return_unit_price"
                               placeholder="سعر الوحدة..." oninput="recalcItemReturnTotal()">
                    </div>

                    <div class="form-group">
                        <label for="item_return_total_amount">إجمالي مبلغ المرتجع (شامل الضريبة إن وجدت):</label>
                        <input type="number" step="0.01" min="0.01" name="total_amount" id="item_return_total_amount"
                               value="{{ old('total_amount') }}" required placeholder="إجمالي المبلغ المرتجع...">
                    </div>

                    <div class="form-group">
                        <label for="item_return_invoice_number">رقم الفاتورة (اختياري):</label>
                        <input type="text" name="invoice_number" id="item_return_invoice_number"
                               value="{{ old('invoice_number') }}" placeholder="رقم الفاتورة...">
                    </div>

                    <div class="form-group">
                        <label for="item_return_branch_id">الفرع:</label>
                        <select name="branch_id" id="item_return_branch_id" required>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->branch }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="item_return_payment_method">طريقة الدفع (لتعديل الحساب أو المورد):</label>
                        <select name="payment_method" id="item_return_payment_method" required onchange="toggleItemReturnPaymentMethod()">
                            <option value="cash" {{ old('payment_method', 'cash') === 'cash' ? 'selected' : '' }}>نقد (إرجاع المبلغ إلى الحساب النقدي)</option>
                            <option value="credit" {{ old('payment_method') === 'credit' ? 'selected' : '' }}>آجل (تخفيض المبلغ من مديونية المورد)</option>
                        </select>
                    </div>

                    <div class="form-group" id="item_return_cash_account_box">
                        <label for="item_return_account_id">الحساب النقدي:</label>
                        <select name="account_id" id="item_return_account_id">
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" {{ old('account_id') == $account->id ? 'selected' : '' }}>
                                    {{ $account->account }}
                                </option>
                            @endforeach
                            <option value="0" {{ (string) old('account_id') === '0' ? 'selected' : '' }}>حساب كاشير</option>
                        </select>
                    </div>

                    <div class="form-group" id="item_return_credit_supplier_box" style="display: none;">
                        <label for="item_return_supplier_account_id">المورد (آجل):</label>
                        <select name="supplier_account_id" id="item_return_supplier_account_id">
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" {{ old('supplier_account_id') == $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->supplier }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="item_return_tax">الضريبة:</label>
                        <select name="tax" id="item_return_tax" required onchange="toggleItemReturnTaxSupplier()">
                            <option value="True" {{ old('tax', 'True') === 'True' ? 'selected' : '' }}>ضريبي (15%)</option>
                            <option value="False" {{ old('tax') === 'False' ? 'selected' : '' }}>غير ضريبي</option>
                        </select>
                    </div>

                    <div class="form-group" id="item_return_tax_supplier_box">
                        <label for="item_return_tax_supplier_id">المورد الضريبي (لتقرير الضريبة):</label>
                        <select name="tax_supplier_id" id="item_return_tax_supplier_id">
                            <option value="">-- بدون مورد ضريبي --</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" {{ old('tax_supplier_id') == $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->supplier }} ({{ $supplier->tax_number ?? 'بدون رقم ضريبي' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="item_return_date">تاريخ المرتجع:</label>
                        <input type="date" name="return_date" id="item_return_date" value="{{ old('return_date', now()->subDay()->toDateString()) }}" required>
                    </div>

                    <div class="form-group">
                        <label for="item_return_reason">سبب المرتجع / البيان:</label>
                        <input type="text" name="reason" id="item_return_reason" value="{{ old('reason') }}" placeholder="سبب الإرجاع أو ملاحظات...">
                    </div>
                </div>

                <button type="submit" class="button_add" style="background: #dc2626; margin-top: 10px;">
                    <i class="fa-solid fa-rotate-left"></i> اعتماد وحفظ مرتجع الصنف
                </button>
            </form>
        </div>

        <hr style="margin: 25px 0; border-color: #e2e8f0;">

        {{-- ============================================================== --}}
        {{-- فلتر التاريخ والبحث وأزرار الطباعة والتصدير لجدول المرتجعات --}}
        {{-- ============================================================== --}}
        <form action="{{ route('purchase-returns.index') }}" method="GET" class="no-print" style="background: #f8fafc; padding: 15px; border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 18px;">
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
                        <a href="{{ route('purchase-returns.index') }}" class="button_add" style="margin: 0; padding: 10px 18px; background: #64748b; text-decoration: none;">
                            <i class="fa-solid fa-rotate-left"></i> عرض الكل
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="no-print" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
            <div class="search-container" style="flex: 1; min-width: 260px; margin: 0;">
                <input type="text" id="returnsSearchInput" placeholder="ابحث في سجل المرتجعات (رقم الفاتورة، الصنف، المورد، السبب...)"
                       onkeyup="searchTable(this, 'purchase-returns-table')">
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="button" class="print_btn btn-print-action" onclick="window.print()">
                    <i class="fa-solid fa-print"></i> طباعة السجل
                </button>
                <button type="button" class="print_btn btn-excel-action" onclick="exportTableToExcel('purchase-returns-table', 'سجل_مرتجعات_المشتريات')">
                    <i class="fa-solid fa-file-excel"></i> تصدير إكسل
                </button>
            </div>
        </div>

        {{-- جدول سجل المرتجعات --}}
        <div style="overflow-x: auto;">
            <table id="purchase-returns-table">
                <thead>
                    <tr>
                        <th onclick="sortTable(0, 'purchase-returns-table')">م</th>
                        <th onclick="sortTable(1, 'purchase-returns-table')">تاريخ المرتجع</th>
                        <th onclick="sortTable(2, 'purchase-returns-table')">النوع</th>
                        <th onclick="sortTable(3, 'purchase-returns-table')">رقم الفاتورة</th>
                        <th onclick="sortTable(4, 'purchase-returns-table')">الصنف</th>
                        <th onclick="sortTable(5, 'purchase-returns-table')">الكمية المرتجعة</th>
                        <th onclick="sortTable(6, 'purchase-returns-table')">الوحدة</th>
                        <th onclick="sortTable(7, 'purchase-returns-table')">الفرع</th>
                        <th onclick="sortTable(8, 'purchase-returns-table')">طريقة الدفع</th>
                        <th onclick="sortTable(9, 'purchase-returns-table')">الحساب / المورد</th>
                        <th onclick="sortTable(10, 'purchase-returns-table')">قبل الضريبة</th>
                        <th onclick="sortTable(11, 'purchase-returns-table')">الضريبة</th>
                        <th onclick="sortTable(12, 'purchase-returns-table')">إجمالي المرتجع</th>
                        <th onclick="sortTable(13, 'purchase-returns-table')">السبب / البيان</th>
                        <th class="no-print">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($returns as $index => $ret)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $ret->return_date ? $ret->return_date->format('Y-m-d') : '-' }}</td>
                            <td>
                                @if ($ret->return_type === 'invoice')
                                    <span class="badge-return-invoice">مرتجع فاتورة</span>
                                @else
                                    <span class="badge-return-item">مرتجع صنف</span>
                                @endif
                            </td>
                            <td>{{ $ret->invoice_number ?: '-' }}</td>
                            <td style="font-weight: 700;">{{ $ret->item->item ?? '-' }}</td>
                            <td style="font-weight: 700; color: #0369a1;">
                                {{ $ret->returned_quantity !== null ? number_format((float) $ret->returned_quantity, 2) : '-' }}
                            </td>
                            <td>{{ $ret->item->unit->name ?? '-' }}</td>
                            <td>{{ $ret->branch->branch ?? '-' }}</td>
                            <td>{{ $ret->payment_method === 'cash' ? 'نقد' : 'آجل' }}</td>
                            <td>
                                @if ($ret->payment_method === 'cash')
                                    {{ (int) $ret->account_id === 0 ? 'حساب كاشير' : ($ret->cashAccount->account ?? '-') }}
                                @else
                                    {{ $ret->creditSupplier->supplier ?? '-' }}
                                @endif
                            </td>
                            <td>{{ number_format((float) $ret->price_before_tax, 2) }}</td>
                            <td>{{ number_format((float) $ret->tax_amount, 2) }}</td>
                            <td style="font-weight: 800; color: #dc2626;">{{ number_format((float) $ret->total_amount, 2) }}</td>
                            <td>{{ $ret->reason ?: '-' }}</td>
                            <td class="actions no-print">
                                <form action="{{ route('purchase-returns.destroy', $ret->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا المرتجع وعكس العملية من المخزون والحسابات؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-delete" title="حذف وعكس العملية">
                                        <i class="fa-solid fa-trash"></i> حذف
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="15" style="text-align: center; padding: 22px; color: #64748b;">
                                لا توجد عمليات مرتجع مسجلة حتى الآن.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($returns->count() > 0)
                    <tfoot>
                        <tr style="background: #f1f5f9; font-weight: bold;">
                            <th colspan="5" style="text-align: center; color: #000;">الإجمالي</th>
                            <th style="color: #000;">{{ number_format((float) $totalReturnedQty, 2) }}</th>
                            <th colspan="4"></th>
                            <th style="color: #000;">{{ number_format((float) $totalReturnedBeforeTax, 2) }}</th>
                            <th style="color: #000;">{{ number_format((float) $totalReturnedTax, 2) }}</th>
                            <th style="color: #dc2626;">{{ number_format((float) $totalReturnedAmount, 2) }}</th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <div id="pagination-returns" class="pagination no-print"></div>
    </div>

    <script>
        const invoicesDataMap = @json($invoicesMap);
        const purchaseRecordsDataMap = @json($purchaseRecordsJson);

        function switchReturnMode(mode) {
            const invoiceSec = document.getElementById('section-return-invoice');
            const itemSec = document.getElementById('section-return-item');
            const btnInvoice = document.getElementById('tab-btn-invoice');
            const btnItem = document.getElementById('tab-btn-item');

            if (mode === 'invoice') {
                invoiceSec.style.display = 'block';
                itemSec.style.display = 'none';
                btnInvoice.classList.add('active');
                btnItem.classList.remove('active');
            } else {
                invoiceSec.style.display = 'none';
                itemSec.style.display = 'block';
                btnInvoice.classList.remove('active');
                btnItem.classList.add('active');
            }
        }

        function loadInvoiceDetails(invoiceNo) {
            const wrapper = document.getElementById('invoice-items-wrapper');
            const tbody = document.getElementById('invoice-items-tbody');
            const metaBanner = document.getElementById('invoice-meta-info');

            if (!invoiceNo || !invoicesDataMap[invoiceNo]) {
                wrapper.style.display = 'none';
                tbody.innerHTML = '';
                return;
            }

            const inv = invoicesDataMap[invoiceNo];
            metaBanner.innerHTML = `
                <div><strong>رقم الفاتورة:</strong> ${inv.invoice_number}</div>
                <div><strong>تاريخ الفاتورة:</strong> ${inv.date}</div>
                <div><strong>طريقة الدفع:</strong> ${inv.payment_method_label}</div>
                <div><strong>الحساب / المورد:</strong> ${inv.account_name}</div>
                <div><strong>إجمالي الفاتورة الأصلي:</strong> ${Number(inv.total).toFixed(2)}</div>
                <div><strong>المتبقي القابل للإرجاع:</strong> ${Number(inv.remaining_total).toFixed(2)}</div>
            `;

            tbody.innerHTML = '';
            inv.items.forEach((item, idx) => {
                const origQtyText = item.original_quantity !== null
                    ? `${Number(item.original_quantity).toFixed(2)} ${item.unit_name || ''}`
                    : 'غير محددة';
                const remQtyText = item.remaining_quantity !== null
                    ? `${Number(item.remaining_quantity).toFixed(2)} ${item.unit_name || ''}`
                    : 'غير محددة';
                const defaultReturnQty = item.remaining_quantity !== null ? item.remaining_quantity : '';
                const maxQtyAttr = item.remaining_quantity !== null ? `max="${item.remaining_quantity}"` : '';

                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>
                        <input type="hidden" name="invoice_items[${idx}][detail_id]" value="${item.detail_id}">
                        <input type="checkbox" class="inv-item-checkbox" name="invoice_items[${idx}][selected]" value="1" checked
                               data-idx="${idx}" onchange="recalcInvoiceRow(${idx})">
                    </td>
                    <td style="font-weight: 700;">${item.item_name}</td>
                    <td>${item.detail}</td>
                    <td>${item.branch_name}</td>
                    <td>${origQtyText}</td>
                    <td style="color: #0369a1; font-weight: 700;">${remQtyText}</td>
                    <td>
                        <input type="number" step="0.001" min="0.001" ${maxQtyAttr}
                               name="invoice_items[${idx}][returned_quantity]"
                               id="inv_qty_${idx}"
                               value="${defaultReturnQty}"
                               data-orig-qty="${item.original_quantity || ''}"
                               data-orig-total="${item.original_total}"
                               data-rem-total="${item.remaining_total}"
                               placeholder="الكمية المرتجعة..."
                               style="width: 100%; padding: 6px;"
                               oninput="recalcInvoiceRow(${idx})">
                    </td>
                    <td>${Number(item.original_total).toFixed(2)}</td>
                    <td>
                        <input type="number" step="0.01" min="0.01" max="${item.remaining_total}"
                               name="invoice_items[${idx}][return_total]"
                               id="inv_total_${idx}"
                               value="${Number(item.remaining_total).toFixed(2)}"
                               style="width: 100%; padding: 6px; font-weight: bold; color: #dc2626;"
                               oninput="recalcInvoiceSelectedSum()">
                    </td>
                `;
                tbody.appendChild(tr);
            });

            wrapper.style.display = 'block';
            recalcInvoiceSelectedSum();
        }

        function recalcInvoiceRow(idx) {
            const qtyInput = document.getElementById(`inv_qty_${idx}`);
            const totalInput = document.getElementById(`inv_total_${idx}`);
            if (!qtyInput || !totalInput) return;

            const origQty = parseFloat(qtyInput.getAttribute('data-orig-qty'));
            const origTotal = parseFloat(qtyInput.getAttribute('data-orig-total'));
            const remTotal = parseFloat(qtyInput.getAttribute('data-rem-total'));
            const enteredQty = parseFloat(qtyInput.value);

            if (!isNaN(origQty) && origQty > 0 && !isNaN(enteredQty) && enteredQty > 0) {
                const calculated = Math.min((origTotal / origQty) * enteredQty, remTotal);
                totalInput.value = calculated.toFixed(2);
            }

            recalcInvoiceSelectedSum();
        }

        function recalcInvoiceSelectedSum() {
            const checkboxes = document.querySelectorAll('.inv-item-checkbox');
            let sum = 0;
            checkboxes.forEach(cb => {
                const idx = cb.getAttribute('data-idx');
                const totalInput = document.getElementById(`inv_total_${idx}`);
                const qtyInput = document.getElementById(`inv_qty_${idx}`);
                if (cb.checked && totalInput) {
                    const val = parseFloat(totalInput.value);
                    if (!isNaN(val) && val > 0) {
                        sum += val;
                    }
                    totalInput.disabled = false;
                    if (qtyInput) qtyInput.disabled = false;
                } else if (totalInput) {
                    totalInput.disabled = true;
                    if (qtyInput) qtyInput.disabled = true;
                }
            });
            const sumEl = document.getElementById('invoice-selected-total');
            if (sumEl) {
                sumEl.textContent = sum.toFixed(2);
            }
        }

        function toggleAllInvoiceItems(checkedState) {
            document.querySelectorAll('.inv-item-checkbox').forEach(cb => {
                cb.checked = checkedState;
            });
            recalcInvoiceSelectedSum();
        }

        function fillFromOriginalDetail(detailId) {
            if (!detailId || !purchaseRecordsDataMap[detailId]) {
                return;
            }
            const rec = purchaseRecordsDataMap[detailId];

            const itemSelect = document.getElementById('item_return_item_id');
            itemSelect.value = rec.item_id;
            itemSelect.dispatchEvent(new Event('change'));

            const branchSelect = document.getElementById('item_return_branch_id');
            branchSelect.value = rec.branch_id;
            branchSelect.dispatchEvent(new Event('change'));

            const paymentSelect = document.getElementById('item_return_payment_method');
            paymentSelect.value = rec.payment_method === 'cash' ? 'cash' : 'credit';
            toggleItemReturnPaymentMethod();

            if (rec.payment_method === 'cash') {
                const accSelect = document.getElementById('item_return_account_id');
                accSelect.value = rec.account_id;
                accSelect.dispatchEvent(new Event('change'));
            } else {
                const supSelect = document.getElementById('item_return_supplier_account_id');
                supSelect.value = rec.account_id;
                supSelect.dispatchEvent(new Event('change'));
            }

            const taxSelect = document.getElementById('item_return_tax');
            taxSelect.value = rec.tax === 'True' ? 'True' : 'False';
            toggleItemReturnTaxSupplier();

            if (rec.supplier_id) {
                const taxSupSelect = document.getElementById('item_return_tax_supplier_id');
                taxSupSelect.value = rec.supplier_id;
                taxSupSelect.dispatchEvent(new Event('change'));
            }

            document.getElementById('item_return_invoice_number').value = rec.invoice_number || '';

            const qtyInput = document.getElementById('item_return_quantity');
            const unitPriceInput = document.getElementById('item_return_unit_price');
            const totalInput = document.getElementById('item_return_total_amount');

            if (rec.remaining_quantity !== null) {
                qtyInput.value = rec.remaining_quantity;
                qtyInput.max = rec.remaining_quantity;
            } else {
                qtyInput.value = '';
                qtyInput.removeAttribute('max');
            }

            if (rec.unit_price_total !== null) {
                unitPriceInput.value = rec.unit_price_total;
            } else {
                unitPriceInput.value = '';
            }

            totalInput.value = Number(rec.remaining_total).toFixed(2);
            totalInput.max = rec.remaining_total;
        }

        function updateItemReturnUnitLabel() {
            const select = document.getElementById('item_return_item_id');
            const badge = document.getElementById('item_return_unit_badge');
            if (!select || !badge) return;
            const selectedOption = select.options[select.selectedIndex];
            const unit = selectedOption ? selectedOption.getAttribute('data-unit') : '';
            badge.textContent = unit ? `(${unit})` : '';
        }

        function recalcItemReturnTotal() {
            const qty = parseFloat(document.getElementById('item_return_quantity').value);
            const unitPrice = parseFloat(document.getElementById('item_return_unit_price').value);
            const totalInput = document.getElementById('item_return_total_amount');

            if (!isNaN(qty) && qty > 0 && !isNaN(unitPrice) && unitPrice > 0) {
                totalInput.value = (qty * unitPrice).toFixed(2);
            }
        }

        function toggleItemReturnPaymentMethod() {
            const method = document.getElementById('item_return_payment_method').value;
            const cashBox = document.getElementById('item_return_cash_account_box');
            const creditBox = document.getElementById('item_return_credit_supplier_box');

            if (method === 'cash') {
                cashBox.style.display = 'block';
                creditBox.style.display = 'none';
            } else {
                cashBox.style.display = 'none';
                creditBox.style.display = 'block';
            }
        }

        function toggleItemReturnTaxSupplier() {
            const taxVal = document.getElementById('item_return_tax').value;
            const taxSupBox = document.getElementById('item_return_tax_supplier_box');
            taxSupBox.style.display = taxVal === 'True' ? 'block' : 'none';
        }

        document.addEventListener('DOMContentLoaded', function () {
            toggleItemReturnPaymentMethod();
            toggleItemReturnTaxSupplier();
            updateItemReturnUnitLabel();
            if (typeof paginateTable === 'function') {
                paginateTable('purchase-returns-table', 'pagination-returns', 15);
            }
        });
    </script>
@endsection
