@extends('include.app')
@section('title')
    التسجيل اليومي
@endsection

@section('page')
    التسجيل اليومي
@endsection

@section('main')
    @if (session('success'))
        <div class="alert alert-success" id="success-alert">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" id="error-alert">
            {{ session('error') }}
        </div>
    @endif
    <style>
        .multi-items-section {
            margin-top: 14px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 14px;
        }

        .multi-items-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
        }

        .multi-items-header h3 {
            margin: 0;
            font-size: 16px;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-add-item-row {
            background: #059669;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.2s ease;
        }

        .btn-add-item-row:hover {
            background: #047857;
        }

        .btn-remove-item-row {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
            border-radius: 6px;
            padding: 6px 10px;
            cursor: pointer;
            font-weight: 700;
            transition: all 0.15s ease;
        }

        .btn-remove-item-row:hover {
            background: #dc2626;
            color: #fff;
        }

        .invoice-live-summary {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            margin-top: 12px;
            padding: 12px 16px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            color: #1e3a8a;
            font-size: 14px;
        }

        .invoice-live-summary .summary-pill {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .invoice-live-summary .summary-pill strong {
            font-size: 16px;
            color: #0f172a;
        }

        .ocr-upload-zone {
            border: 2px dashed #3b82f6;
            background: #eff6ff;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-bottom: 14px;
        }

        .ocr-upload-zone:hover,
        .ocr-upload-zone.dragover {
            background: #dbeafe;
            border-color: #1d4ed8;
        }

        .ocr-badge-learned {
            background: #dcfce7;
            color: #166534;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            display: inline-block;
        }

        .ocr-badge-fuzzy {
            background: #e0f2fe;
            color: #0369a1;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            display: inline-block;
        }

        .ocr-badge-new {
            background: #fef3c7;
            color: #92400e;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            display: inline-block;
        }
    </style>

    <div class="custom-form-container">
        <div class="custom-form-header">
            <button type="button" id="toggleButton" onclick="toggleForm()">-</button>
            <h2 class="custom-form-title">نموذج إضافة تسجيل يومي (صنف منفرد أو فاتورة متعددة الأصناف)</h2>
            <p style="display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="button" class="button_add" onclick="openOcrScannerModal()" style="background: linear-gradient(135deg, #1d4ed8, #2563eb); padding: 7px 14px; font-size: 13px; border: none; cursor: pointer;">
                    <i class="fa-solid fa-camera"></i> قراءة فاتورة من صورة (تعبئة تلقائية)
                </button>
                <button type="button" class="button_add" onclick="openOcrAliasesModal()" style="background: #7c3aed; padding: 7px 14px; font-size: 13px; border: none; cursor: pointer;">
                    <i class="fa-solid fa-brain"></i> قاموس التعلم والمسميات
                </button>
                <a href="{{ route('purchase-returns.index') }}" class="button_add" style="text-decoration: none; background: #dc2626; padding: 7px 14px; font-size: 13px;">
                    <i class="fa-solid fa-rotate-left"></i> مرتجع فاتورة / صنف
                </a>
                <a href="{{ route('settlement-discounts.index') }}" class="button_add" style="text-decoration: none; background: #059669; padding: 7px 14px; font-size: 13px;">
                    <i class="fa-solid fa-percent"></i> خصم سداد
                </a>
            </p>
        </div>
        <form id="detailsForm" action="{{ route('details.store') }}" method="POST">
            @csrf
            {{-- البيانات المشتركة للفاتورة / العملية --}}
            <div class="custom-form-fields">
                <div class="custom-form-group fourth-width">
                    <label for="invoice_number">رقم الفاتورة:</label>
                    <input type="text" id="invoice_number" name="invoice_number" placeholder="اختياري (ينطبق على كل الأصناف)">
                </div>

                <div class="custom-form-group fourth-width">
                    <label for="date">التاريخ:</label>
                    <input type="date" id="date" name="date" value="{{ old('date', now()->subDay()->toDateString()) }}" required>
                </div>

                <div class="custom-form-group fourth-width">
                    <label for="branch">الفرع:</label>
                    <select id="branch" name="branch" required>
                        @if (isset($Branch))
                            @foreach ($Branch as $b)
                                <option value="{{ $b->id }}">{{ $b->branch }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="custom-form-group fourth-width">
                    <label for="payment_method">طريقة الدفع:</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="cash">نقد</option>
                        <option value="credit">اجل</option>
                    </select>
                </div>

                <div class="custom-form-group fourth-width">
                    <label for="account">الحساب:</label>
                    <select id="account" name="account" required>
                        @if (isset($accounts))
                            @foreach ($accounts as $d1)
                                <option value="{{ $d1->id }}">{{ $d1->account }}</option>
                            @endforeach
                        @endif
                        <option value="0">حساب كاشير</option>
                    </select>
                </div>

                <div class="custom-form-group fourth-width">
                    <label for="supplier">حساب المورد:</label>
                    <select id="supplier" name="supplier" required>
                        @if (isset($suppliers))
                            @foreach ($suppliers as $s)
                                <option value="{{ $s->id }}">{{ $s->supplier }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="custom-form-group fourth-width">
                    <label for="tax">الضريبة:</label>
                    <select id="tax" name="tax" required onchange="recalcAllInvoiceRows()">
                        <option value="False">لا</option>
                        <option value="True">نعم</option>
                    </select>
                </div>

                <div class="custom-form-group fourth-width" id="tax_supplier_group" style="display:none;">
                    <label for="tax_supplier_id">مورد الضريبة:</label>
                    <select id="tax_supplier_id" name="tax_supplier_id">
                        <option value="">-- اختر مورد الضريبة --</option>
                        @if (isset($suppliers))
                            @foreach ($suppliers as $s)
                                <option value="{{ $s->id }}">{{ $s->supplier }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>

            {{-- جدول أصناف الفاتورة --}}
            <div class="multi-items-section">
                <div class="multi-items-header">
                    <h3>
                        <i class="fa-solid fa-boxes-stacked" style="color: #2563eb;"></i>
                        أصناف الفاتورة / التسجيل اليومي
                    </h3>
                    <button type="button" class="btn-add-item-row" onclick="addInvoiceItemRow()">
                        <i class="fa-solid fa-plus"></i> إضافة صنف آخر للفاتورة
                    </button>
                </div>

                <div style="overflow-x: auto; overflow-y: visible;">
                    <table id="invoice-entry-items-table" style="margin: 0; background: #fff;">
                        <thead>
                            <tr>
                                <th style="width: 45px;">م</th>
                                <th style="min-width: 220px;">الصنف</th>
                                <th style="min-width: 210px;">التفصيل / البيان</th>
                                <th style="width: 150px;">الكمية</th>
                                <th style="width: 140px;">سعر الوحدة (اختياري)</th>
                                <th style="width: 165px;">السعر الإجمالي</th>
                                <th style="width: 140px;">صافي السعر (قبل الضريبة)</th>
                                <th style="width: 70px;">حذف</th>
                            </tr>
                        </thead>
                        <tbody id="invoice-entry-items-tbody">
                            <tr class="invoice-entry-row" data-row-idx="0">
                                <td class="row-num-cell" style="font-weight: 700;">1</td>
                                <td>
                                    <select name="items[0][item]" class="row-item-select" required onchange="onRowItemChange(this, 0)">
                                        @if (isset($items))
                                            @foreach ($items as $d)
                                                <option value="{{ $d->id }}" data-unit="{{ $d->unit->name ?? '' }}" data-name="{{ $d->item }}">{{ $d->item }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </td>
                                <td>
                                    <input type="hidden" name="items[0][ocr_raw_name]" id="row_ocr_raw_0" value="">
                                    <input type="text" name="items[0][detail]" id="row_detail_0" placeholder="التفصيل (يتعبأ باسم الصنف تلقائياً)..." required>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 5px;">
                                        <input type="number" step="0.001" name="items[0][quantity]" id="row_qty_0" placeholder="0" oninput="onRowQtyOrUnitPriceChange(0)">
                                        <span id="row_unit_0" style="font-size: 12px; font-weight: 700; color: #0284c7; white-space: nowrap;"></span>
                                    </div>
                                </td>
                                <td>
                                    <input type="number" step="0.0001" min="0" id="row_unit_price_0" placeholder="اختياري..." oninput="onRowQtyOrUnitPriceChange(0)">
                                </td>
                                <td>
                                    <input type="number" step="0.01" name="items[0][totalPrice]" id="row_total_0" required placeholder="0.00" oninput="onRowTotalChange(0)">
                                </td>
                                <td>
                                    <span id="row_net_0" style="font-weight: 700; color: #334155;">0.00</span>
                                </td>
                                <td>
                                    <button type="button" class="btn-remove-item-row" onclick="removeInvoiceItemRow(this)" title="حذف الصنف">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- ملخص الفاتورة الفوري --}}
                <div class="invoice-live-summary">
                    <div class="summary-pill">
                        <span>عدد الأصناف:</span>
                        <strong id="summary_items_count">1</strong>
                    </div>
                    <div class="summary-pill">
                        <span>الإجمالي قبل الضريبة:</span>
                        <strong id="summary_before_tax">0.00</strong>
                    </div>
                    <div class="summary-pill">
                        <span>إجمالي الضريبة:</span>
                        <strong id="summary_tax_amount" style="color: #7c3aed;">0.00</strong>
                    </div>
                    <div class="summary-pill">
                        <span>الإجمالي الكلي للفاتورة:</span>
                        <strong id="summary_grand_total" style="color: #059669; font-size: 18px;">0.00</strong>
                    </div>
                </div>
            </div>

            <div class="custom-form-group" style="margin-top: 14px; display: flex; gap: 10px;">
                <button type="submit" style="flex: 1; font-size: 15px; padding: 12px;">
                    <i class="fa-solid fa-floppy-disk"></i> حفظ الفاتورة / التسجيل اليومي
                </button>
                <button type="button" class="btn-add-item-row" onclick="addInvoiceItemRow()">
                    <i class="fa-solid fa-plus"></i> صنف إضافي
                </button>
            </div>
        </form>
    </div>

    <h2 class="section-heading">جدول عرض البيانات</h2>

    {{-- شريط البحث بالتاريخ --}}
    <form method="GET" action="{{ url()->current() }}" class="filter-bar-card">
        <div class="filter-field">
            <label>من تاريخ:</label>
            <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}">
        </div>
        <div class="filter-field">
            <label>إلى تاريخ:</label>
            <input type="date" name="date_to" value="{{ $dateTo ?? '' }}">
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-search"></i> بحث
            </button>
            @if(empty($isDefaultYesterday))
                <a href="{{ url()->current() }}" class="btn btn-secondary">
                    <i class="fa-solid fa-rotate-left"></i> اليوم السابق (الافتراضي)
                </a>
            @else
                <span class="filter-badge-info">
                    <i class="fa-solid fa-calendar-day"></i> العرض الافتراضي: بيانات اليوم السابق ({{ $dateFrom }})
                </span>
            @endif
        </div>
    </form>

    @if($searched && $details->isEmpty())
        <div class="alert alert-warning">لا توجد سجلات في الفترة المحددة.</div>
    @endif

    <input type="text" class="search-input" placeholder="بحث في الأصناف..."
        onkeyup="searchTable(this, 'categories-table')">
    <div class="tables-container">
    <table id="categories-table">
        <thead>
            <tr>
                <th onclick="sortTable(0, 'categories-table')">الرقم</th>
                <th onclick="sortTable(1, 'categories-table')">التفصيل</th>
                <th onclick="sortTable(2, 'categories-table')">رقم الفاتورة</th>
                <th onclick="sortTable(3, 'categories-table')">الصنف</th>
                <th onclick="sortTable(4, 'categories-table')">الكمية</th>
                <th onclick="sortTable(5, 'categories-table')">الفرع</th>
                <th onclick="sortTable(6, 'categories-table')">طريقة الدفع</th>
                <th onclick="sortTable(7, 'categories-table')">الحساب</th>
                <th onclick="sortTable(8, 'categories-table')">السعر الإجمالي</th>
                <th onclick="sortTable(9, 'categories-table')">الضريبة</th>
                <th onclick="sortTable(10, 'categories-table')">صافي السعر</th>
                <th onclick="sortTable(11, 'categories-table')">التاريخ</th>
                <th>الإجراءات</th>
            </tr>
        </thead>
        <tbody>
            @if($searched)
                @php
                    $itemsById = $items->keyBy('id');
                    $branchesById = $Branch->keyBy('id');
                    $accountsById = $accounts->keyBy('id');
                    $suppliersById = $suppliers->keyBy('id');
                @endphp
                @foreach ($details as $d)
                    <tr data-id="{{ $d->id }}"
                        data-detail="{{ $d->detail }}"
                        data-invoice-number="{{ $d->invoice_number ?? '' }}"
                        data-item-id="{{ $d->item_id }}"
                        data-quantity="{{ $d->quantity !== null ? $d->quantity + 0 : '' }}"
                        data-branch-id="{{ $d->branch_id }}"
                        data-payment-method="{{ $d->payment_method }}"
                        data-account-id="{{ $d->account_id }}"
                        data-total="{{ number_format((float) $d->total, 2, '.', '') }}"
                        data-tax="{{ $d->tax }}"
                        data-tax-supplier-id="{{ $d->supplier_id ?? '' }}"
                        data-date="{{ $d->date }}">
                        <td>{{ $d->id }}</td>
                        <td>{{ $d->detail }}</td>
                        <td>{{ $d->invoice_number ?: '-' }}</td>
                        <td>{{ $itemsById[$d->item_id]->item ?? '-' }}</td>
                        <td>
                            @if ($d->quantity !== null)
                                {{ number_format((float) $d->quantity, 2, '.', '') }} {{ $itemsById[$d->item_id]->unit->name ?? '' }}
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $branchesById[$d->branch_id]->branch ?? '-' }}</td>
                        <td>{{ $d->payment_method == 'cash' ? 'نقد' : ($d->payment_method == 'credit' ? 'اجل' : '-') }}</td>
                        <td>
                            @if ($d->payment_method == 'cash')
                                {{ (int) $d->account_id === 0 ? 'حساب كاشير' : ($accountsById[$d->account_id]->account ?? '-') }}
                            @else
                                {{ $suppliersById[$d->account_id]->supplier ?? '-' }}
                            @endif
                        </td>
                        <td>{{ number_format((float) $d->total, 2, '.', '') }}</td>
                        <td>{{ $d->tax == 'True' ? 'نعم' : ($d->tax == 'False' ? 'لا' : '-') }}</td>
                        <td>{{ number_format((float) $d->price, 2, '.', '') }}</td>
                        <td>{{ $d->date }}</td>
                        <td class="action-buttons">
                            <button type="button" class="edit-btn" onclick="openModal(this)">تعديل<i
                                    class="fa-solid fa-pen-to-square"></i></button>
                            <button type="button" class="delete-btn" onclick="confirmDelete({{ $d->id }})">حذف<i
                                    class="fa-solid fa-trash"></i></button>
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="13" style="text-align:center; padding:30px; color:#888;">
                        <i class="fa-solid fa-calendar-days" style="font-size:24px; display:block; margin-bottom:8px;"></i>
                        يرجى تحديد الفترة الزمنية والضغط على "بحث" لعرض البيانات
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
    </div>
    <div class="pagination" id="categories-pagination"></div>


    <!-- HTML للنموذج المنبثق -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>تعديل البيانات</h2>
            <form id="editForm" action="{{ route('details.update') }}" method="POST">
                @csrf
                <div class="custom-form-fields">
                    <input type="text" id="id" name="id" style="display: none;">
                    <div class="custom-form-group full-width">
                        <label for="editDescription">التفصيل:</label>
                        <input type="text" id="editDescription" name="detail" required>
                    </div>

                    <div class="custom-form-group half-width">
                        <label for="editInvoiceNumber">رقم الفاتورة:</label>
                        <input type="text" id="editInvoiceNumber" name="invoice_number" placeholder="اختياري">
                    </div>

                    <div class="custom-form-group half-width">
                        <label for="editTotalPrice">السعر الإجمالي:</label>
                        <input type="float" id="editTotalPrice" name="totalPrice" required>
                    </div>

                    <div class="custom-form-group half-width">
                        <label for="editTax">الضريبة:</label>
                        <select id="editTax" name="tax" required>
                            <option value="False">لا</option>
                            <option value="True">نعم</option>
                        </select>
                    </div>
                    <div class="custom-form-group fourth-width" id="edit_tax_supplier_group" style="display:none;">
                        <label for="edit_tax_supplier_id">مورد الضريبة:</label>
                        <select id="edit_tax_supplier_id" name="tax_supplier_id">
                            <option value="">-- اختر مورد الضريبة --</option>
                            @if (isset($suppliers))
                                @foreach ($suppliers as $s)
                                    <option value="{{ $s->id }}">{{ $s->supplier }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="custom-form-group fourth-width">
                        <label for="edit_payment_method">طريقة الدفع:</label>
                        <select id="edit_payment_method" name="payment_method" required>
                            <option value="cash">نقد</option>
                            <option value="credit">اجل</option>
                        </select>
                    </div>
                    <div class="custom-form-group third-width">
                        <label for="editBranch">الفرع:</label>
                        <select id="editBranch" name="branch" required>
                            @if (isset($Branch))
                                @foreach ($Branch as $b)
                                    <option value="{{ $b->id }}">{{ $b->branch }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="custom-form-group third-width">
                        <label for="editAccount">الحساب:</label>
                        <select id="editAccount" name="account" required>
                            @if (isset($accounts))
                                @foreach ($accounts as $d1)
                                    <option value="{{ $d1->id }}">
                                        {{ $d1->account }}
                                    </option>
                                @endforeach
                            @endif
                            <option value="0">حساب كاشير</option>
                        </select>
                    </div>
                    <div class="custom-form-group third-width">
                        <label for="edit_supplier">حساب المورد:</label>
                        <select id="edit_supplier" name="supplier" required>
                            @if (isset($suppliers))
                                @foreach ($suppliers as $s)
                                    <option value="{{ $s->id }}">{{ $s->supplier }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="custom-form-group third-width">
                        <label for="editDate">التاريخ:</label>
                        <input type="date" id="editDate" name="date" required>
                    </div>
                    <div class="custom-form-group third-width">
                        <label for="editItem">الصنف:</label>
                        <select id="editItem" name="item" required>
                            @if (isset($items))
                                @foreach ($items as $d)
                                    <option value="{{ $d->id }}" data-unit="{{ $d->unit->name ?? '' }}">{{ $d->item }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="custom-form-group third-width">
                        <label for="editQuantity">الكمية: <span id="edit_quantity_unit_label" style="color:#007bff;"></span></label>
                        <input type="number" step="0.001" id="editQuantity" name="quantity" placeholder="0">
                    </div>
                    <div class="custom-form-group full-width" id="edit_apply_to_invoice_box" style="display: none; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 10px 14px; margin-top: 6px;">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; margin: 0; color: #1e3a8a; font-weight: 700;">
                            <input type="checkbox" id="edit_apply_to_invoice" name="apply_to_invoice" value="1" style="width: 18px; height: 18px; margin: 0;">
                            <span>تطبيق تغيير طريقة الدفع والحساب/المورد على جميع أصناف هذه الفاتورة (<span id="edit_invoice_badge_label"></span>)</span>
                        </label>
                    </div>
                </div>

                <div class="custom-form-group">
                    <button type="submit">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- نافذة قراءة الفاتورة من صورة (بدون إنترنت + التعلم التلقائي) --}}
    {{-- ============================================================== --}}
    <div id="ocrScannerModal" class="modal" style="display: none;">
        <div class="modal-content" style="width: 94%; max-width: 1120px; max-height: 92vh; overflow-y: auto;">
            <span class="close" onclick="closeOcrScannerModal()">&times;</span>
            <h2 style="margin-top: 0; color: #1e3a8a; display: flex; align-items: center; gap: 10px;">
                <i class="fa-solid fa-camera-retro" style="color: #2563eb;"></i>
                القراءة والتعبئة التلقائية للفاتورة من صورة (بدون إنترنت مع التعلم الذكي)
            </h2>
            <p style="margin: 0 0 14px 0; color: #475569; font-size: 13.5px;">
                ارفع صورة الفاتورة (أو الصقها بـ <strong>Ctrl+V</strong>) ليقوم محرك القراءة المحلي باستخراج رقم الفاتورة، التاريخ، المورد، والأصناف والكميات والأسعار. عند تغيير أي صنف، <strong>يتعلم النظام المسمى الجديد تلقائياً</strong> للفواتير القادمة!
            </p>

            {{-- منطقة اختيار الصورة أو السحب والإفلات --}}
            <div class="ocr-upload-zone" id="ocrDropZone" onclick="document.getElementById('ocr_image_input').click()">
                <input type="file" id="ocr_image_input" accept="image/png,image/jpeg,image/jpg,image/webp,image/bmp" style="display: none;" onchange="handleOcrImageFile(this.files[0])">
                <i class="fa-solid fa-cloud-arrow-up" style="font-size: 32px; color: #2563eb; margin-bottom: 8px; display: block;"></i>
                <strong style="font-size: 15px; color: #1e3a8a;">اضغط لاختيار صورة الفاتورة أو اسحب الصورة وأفلتها هنا أو اضغط (Ctrl + V) للصق</strong>
                <div style="font-size: 12.5px; color: #64748b; margin-top: 4px;">يدعم الصور باللغة العربية والإنجليزية (PNG, JPG, WEBP, BMP) - يعمل محلياً 100% بدون إنترنت</div>
            </div>

            {{-- أداة تحسين وقص منطقة جدول الأصناف للصور ذات الجودة السيئة --}}
            <div id="ocrImageEditorBox" style="display: none; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px; margin-bottom: 14px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 10px;">
                    <div style="font-size: 13px; color: #0f172a; font-weight: 700;">
                        <i class="fa-solid fa-crop-simple" style="color: #2563eb;"></i>
                        تحسين الصورة السيئة: اسحب بالماوس حول <strong>جدول الأصناف فقط</strong> لتكبيره وتوضيحه قبل القراءة:
                    </div>
                    <div style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
                        <select id="ocrCanvasFilterMode" onchange="redrawOcrEditorCanvas()" style="padding: 5px 8px; font-size: 12.5px; border-radius: 6px; border: 1px solid #94a3b8;">
                            <option value="auto">فلتر: تحسين تلقائي وإزالة الظلال</option>
                            <option value="high_contrast">فلتر: تقوية الحبر الباهت والتباين العالي</option>
                            <option value="sharpen">فلتر: زيادة حدة الحروف وتكبير 2x</option>
                            <option value="original">بدون فلتر إضافي</option>
                        </select>
                        <button type="button" class="button_add" onclick="rotateOcrLoadedImage(90)" style="background: #475569; padding: 6px 10px; font-size: 12px; margin: 0;">
                            <i class="fa-solid fa-rotate-right"></i> تدوير 90°
                        </button>
                        <button type="button" class="button_add" onclick="resetOcrCropSelection()" style="background: #64748b; padding: 6px 10px; font-size: 12px; margin: 0;">
                            <i class="fa-solid fa-expand"></i> كامل الصورة
                        </button>
                        <button type="button" class="button_add" onclick="rescanFromEnhancedCanvas()" style="background: #2563eb; padding: 6px 14px; font-size: 12.5px; margin: 0;">
                            <i class="fa-solid fa-magnifying-glass-plus"></i> قراءة المنطقة المحددة / الصورة المحسنة
                        </button>
                    </div>
                </div>
                <div style="text-align: center; max-height: 290px; overflow: auto; background: #1e293b; border-radius: 8px; padding: 8px;">
                    <canvas id="ocrEditorCanvas" style="max-width: 100%; cursor: crosshair; border-radius: 4px; background: #fff;"></canvas>
                </div>
            </div>

            {{-- مؤشر جاري القراءة --}}
            <div id="ocrLoadingBox" style="display: none; text-align: center; padding: 20px; background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 14px;">
                <i class="fa-solid fa-spinner fa-spin" style="font-size: 28px; color: #2563eb; margin-bottom: 8px;"></i>
                <div style="font-weight: 700; color: #1e293b;">جاري قراءة صورة الفاتورة ومطابقة الأصناف محلياً...</div>
            </div>

            {{-- نتائج القراءة والمراجعة والتعلم --}}
            <div id="ocrResultsContainer" style="display: none;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; background: #f8fafc; padding: 14px; border-radius: 10px; border: 1px solid #cbd5e1; margin-bottom: 14px;">
                    <div class="form-group" style="margin: 0;">
                        <label style="font-size: 12.5px; font-weight: 700;">رقم الفاتورة المستخرج:</label>
                        <input type="text" id="ocr_res_invoice_number" placeholder="رقم الفاتورة...">
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <label style="font-size: 12.5px; font-weight: 700;">التاريخ المستخرج:</label>
                        <input type="date" id="ocr_res_date" data-allow-empty="1">
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <label style="font-size: 12.5px; font-weight: 700;">طريقة الدفع:</label>
                        <select id="ocr_res_payment_method">
                            <option value="cash">نقد</option>
                            <option value="credit">اجل</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <label style="font-size: 12.5px; font-weight: 700;">الضريبة:</label>
                        <select id="ocr_res_tax">
                            <option value="True">نعم (ضريبية 15%)</option>
                            <option value="False">لا (غير ضريبية)</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin: 0; grid-column: span 2;">
                        <label style="font-size: 12.5px; font-weight: 700;">
                            المورد المكتشف <span id="ocr_res_tax_num_badge" style="color: #059669;"></span>:
                        </label>
                        <input type="hidden" id="ocr_res_raw_supplier_text">
                        <select id="ocr_res_supplier_id">
                            <option value="">-- اختر المورد (أو لتعليم النظام اسم المورد) --</option>
                            @if (isset($suppliers))
                                @foreach ($suppliers as $s)
                                    <option value="{{ $s->id }}">{{ $s->supplier }} ({{ $s->tax_number ?: 'بدون رقم ضريبي' }})</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>

                {{-- جدول الأصناف المستخرجة والتعلم التلقائي --}}
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 8px;">
                    <h4 style="margin: 0; color: #0f172a;">
                        <i class="fa-solid fa-wand-magic-sparkles" style="color: #7c3aed;"></i>
                        الأصناف المستخرجة من الفاتورة (تعديل الصنف المقابل يُعلّم النظام المسمى تلقائياً):
                    </h4>
                    <button type="button" class="btn-add-item-row" onclick="addOcrPreviewRow()" style="padding: 6px 12px; font-size: 12.5px;">
                        <i class="fa-solid fa-plus"></i> إضافة سطر صنف
                    </button>
                </div>

                <div style="overflow-x: auto; margin-bottom: 14px;">
                    <table style="width: 100%; border-collapse: collapse; background: #fff;">
                        <thead>
                            <tr style="background: #1e293b; color: #fff;">
                                <th style="width: 40px;">م</th>
                                <th style="min-width: 190px;">المسمى المقروء في الفاتورة</th>
                                <th style="width: 145px;">حالة التعرف والتعلم</th>
                                <th style="min-width: 220px;">الصنف المقابل في النظام</th>
                                <th style="width: 110px;">الكمية</th>
                                <th style="width: 135px;">السعر الإجمالي</th>
                                <th style="width: 60px;">حذف</th>
                            </tr>
                        </thead>
                        <tbody id="ocr_preview_items_tbody"></tbody>
                    </table>
                </div>

                {{-- عرض النص المقروء الخام + صورة المعاينة --}}
                <details style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 14px; margin-bottom: 14px;">
                    <summary style="cursor: pointer; font-weight: 700; color: #334155; font-size: 13.5px;">
                        <i class="fa-solid fa-file-lines"></i> عرض / تعديل النص المقروء من الصورة أو معاينة الصورة
                    </summary>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 14px; margin-top: 10px;">
                        <div>
                            <label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">النص المستخرج (يمكنك تعديله وإعادة تحليله):</label>
                            <textarea id="ocr_raw_text_area" rows="7" style="width: 100%; font-family: inherit; font-size: 13px; padding: 8px; border-radius: 6px; border: 1px solid #cbd5e1;"></textarea>
                            <button type="button" class="button_add" onclick="reanalyzeEditedOcrText()" style="background: #475569; padding: 6px 14px; font-size: 12.5px; margin-top: 6px;">
                                <i class="fa-solid fa-arrows-rotate"></i> إعادة تحليل النص بعد التعديل
                            </button>
                        </div>
                        <div style="text-align: center;">
                            <img id="ocr_image_preview" src="" alt="معاينة الفاتورة" style="max-width: 100%; max-height: 220px; border-radius: 8px; border: 1px solid #cbd5e1; display: none; margin: 0 auto;">
                        </div>
                    </div>
                </details>

                <div style="display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap;">
                    <button type="button" class="button_add" onclick="applyOcrToDetailsForm()" style="background: #059669; padding: 11px 22px; font-size: 15px;">
                        <i class="fa-solid fa-check-double"></i> تعبئة في نموذج التسجيل اليومي + حفظ التعلم للمسميات
                    </button>
                    <button type="button" class="button_add" onclick="closeOcrScannerModal()" style="background: #64748b; padding: 11px 18px; font-size: 14px;">
                        إغلاق
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- نافذة قاموس التعلم الذكي للمسميات البديلة للأصناف والموردين --}}
    {{-- ============================================================== --}}
    <div id="ocrAliasesModal" class="modal" style="display: none;">
        <div class="modal-content" style="width: 92%; max-width: 950px; max-height: 90vh; overflow-y: auto;">
            <span class="close" onclick="closeOcrAliasesModal()">&times;</span>
            <h2 style="margin-top: 0; color: #4c1d95; display: flex; align-items: center; gap: 10px;">
                <i class="fa-solid fa-brain" style="color: #7c3aed;"></i>
                قاموس التعلم الذكي لمسميات الأصناف والموردين في الفواتير
            </h2>
            <p style="margin: 0 0 12px 0; color: #475569; font-size: 13.5px;">
                يحتوي هذا القاموس على المسميات البديلة في فواتير الموردين وما يقابلها في النظام. يتعلم النظام تلقائياً عند تعديل أو حفظ أي فاتورة، ويمكنك أيضاً إضافة مسمى جديد يدوياً هنا:
            </p>

            {{-- نموذج إضافة مسمى متعلم يدوياً --}}
            <div style="background: #f5f3ff; border: 1px solid #ddd6fe; border-radius: 10px; padding: 12px; margin-bottom: 14px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; align-items: end;">
                    <div class="form-group" style="margin: 0;">
                        <label style="font-size: 12.5px; font-weight: 700;">النوع:</label>
                        <select id="manual_alias_type" onchange="toggleManualAliasTarget()">
                            <option value="item">مسمى صنف</option>
                            <option value="supplier">مسمى مورد</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <label style="font-size: 12.5px; font-weight: 700;">المسمى كما يرد في الفاتورة:</label>
                        <input type="text" id="manual_alias_text" placeholder="مثال: بطاطس مقلي 2.5 كجم...">
                    </div>
                    <div class="form-group" id="manual_alias_item_box" style="margin: 0;">
                        <label style="font-size: 12.5px; font-weight: 700;">الصنف المقابل في النظام:</label>
                        <select id="manual_alias_item_id">
                            @if (isset($items))
                                @foreach ($items as $d)
                                    <option value="{{ $d->id }}">{{ $d->item }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="form-group" id="manual_alias_supplier_box" style="margin: 0; display: none;">
                        <label style="font-size: 12.5px; font-weight: 700;">المورد المقابل في النظام:</label>
                        <select id="manual_alias_supplier_id">
                            @if (isset($suppliers))
                                @foreach ($suppliers as $s)
                                    <option value="{{ $s->id }}">{{ $s->supplier }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div>
                        <button type="button" class="button_add" onclick="saveManualAlias()" style="background: #7c3aed; width: 100%; margin: 0; padding: 9px 14px;">
                            <i class="fa-solid fa-plus"></i> حفظ في قاموس التعلم
                        </button>
                    </div>
                </div>
            </div>

            <input type="text" id="aliasesSearchInput" class="search-input" placeholder="ابحث في المسميات المتعلمة..." onkeyup="searchTable(this, 'ocr-aliases-table')" style="margin-bottom: 10px;">

            <div style="overflow-x: auto; max-height: 420px; overflow-y: auto;">
                <table id="ocr-aliases-table" style="margin: 0;">
                    <thead>
                        <tr>
                            <th>م</th>
                            <th>النوع</th>
                            <th>المسمى في الفاتورة</th>
                            <th>المقابل في النظام</th>
                            <th>مرات الاستخدام</th>
                            <th>حذف</th>
                        </tr>
                    </thead>
                    <tbody id="ocr-aliases-tbody">
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 18px;">جاري تحميل قاموس التعلم...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        let currentRow; // متغير لتخزين الصف الحالي الذي يتم تعديله
        let invoiceRowCounter = 1;

        const allItemsOptionsHtml = `@if (isset($items))@foreach ($items as $d)<option value="{{ $d->id }}" data-unit="{{ $d->unit->name ?? '' }}" data-name="{{ $d->item }}">{{ $d->item }}</option>@endforeach @endif`;

        function addInvoiceItemRow() {
            const tbody = document.getElementById('invoice-entry-items-tbody');
            if (!tbody) return;

            const idx = invoiceRowCounter++;
            const tr = document.createElement('tr');
            tr.className = 'invoice-entry-row';
            tr.setAttribute('data-row-idx', idx);

            tr.innerHTML = `
                <td class="row-num-cell" style="font-weight: 700;"></td>
                <td>
                    <select name="items[${idx}][item]" class="row-item-select" required onchange="onRowItemChange(this, ${idx})">
                        ${allItemsOptionsHtml}
                    </select>
                </td>
                <td>
                    <input type="hidden" name="items[${idx}][ocr_raw_name]" id="row_ocr_raw_${idx}" value="">
                    <input type="text" name="items[${idx}][detail]" id="row_detail_${idx}" placeholder="التفصيل (يتعبأ باسم الصنف تلقائياً)..." required>
                </td>
                <td>
                    <div style="display: flex; align-items: center; gap: 5px;">
                        <input type="number" step="0.001" name="items[${idx}][quantity]" id="row_qty_${idx}" placeholder="0" oninput="onRowQtyOrUnitPriceChange(${idx})">
                        <span id="row_unit_${idx}" style="font-size: 12px; font-weight: 700; color: #0284c7; white-space: nowrap;"></span>
                    </div>
                </td>
                <td>
                    <input type="number" step="0.0001" min="0" id="row_unit_price_${idx}" placeholder="اختياري..." oninput="onRowQtyOrUnitPriceChange(${idx})">
                </td>
                <td>
                    <input type="number" step="0.01" name="items[${idx}][totalPrice]" id="row_total_${idx}" required placeholder="0.00" oninput="onRowTotalChange(${idx})">
                </td>
                <td>
                    <span id="row_net_${idx}" style="font-weight: 700; color: #334155;">0.00</span>
                </td>
                <td>
                    <button type="button" class="btn-remove-item-row" onclick="removeInvoiceItemRow(this)" title="حذف الصنف">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </td>
            `;

            tbody.appendChild(tr);

            const newSelect = tr.querySelector('.row-item-select');
            if (newSelect) {
                onRowItemChange(newSelect, idx);
                if (typeof enhanceSelectWithSearch === 'function') {
                    enhanceSelectWithSearch(newSelect);
                }
            }

            renumberInvoiceRows();
            recalcAllInvoiceRows();
        }

        function removeInvoiceItemRow(btn) {
            const tbody = document.getElementById('invoice-entry-items-tbody');
            if (!tbody) return;
            const rows = tbody.querySelectorAll('.invoice-entry-row');
            if (rows.length <= 1) {
                alert('يجب أن تحتوي الفاتورة على صنف واحد على الأقل.');
                return;
            }
            const tr = btn.closest('tr');
            if (tr) {
                tr.remove();
            }
            renumberInvoiceRows();
            recalcAllInvoiceRows();
        }

        function renumberInvoiceRows() {
            const rows = document.querySelectorAll('#invoice-entry-items-tbody .invoice-entry-row');
            rows.forEach((row, index) => {
                const cell = row.querySelector('.row-num-cell');
                if (cell) {
                    cell.textContent = index + 1;
                }
            });
            const countEl = document.getElementById('summary_items_count');
            if (countEl) {
                countEl.textContent = rows.length;
            }
        }

        function onRowItemChange(selectEl, idx) {
            if (!selectEl) return;
            const selectedOption = selectEl.options[selectEl.selectedIndex];
            const unitName = selectedOption ? (selectedOption.getAttribute('data-unit') || '') : '';
            const itemName = selectedOption ? (selectedOption.getAttribute('data-name') || selectedOption.text.trim()) : '';

            const unitSpan = document.getElementById(`row_unit_${idx}`);
            if (unitSpan) {
                unitSpan.textContent = unitName ? `(${unitName})` : '';
            }

            const detailInput = document.getElementById(`row_detail_${idx}`);
            if (detailInput && (detailInput.value.trim() === '' || detailInput.dataset.autoFilled === '1')) {
                detailInput.value = itemName;
                detailInput.dataset.autoFilled = '1';
            }
        }

        document.addEventListener('input', function (e) {
            if (e.target && e.target.id && e.target.id.startsWith('row_detail_')) {
                e.target.dataset.autoFilled = '0';
            }
        });

        function onRowQtyOrUnitPriceChange(idx) {
            const qtyInput = document.getElementById(`row_qty_${idx}`);
            const unitPriceInput = document.getElementById(`row_unit_price_${idx}`);
            const totalInput = document.getElementById(`row_total_${idx}`);

            if (!qtyInput || !unitPriceInput || !totalInput) return;

            const qty = parseFloat(qtyInput.value);
            const unitPrice = parseFloat(unitPriceInput.value);

            if (!isNaN(qty) && qty !== 0 && !isNaN(unitPrice) && unitPrice > 0) {
                totalInput.value = (qty * unitPrice).toFixed(2);
            }

            recalcAllInvoiceRows();
        }

        function onRowTotalChange(idx) {
            const qtyInput = document.getElementById(`row_qty_${idx}`);
            const totalInput = document.getElementById(`row_total_${idx}`);
            if (qtyInput && totalInput) {
                const qty = parseFloat(qtyInput.value);
                const tot = parseFloat(totalInput.value);
                if (!isNaN(qty) && qty !== 0 && !isNaN(tot) && tot < 0 && qty > 0) {
                    qtyInput.value = (-Math.abs(qty)).toString();
                }
            }
            recalcAllInvoiceRows();
        }

        function recalcAllInvoiceRows() {
            const taxSelect = document.getElementById('tax');
            const hasTax = taxSelect && taxSelect.value === 'True';
            const rows = document.querySelectorAll('#invoice-entry-items-tbody .invoice-entry-row');

            let sumBeforeTax = 0;
            let sumGrandTotal = 0;

            rows.forEach(row => {
                const idx = row.getAttribute('data-row-idx');
                const totalInput = document.getElementById(`row_total_${idx}`);
                const netSpan = document.getElementById(`row_net_${idx}`);
                const val = totalInput ? parseFloat(totalInput.value) : 0;
                const rowTotal = (!isNaN(val) && val !== 0) ? val : 0;
                const rowNet = hasTax ? (rowTotal / 1.15) : rowTotal;

                if (netSpan) {
                    netSpan.textContent = rowNet.toFixed(2);
                }

                sumGrandTotal += rowTotal;
                sumBeforeTax += rowNet;
            });

            const sumTax = sumGrandTotal - sumBeforeTax;

            const beforeTaxEl = document.getElementById('summary_before_tax');
            const taxEl = document.getElementById('summary_tax_amount');
            const grandTotalEl = document.getElementById('summary_grand_total');

            if (beforeTaxEl) beforeTaxEl.textContent = sumBeforeTax.toFixed(2);
            if (taxEl) taxEl.textContent = sumTax.toFixed(2);
            if (grandTotalEl) grandTotalEl.textContent = sumGrandTotal.toFixed(2);
        }

        function updateUnitLabel(selectId, labelId) {
            const selectEl = document.getElementById(selectId);
            const labelEl = document.getElementById(labelId);
            if (!selectEl || !labelEl) return;
            const selectedOption = selectEl.options[selectEl.selectedIndex];
            const unitName = selectedOption ? (selectedOption.getAttribute('data-unit') || '') : '';
            labelEl.textContent = unitName ? '(' + unitName + ')' : '';
        }

        // فتح النموذج المنبثق وتعبئة البيانات الحالية بدقة عبر خصائص data-*
        function openModal(button) {
            currentRow = button.closest('tr');
            if (!currentRow) return;

            document.getElementById('id').value = currentRow.getAttribute('data-id') || '';
            document.getElementById('editDescription').value = currentRow.getAttribute('data-detail') || '';

            const invNo = (currentRow.getAttribute('data-invoice-number') || '').trim();
            document.getElementById('editInvoiceNumber').value = invNo;

            const applyBox = document.getElementById('edit_apply_to_invoice_box');
            const applyCheckbox = document.getElementById('edit_apply_to_invoice');
            const invBadge = document.getElementById('edit_invoice_badge_label');
            if (invNo !== '') {
                applyBox.style.display = 'block';
                applyCheckbox.checked = true;
                invBadge.textContent = 'فاتورة رقم ' + invNo;
            } else {
                applyBox.style.display = 'none';
                applyCheckbox.checked = false;
                invBadge.textContent = '';
            }

            const itemSelect = document.getElementById('editItem');
            const itemId = currentRow.getAttribute('data-item-id');
            if (itemId) {
                itemSelect.value = itemId;
            }
            updateUnitLabel('editItem', 'edit_quantity_unit_label');

            document.getElementById('editQuantity').value = currentRow.getAttribute('data-quantity') || '';

            const branchSelect = document.getElementById('editBranch');
            const branchId = currentRow.getAttribute('data-branch-id');
            if (branchId) {
                branchSelect.value = branchId;
            }

            const paymentMethod = currentRow.getAttribute('data-payment-method') || 'cash';
            const paymentMethodSelect = document.getElementById('edit_payment_method');
            paymentMethodSelect.value = paymentMethod === 'cash' ? 'cash' : 'credit';
            toggleAccountSupplier2();

            const accountId = currentRow.getAttribute('data-account-id') || '';
            const taxSupplierId = currentRow.getAttribute('data-tax-supplier-id') || '';
            const accountSelect = document.getElementById('editAccount');
            const supplierSelect = document.getElementById('edit_supplier');

            if (paymentMethod === 'cash') {
                if (accountId !== '') {
                    accountSelect.value = accountId;
                }
                if (taxSupplierId) {
                    supplierSelect.value = taxSupplierId;
                }
            } else {
                if (accountId) {
                    supplierSelect.value = accountId;
                }
            }

            document.getElementById('editTotalPrice').value = currentRow.getAttribute('data-total') || '';

            const taxValue = currentRow.getAttribute('data-tax') === 'True' ? 'True' : 'False';
            const taxSelect = document.getElementById('editTax');
            taxSelect.value = taxValue;

            if (window.toggleEditTaxSupplierFromModal) {
                window.toggleEditTaxSupplierFromModal(taxSelect.value);
            }

            const editTaxSupplierSelect = document.getElementById('edit_tax_supplier_id');
            if (editTaxSupplierSelect) {
                editTaxSupplierSelect.value = taxSupplierId || '';
            }

            const dateText = (currentRow.getAttribute('data-date') || '').trim();
            document.getElementById('editDate').value = dateText;

            document.getElementById('editModal').style.display = 'block';
        }
        // إغلاق النموذج المنبثق
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function confirmDelete(id) {
            if (confirm('هل أنت متأكد أنك تريد حذف هذا السجل؟')) {
                // إذا تم التأكيد، قم بتوجيه المستخدم إلى الراوت الخاص بالحذف
                window.location.href = '/details/destroy/' + id;
            }
        }
        document.addEventListener("DOMContentLoaded", function() {
            const firstItemSelect = document.querySelector('#invoice-entry-items-tbody .row-item-select');
            if (firstItemSelect) {
                onRowItemChange(firstItemSelect, 0);
            }
            const editItemSelect = document.getElementById('editItem');
            if (editItemSelect) {
                editItemSelect.addEventListener('change', function() {
                    updateUnitLabel('editItem', 'edit_quantity_unit_label');
                });
            }
            // عناصر السلكت
            const paymentMethod = document.getElementById("payment_method");
            const accountGroup = document.getElementById("account").closest('.custom-form-group');
            const supplierGroup = document.getElementById("supplier").closest('.custom-form-group');

            const edit_paymentMethod = document.getElementById("edit_payment_method");
            const accountGroup2 = document.getElementById("editAccount").closest('.custom-form-group');
            const supplierGroup2 = document.getElementById("edit_supplier").closest('.custom-form-group');

            // حقل مورد الضريبة - فورم الإضافة
            const taxSelect = document.getElementById("tax");
            const taxSupplierGroup = document.getElementById("tax_supplier_group");

            // حقل مورد الضريبة - فورم التعديل
            const editTaxSelect = document.getElementById("editTax");
            const editTaxSupplierGroup = document.getElementById("edit_tax_supplier_group");

            function toggleTaxSupplier() {
                if (taxSelect.value === "True") {
                    taxSupplierGroup.style.display = "flex";
                } else {
                    taxSupplierGroup.style.display = "none";
                    document.getElementById("tax_supplier_id").value = "";
                }
            }

            function toggleEditTaxSupplier() {
                if (editTaxSelect.value === "True") {
                    editTaxSupplierGroup.style.display = "flex";
                } else {
                    editTaxSupplierGroup.style.display = "none";
                    document.getElementById("edit_tax_supplier_id").value = "";
                }
            }

            function toggleAccountSupplier() {
                if (paymentMethod.value === "cash") {
                    accountGroup.style.display = "flex";
                    supplierGroup.style.display = "none";
                    // اجعل الـ select الخاص بالمورد غير مطلوب
                    document.getElementById("supplier").required = false;
                    document.getElementById("account").required = true;
                } else if (paymentMethod.value === "credit") {
                    accountGroup.style.display = "none";
                    supplierGroup.style.display = "flex";
                    // اجعل الـ select الخاص بالحساب غير مطلوب
                    document.getElementById("supplier").required = true;
                    document.getElementById("account").required = false;
                }
            }

            window.toggleAccountSupplier2 = function() {
                if (edit_paymentMethod.value === "cash") {
                    accountGroup2.style.display = "flex";
                    supplierGroup2.style.display = "none";
                    // اجعل الـ select الخاص بالمورد غير مطلوب
                    document.getElementById("edit_supplier").required = false;
                    document.getElementById("editAccount").required = true;
                } else if (edit_paymentMethod.value === "credit") {
                    accountGroup2.style.display = "none";
                    supplierGroup2.style.display = "flex";
                    // اجعل الـ select الخاص بالحساب غير مطلوب
                    document.getElementById("edit_supplier").required = true;
                    document.getElementById("editAccount").required = false;
                }
            }

            // شغّل الدوال في البداية
            toggleAccountSupplier();
            toggleAccountSupplier2();
            toggleTaxSupplier();

            // استمع لتغيير طريقة الدفع والضريبة
            paymentMethod.addEventListener('change', toggleAccountSupplier);
            edit_paymentMethod.addEventListener('change', toggleAccountSupplier2);
            taxSelect.addEventListener('change', toggleTaxSupplier);
            editTaxSelect.addEventListener('change', toggleEditTaxSupplier);

            // دالة لإظهار/إخفاء حقل مورد الضريبة في نموذج التعديل (تُستدعى من openModal)
            window.toggleEditTaxSupplierFromModal = function(taxValue) {
                if (taxValue === "True") {
                    editTaxSupplierGroup.style.display = "flex";
                } else {
                    editTaxSupplierGroup.style.display = "none";
                }
            };

            // تفعيل السحب والإفلات ولصق الصور (Ctrl+V) لنافذة القراءة الذكية
            const dropZone = document.getElementById('ocrDropZone');
            if (dropZone) {
                dropZone.addEventListener('dragover', function (e) {
                    e.preventDefault();
                    dropZone.classList.add('dragover');
                });
                dropZone.addEventListener('dragleave', function () {
                    dropZone.classList.remove('dragover');
                });
                dropZone.addEventListener('drop', function (e) {
                    e.preventDefault();
                    dropZone.classList.remove('dragover');
                    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                        handleOcrImageFile(e.dataTransfer.files[0]);
                    }
                });
            }

            document.addEventListener('paste', function (e) {
                const modal = document.getElementById('ocrScannerModal');
                if (!modal || modal.style.display !== 'block') return;
                const items = (e.clipboardData || e.originalEvent.clipboardData)?.items;
                if (!items) return;
                for (let i = 0; i < items.length; i++) {
                    if (items[i].type.indexOf('image') !== -1) {
                        const file = items[i].getAsFile();
                        if (file) {
                            handleOcrImageFile(file);
                            break;
                        }
                    }
                }
            });
        });

        // =========================================================================
        // دوال القراءة الذكية للفواتير من الصور بدون إنترنت + التعلم التلقائي
        // =========================================================================
        const csrfToken = '{{ csrf_token() }}';
        let ocrPreviewRowCounter = 0;
        let ocrLoadedImageObj = null;
        let ocrRotationDeg = 0;
        let ocrCropRect = null;
        let isDraggingOcrCrop = false;
        let ocrCropStart = { x: 0, y: 0 };

        function openOcrScannerModal() {
            document.getElementById('ocrScannerModal').style.display = 'block';
        }

        function closeOcrScannerModal() {
            document.getElementById('ocrScannerModal').style.display = 'none';
        }

        function handleOcrImageFile(file) {
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function (e) {
                const previewImg = document.getElementById('ocr_image_preview');
                if (previewImg) {
                    previewImg.src = e.target.result;
                    previewImg.style.display = 'block';
                }

                const img = new Image();
                img.onload = function () {
                    ocrLoadedImageObj = img;
                    ocrRotationDeg = 0;
                    ocrCropRect = null;
                    document.getElementById('ocrImageEditorBox').style.display = 'block';
                    initOcrCanvasEvents();
                    redrawOcrEditorCanvas();
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);

            const formData = new FormData();
            formData.append('invoice_image', file);
            formData.append('_token', csrfToken);

            sendOcrExtractRequest(formData);
        }

        function initOcrCanvasEvents() {
            const canvas = document.getElementById('ocrEditorCanvas');
            if (!canvas || canvas.dataset.bound === '1') return;
            canvas.dataset.bound = '1';

            canvas.addEventListener('mousedown', function (e) {
                if (!ocrLoadedImageObj) return;
                const rect = canvas.getBoundingClientRect();
                const scaleX = canvas.width / rect.width;
                const scaleY = canvas.height / rect.height;
                ocrCropStart = {
                    x: (e.clientX - rect.left) * scaleX,
                    y: (e.clientY - rect.top) * scaleY
                };
                isDraggingOcrCrop = true;
                ocrCropRect = null;
            });

            canvas.addEventListener('mousemove', function (e) {
                if (!isDraggingOcrCrop || !ocrLoadedImageObj) return;
                const rect = canvas.getBoundingClientRect();
                const scaleX = canvas.width / rect.width;
                const scaleY = canvas.height / rect.height;
                const curX = (e.clientX - rect.left) * scaleX;
                const curY = (e.clientY - rect.top) * scaleY;

                ocrCropRect = {
                    x: Math.max(0, Math.min(ocrCropStart.x, curX)),
                    y: Math.max(0, Math.min(ocrCropStart.y, curY)),
                    w: Math.abs(curX - ocrCropStart.x),
                    h: Math.abs(curY - ocrCropStart.y)
                };
                redrawOcrEditorCanvas();
            });

            window.addEventListener('mouseup', function () {
                if (isDraggingOcrCrop) {
                    isDraggingOcrCrop = false;
                    if (ocrCropRect && (ocrCropRect.w < 25 || ocrCropRect.h < 25)) {
                        ocrCropRect = null;
                        redrawOcrEditorCanvas();
                    }
                }
            });
        }

        function rotateOcrLoadedImage(deg) {
            if (!ocrLoadedImageObj) return;
            ocrRotationDeg = (ocrRotationDeg + deg) % 360;
            ocrCropRect = null;
            redrawOcrEditorCanvas();
        }

        function resetOcrCropSelection() {
            ocrCropRect = null;
            redrawOcrEditorCanvas();
        }

        function redrawOcrEditorCanvas() {
            if (!ocrLoadedImageObj) return;
            const canvas = document.getElementById('ocrEditorCanvas');
            const ctx = canvas.getContext('2d');
            const isRotated90 = (ocrRotationDeg % 180) !== 0;
            const srcW = isRotated90 ? ocrLoadedImageObj.height : ocrLoadedImageObj.width;
            const srcH = isRotated90 ? ocrLoadedImageObj.width : ocrLoadedImageObj.height;

            canvas.width = srcW;
            canvas.height = srcH;

            ctx.save();
            const mode = document.getElementById('ocrCanvasFilterMode')?.value || 'auto';
            if (mode === 'high_contrast') {
                ctx.filter = 'grayscale(100%) contrast(165%) brightness(105%)';
            } else if (mode === 'sharpen') {
                ctx.filter = 'grayscale(100%) contrast(135%) brightness(103%)';
            } else {
                ctx.filter = 'none';
            }

            ctx.translate(srcW / 2, srcH / 2);
            ctx.rotate((ocrRotationDeg * Math.PI) / 180);
            ctx.drawImage(ocrLoadedImageObj, -ocrLoadedImageObj.width / 2, -ocrLoadedImageObj.height / 2);
            ctx.restore();

            if (ocrCropRect && ocrCropRect.w > 10 && ocrCropRect.h > 10) {
                ctx.save();
                ctx.strokeStyle = '#2563eb';
                ctx.lineWidth = Math.max(3, Math.round(srcW / 350));
                ctx.setLineDash([8, 5]);
                ctx.strokeRect(ocrCropRect.x, ocrCropRect.y, ocrCropRect.w, ocrCropRect.h);
                ctx.fillStyle = 'rgba(37, 99, 235, 0.14)';
                ctx.fillRect(ocrCropRect.x, ocrCropRect.y, ocrCropRect.w, ocrCropRect.h);
                ctx.restore();
            }
        }

        function rescanFromEnhancedCanvas() {
            if (!ocrLoadedImageObj) return;
            const srcCanvas = document.getElementById('ocrEditorCanvas');

            // إنشاء كانفاس نظيف بدون مربع التحديد الأزرق وتكبير منطقة جدول الأصناف إلى دقة عالية
            const isRotated90 = (ocrRotationDeg % 180) !== 0;
            const fullW = isRotated90 ? ocrLoadedImageObj.height : ocrLoadedImageObj.width;
            const fullH = isRotated90 ? ocrLoadedImageObj.width : ocrLoadedImageObj.height;

            const tempFull = document.createElement('canvas');
            tempFull.width = fullW;
            tempFull.height = fullH;
            const tCtx = tempFull.getContext('2d');
            const mode = document.getElementById('ocrCanvasFilterMode')?.value || 'auto';
            if (mode === 'high_contrast') {
                tCtx.filter = 'grayscale(100%) contrast(165%) brightness(105%)';
            } else if (mode === 'sharpen') {
                tCtx.filter = 'grayscale(100%) contrast(135%) brightness(103%)';
            } else {
                tCtx.filter = 'none';
            }
            tCtx.translate(fullW / 2, fullH / 2);
            tCtx.rotate((ocrRotationDeg * Math.PI) / 180);
            tCtx.drawImage(ocrLoadedImageObj, -ocrLoadedImageObj.width / 2, -ocrLoadedImageObj.height / 2);

            const cropX = (ocrCropRect && ocrCropRect.w > 20) ? ocrCropRect.x : 0;
            const cropY = (ocrCropRect && ocrCropRect.h > 20) ? ocrCropRect.y : 0;
            const cropW = (ocrCropRect && ocrCropRect.w > 20) ? ocrCropRect.w : fullW;
            const cropH = (ocrCropRect && ocrCropRect.h > 20) ? ocrCropRect.h : fullH;

            // ضبط أبعاد الجزء المقصوص بدقة مثالية وسرعة عالية لمحرك PP-OCRv5
            const scale = cropW < 1500 ? Math.min(1500 / cropW, 1.8) : (cropW > 1800 ? (1800 / cropW) : 1.0);
            const outCanvas = document.createElement('canvas');
            outCanvas.width = Math.round(cropW * scale);
            outCanvas.height = Math.round(cropH * scale);
            const outCtx = outCanvas.getContext('2d');
            outCtx.fillStyle = '#ffffff';
            outCtx.fillRect(0, 0, outCanvas.width, outCanvas.height);
            outCtx.imageSmoothingEnabled = true;
            outCtx.imageSmoothingQuality = 'high';
            outCtx.drawImage(tempFull, cropX, cropY, cropW, cropH, 0, 0, outCanvas.width, outCanvas.height);

            outCanvas.toBlob(function (blob) {
                if (!blob) return;
                const formData = new FormData();
                formData.append('invoice_image', blob, 'enhanced_crop.jpg');
                formData.append('_token', csrfToken);
                sendOcrExtractRequest(formData);
            }, 'image/jpeg', 0.93);
        }

        function reanalyzeEditedOcrText() {
            const rawText = document.getElementById('ocr_raw_text_area').value;
            if (!rawText || rawText.trim() === '') {
                alert('النص فارغ، يرجى إدخال نص الفاتورة أولاً.');
                return;
            }

            const formData = new FormData();
            formData.append('raw_text', rawText);
            formData.append('_token', csrfToken);

            sendOcrExtractRequest(formData);
        }

        function sendOcrExtractRequest(formData) {
            const loadingBox = document.getElementById('ocrLoadingBox');
            const resultsContainer = document.getElementById('ocrResultsContainer');
            loadingBox.style.display = 'block';

            fetch('{{ route('details.ocr.extract') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                loadingBox.style.display = 'none';
                if (!res.success) {
                    alert(res.message || 'تعذر قراءة الفاتورة.');
                    return;
                }
                populateOcrModalResults(res.data);
                resultsContainer.style.display = 'block';
            })
            .catch(err => {
                loadingBox.style.display = 'none';
                alert('حدث خطأ أثناء الاتصال بمحرك القراءة المحلي.');
            });
        }

        function populateOcrModalResults(data) {
            document.getElementById('ocr_res_invoice_number').value = data.invoice_number || '';
            document.getElementById('ocr_res_date').value = data.date || document.getElementById('date').value || new Date().toISOString().split('T')[0];
            document.getElementById('ocr_res_payment_method').value = data.payment_method || 'cash';
            document.getElementById('ocr_res_tax').value = data.has_tax ? 'True' : 'False';
            document.getElementById('ocr_res_raw_supplier_text').value = data.raw_supplier_text || '';

            const taxBadge = document.getElementById('ocr_res_tax_num_badge');
            taxBadge.textContent = data.tax_number ? `(الرقم الضريبي: ${data.tax_number})` : '';

            const supSelect = document.getElementById('ocr_res_supplier_id');
            supSelect.value = data.supplier_id || '';
            supSelect.dispatchEvent(new Event('change'));

            document.getElementById('ocr_raw_text_area').value = data.raw_text || '';

            const tbody = document.getElementById('ocr_preview_items_tbody');
            tbody.innerHTML = '';
            ocrPreviewRowCounter = 0;

            if (Array.isArray(data.items) && data.items.length > 0) {
                data.items.forEach(item => {
                    appendOcrPreviewRow(item);
                });
            } else {
                appendOcrPreviewRow({
                    raw_name: '',
                    matched_item_id: null,
                    confidence: 0,
                    match_source: 'none',
                    quantity: 1,
                    total_price: ''
                });
            }
        }

        function appendOcrPreviewRow(itemData) {
            const tbody = document.getElementById('ocr_preview_items_tbody');
            const idx = ocrPreviewRowCounter++;
            const tr = document.createElement('tr');
            tr.className = 'ocr-preview-row';
            tr.setAttribute('data-ocr-idx', idx);

            let badgeHtml = '';
            const src = itemData.match_source || 'none';
            const conf = Number(itemData.confidence || 0).toFixed(0);

            if (src === 'learned_exact') {
                badgeHtml = `<span class="ocr-badge-learned"><i class="fa-solid fa-brain"></i> متعلم مسبقاً (100%)</span>`;
            } else if (src === 'system_exact') {
                badgeHtml = `<span class="ocr-badge-learned"><i class="fa-solid fa-check"></i> تطابق مباشر (100%)</span>`;
            } else if (src === 'learned_fuzzy' || src === 'system_fuzzy') {
                badgeHtml = `<span class="ocr-badge-fuzzy"><i class="fa-solid fa-wand-magic-sparkles"></i> تطابق ذكي (${conf}%)</span>`;
            } else {
                badgeHtml = `<span class="ocr-badge-new"><i class="fa-solid fa-graduation-cap"></i> مسمى جديد (اختر ليتعلم)</span>`;
            }

            const rawNameEscaped = (itemData.raw_name || '').replace(/"/g, '&quot;');
            const qtyVal = itemData.quantity !== null && itemData.quantity !== undefined ? itemData.quantity : 1;
            const totalVal = itemData.total_price !== null && itemData.total_price !== undefined && itemData.total_price !== ''
                ? Number(itemData.total_price).toFixed(2)
                : '';

            let suggestionsHtml = '';
            if (Array.isArray(itemData.suggestions) && itemData.suggestions.length > 0) {
                const pills = itemData.suggestions.map(s => {
                    const safeName = (s.item_name || '').replace(/'/g, "\\'");
                    return `<button type="button" onclick="pickOcrSuggestedItem(${idx}, ${s.item_id})" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; border-radius:999px; padding:2px 8px; font-size:11px; font-weight:700; cursor:pointer; margin:2px;">${s.item_name} (${Number(s.score).toFixed(0)}%)</button>`;
                }).join('');
                suggestionsHtml = `<div style="margin-top:4px; font-size:11px; color:#64748b;">اقتراحات سريعة: ${pills}</div>`;
            }

            tr.innerHTML = `
                <td class="ocr-row-num" style="font-weight: 700;"></td>
                <td>
                    <input type="text" class="ocr-row-raw-name" value="${rawNameEscaped}" placeholder="الاسم كما في الفاتورة..." style="width: 100%; padding: 6px;">
                </td>
                <td class="ocr-row-badge-cell">${badgeHtml}</td>
                <td>
                    <select class="ocr-row-item-select" id="ocr_item_select_${idx}" style="width: 100%;">
                        ${allItemsOptionsHtml}
                    </select>
                    ${suggestionsHtml}
                </td>
                <td>
                    <input type="number" step="0.001" min="0" class="ocr-row-qty" value="${qtyVal}" style="width: 100%; padding: 6px;">
                </td>
                <td>
                    <input type="number" step="0.01" min="0" class="ocr-row-total" value="${totalVal}" placeholder="0.00" style="width: 100%; padding: 6px; font-weight: 700;">
                </td>
                <td>
                    <button type="button" class="btn-remove-item-row" onclick="this.closest('tr').remove(); renumberOcrPreviewRows();">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </td>
            `;

            tbody.appendChild(tr);

            const selectEl = tr.querySelector('.ocr-row-item-select');
            if (selectEl) {
                if (itemData.matched_item_id) {
                    selectEl.value = itemData.matched_item_id;
                }
                if (typeof enhanceSelectWithSearch === 'function') {
                    enhanceSelectWithSearch(selectEl);
                }
                selectEl.addEventListener('change', function () {
                    const badgeCell = tr.querySelector('.ocr-row-badge-cell');
                    if (badgeCell) {
                        badgeCell.innerHTML = `<span class="ocr-badge-learned"><i class="fa-solid fa-graduation-cap"></i> جاهز للتعلم والحفظ</span>`;
                    }
                });
            }

            renumberOcrPreviewRows();
        }

        function pickOcrSuggestedItem(idx, itemId) {
            const selectEl = document.getElementById(`ocr_item_select_${idx}`);
            if (!selectEl) return;
            selectEl.value = itemId;
            selectEl.dispatchEvent(new Event('change'));
        }

        function addOcrPreviewRow() {
            appendOcrPreviewRow({
                raw_name: '',
                matched_item_id: null,
                confidence: 0,
                match_source: 'none',
                quantity: 1,
                total_price: ''
            });
        }

        function renumberOcrPreviewRows() {
            document.querySelectorAll('#ocr_preview_items_tbody .ocr-preview-row').forEach((row, i) => {
                const cell = row.querySelector('.ocr-row-num');
                if (cell) cell.textContent = i + 1;
            });
        }

        function applyOcrToDetailsForm() {
            const invNo = document.getElementById('ocr_res_invoice_number').value.trim();
            const invDate = document.getElementById('ocr_res_date').value;
            const payMethod = document.getElementById('ocr_res_payment_method').value;
            const taxVal = document.getElementById('ocr_res_tax').value;
            const supplierId = document.getElementById('ocr_res_supplier_id').value;
            const rawSupplierText = document.getElementById('ocr_res_raw_supplier_text').value.trim();

            const previewRows = document.querySelectorAll('#ocr_preview_items_tbody .ocr-preview-row');
            if (previewRows.length === 0) {
                alert('لا توجد أصناف لتعبئتها.');
                return;
            }

            // 1. جمع المسميات لإرسالها إلى قاموس التعلم الذكي
            const mappingsToLearn = [];
            const itemsToFill = [];

            if (rawSupplierText !== '' && supplierId) {
                mappingsToLearn.push({
                    alias_type: 'supplier',
                    invoice_text: rawSupplierText,
                    target_id: parseInt(supplierId, 10),
                    supplier_id: parseInt(supplierId, 10)
                });
            }

            previewRows.forEach(row => {
                const rawName = (row.querySelector('.ocr-row-raw-name')?.value || '').trim();
                const itemSelect = row.querySelector('.ocr-row-item-select');
                const selectedItemId = itemSelect ? itemSelect.value : '';
                const selectedItemText = (itemSelect && itemSelect.selectedIndex >= 0)
                    ? itemSelect.options[itemSelect.selectedIndex].text.trim()
                    : '';
                const qty = row.querySelector('.ocr-row-qty')?.value || '';
                const total = row.querySelector('.ocr-row-total')?.value || '';

                if (selectedItemId) {
                    if (rawName !== '') {
                        mappingsToLearn.push({
                            alias_type: 'item',
                            invoice_text: rawName,
                            target_id: parseInt(selectedItemId, 10),
                            supplier_id: supplierId ? parseInt(supplierId, 10) : null
                        });
                    }

                    itemsToFill.push({
                        item_id: selectedItemId,
                        raw_name: rawName,
                        detail: rawName !== '' ? rawName : selectedItemText,
                        quantity: qty,
                        total_price: total
                    });
                }
            });

            if (mappingsToLearn.length > 0) {
                fetch('{{ route('details.ocr.learn') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ mappings: mappingsToLearn })
                }).catch(() => {});
            }

            // 2. تعبئة حقول ترويسة الفاتورة في نموذج التسجيل اليومي
            if (invNo !== '') {
                document.getElementById('invoice_number').value = invNo;
            }
            if (invDate !== '') {
                document.getElementById('date').value = invDate;
            }

            const mainPayMethod = document.getElementById('payment_method');
            mainPayMethod.value = payMethod;
            mainPayMethod.dispatchEvent(new Event('change'));

            const mainTax = document.getElementById('tax');
            mainTax.value = taxVal;
            mainTax.dispatchEvent(new Event('change'));

            if (supplierId) {
                if (payMethod === 'credit') {
                    const mainSupplier = document.getElementById('supplier');
                    mainSupplier.value = supplierId;
                    mainSupplier.dispatchEvent(new Event('change'));
                }
                if (taxVal === 'True') {
                    const mainTaxSup = document.getElementById('tax_supplier_id');
                    mainTaxSup.value = supplierId;
                    mainTaxSup.dispatchEvent(new Event('change'));
                }
            }

            // 3. تعبئة جدول الأصناف في نموذج التسجيل اليومي
            if (itemsToFill.length > 0) {
                const mainTbody = document.getElementById('invoice-entry-items-tbody');
                mainTbody.innerHTML = '';
                invoiceRowCounter = 0;

                itemsToFill.forEach(entry => {
                    addInvoiceItemRow();
                    const lastRow = mainTbody.lastElementChild;
                    const rIdx = lastRow.getAttribute('data-row-idx');

                    const rowSelect = lastRow.querySelector('.row-item-select');
                    if (rowSelect) {
                        rowSelect.value = entry.item_id;
                        onRowItemChange(rowSelect, rIdx);
                    }

                    const ocrHidden = document.getElementById(`row_ocr_raw_${rIdx}`);
                    if (ocrHidden) {
                        ocrHidden.value = entry.raw_name || '';
                    }

                    const detailInput = document.getElementById(`row_detail_${rIdx}`);
                    if (detailInput && entry.detail) {
                        detailInput.value = entry.detail;
                        detailInput.dataset.autoFilled = '0';
                    }

                    const qtyInput = document.getElementById(`row_qty_${rIdx}`);
                    if (qtyInput && entry.quantity !== '') {
                        qtyInput.value = entry.quantity;
                    }

                    const totalInput = document.getElementById(`row_total_${rIdx}`);
                    if (totalInput && entry.total_price !== '') {
                        totalInput.value = entry.total_price;
                    }
                });

                renumberInvoiceRows();
                recalcAllInvoiceRows();
            }

            closeOcrScannerModal();
        }

        // =========================================================================
        // دوال إدارة قاموس التعلم الذكي للمسميات البديلة
        // =========================================================================
        function openOcrAliasesModal() {
            document.getElementById('ocrAliasesModal').style.display = 'block';
            loadOcrAliasesList();
        }

        function closeOcrAliasesModal() {
            document.getElementById('ocrAliasesModal').style.display = 'none';
        }

        function toggleManualAliasTarget() {
            const type = document.getElementById('manual_alias_type').value;
            document.getElementById('manual_alias_item_box').style.display = type === 'item' ? 'block' : 'none';
            document.getElementById('manual_alias_supplier_box').style.display = type === 'supplier' ? 'block' : 'none';
        }

        function loadOcrAliasesList() {
            const tbody = document.getElementById('ocr-aliases-tbody');
            fetch('{{ route('details.ocr.aliases') }}', {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(res => {
                if (!res.success || !Array.isArray(res.aliases)) return;
                if (res.aliases.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:18px;">لا توجد مسميات متعلمة حتى الآن.</td></tr>';
                    return;
                }
                tbody.innerHTML = '';
                res.aliases.forEach((a, i) => {
                    const typeBadge = a.alias_type === 'supplier'
                        ? '<span class="ocr-badge-fuzzy">مورد</span>'
                        : '<span class="ocr-badge-learned">صنف</span>';
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${i + 1}</td>
                        <td>${typeBadge}</td>
                        <td style="font-weight: 700;">${a.invoice_text}</td>
                        <td style="color: #1d4ed8; font-weight: 700;">${a.target_name} ${a.unit_name ? '(' + a.unit_name + ')' : ''}</td>
                        <td>${a.usage_count}</td>
                        <td>
                            <button type="button" class="btn-remove-item-row" onclick="deleteOcrAlias(${a.id})">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            });
        }

        function saveManualAlias() {
            const type = document.getElementById('manual_alias_type').value;
            const text = document.getElementById('manual_alias_text').value.trim();
            const targetId = type === 'item'
                ? document.getElementById('manual_alias_item_id').value
                : document.getElementById('manual_alias_supplier_id').value;

            if (!text || !targetId) {
                alert('يرجى إدخال المسمى كما يرد في الفاتورة واختيار المقابل في النظام.');
                return;
            }

            fetch('{{ route('details.ocr.learn') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    mappings: [{
                        alias_type: type,
                        invoice_text: text,
                        target_id: parseInt(targetId, 10)
                    }]
                })
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    document.getElementById('manual_alias_text').value = '';
                    loadOcrAliasesList();
                }
            });
        }

        function deleteOcrAlias(id) {
            if (!confirm('هل تريد حذف هذا المسمى من قاموس التعلم؟')) return;
            fetch(`/details/ocr/aliases/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(() => loadOcrAliasesList());
        }
    </script>
@endsection
