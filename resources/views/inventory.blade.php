@extends('include.app')
@section('title')
    المخزون
@endsection

@section('page')
    المخزون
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

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul style="margin:0; padding-right:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <style>
        .inv-multi-section {
            margin-top: 14px;
            border: 1px solid #dbe4f0;
            border-radius: 10px;
            background: #f8fafc;
            padding: 12px 14px;
        }

        .inv-multi-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 10px;
        }

        .inv-multi-header h3 {
            margin: 0;
            font-size: 15.5px;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-add-inv-row {
            background: #16a34a;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-add-inv-row:hover {
            background: #15803d;
        }

        .btn-remove-inv-row {
            background: #ef4444;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 6px 10px;
            cursor: pointer;
        }

        .btn-remove-inv-row:hover {
            background: #dc2626;
        }

        .inv-live-summary {
            margin-top: 12px;
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            align-items: center;
            background: #ffffff;
            border: 1px solid #dbe4f0;
            border-radius: 8px;
            padding: 10px 14px;
        }

        .inv-summary-pill {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13.5px;
            color: #475569;
        }

        .inv-summary-pill strong {
            color: #0f172a;
            font-size: 15px;
        }

        #inventory-entry-items-table th,
        #inventory-entry-items-table td {
            vertical-align: middle;
            padding: 8px 6px;
        }

        #inventory-entry-items-table input,
        #inventory-entry-items-table select {
            width: 100%;
            box-sizing: border-box;
        }
    </style>

    @php
        $oldInventoryRows = old('items');
        if (! is_array($oldInventoryRows) || empty($oldInventoryRows)) {
            $oldInventoryRows = [
                [
                    'item_id' => old('item_id'),
                    'entry_type' => old('entry_type', 'quantity'),
                    'quantity' => old('quantity'),
                    'unit_price' => old('unit_price'),
                    'last_inventory' => old('last_inventory'),
                ],
            ];
        }
    @endphp

    <div class="custom-form-container">
        <div class="custom-form-header">
            <button type="button" id="toggleButton" onclick="toggleForm()">-</button>
            <h2 class="custom-form-title">إضافة مخزون آخر المدة (صنف واحد أو عدة أصناف معاً)</h2>
            <p></p>
        </div>
        <form id="detailsForm" action="{{ route('inventory.store') }}" method="POST">
            @csrf
            <div class="custom-form-fields">
                <div class="custom-form-group third-width">
                    <label for="branch">الفرع:</label>
                    <select id="branch" name="branch_id" required>
                        @if (isset($branches))
                            @foreach ($branches as $b)
                                <option value="{{ $b->id }}" {{ old('branch_id') == $b->id ? 'selected' : '' }}>
                                    {{ $b->branch }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>
                <div class="custom-form-group third-width">
                    <label for="month">اختر الشهر:</label>
                    <select name="month" id="month" required>
                        @for ($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ (int) old('month', now()->month) === $m ? 'selected' : '' }}>
                                {{ $m }}
                            </option>
                        @endfor
                    </select>
                </div>
                <div class="custom-form-group third-width">
                    <label for="year">اختر السنة:</label>
                    <select name="year" id="year" required>
                        @for ($y = 2023; $y <= now()->year; $y++)
                            <option value="{{ $y }}" {{ (int) old('year', now()->year) === $y ? 'selected' : '' }}>
                                {{ $y }}
                            </option>
                        @endfor
                    </select>
                </div>
            </div>

            <div class="inv-multi-section">
                <div class="inv-multi-header">
                    <h3>
                        <i class="fa-solid fa-boxes-stacked" style="color: #2563eb;"></i>
                        أصناف مخزون آخر المدة
                    </h3>
                    <button type="button" class="btn-add-inv-row" onclick="addInventoryItemRow()">
                        <i class="fa-solid fa-plus"></i> إضافة صنف آخر
                    </button>
                </div>

                <div style="overflow-x: auto; overflow-y: visible;">
                    <table id="inventory-entry-items-table" style="margin: 0; background: #fff;">
                        <thead>
                            <tr>
                                <th style="width: 42px;">م</th>
                                <th style="min-width: 230px;">الصنف</th>
                                <th style="width: 165px;">طريقة الإدخال</th>
                                <th style="width: 155px;">كمية آخر المدة</th>
                                <th style="min-width: 195px;">سعر آخر فاتورة / سعر يدوي</th>
                                <th style="width: 165px;">قيمة المخزون</th>
                                <th style="width: 65px;">حذف</th>
                            </tr>
                        </thead>
                        <tbody id="inventory-entry-items-tbody">
                            @foreach ($oldInventoryRows as $rowIdx => $oldRow)
                                @php
                                    $rowEntryType = ($oldRow['entry_type'] ?? 'quantity') === 'amount' ? 'amount' : 'quantity';
                                @endphp
                                <tr class="inv-entry-row" data-row-idx="{{ $rowIdx }}">
                                    <td class="inv-row-num" style="font-weight: 700;">{{ $loop->iteration }}</td>
                                    <td>
                                        <select name="items[{{ $rowIdx }}][item_id]" id="inv_item_{{ $rowIdx }}" class="inv-row-item-select" required onchange="updateInventoryRow({{ $rowIdx }})">
                                            @if (isset($items))
                                                @foreach ($items as $d)
                                                    <option value="{{ $d->id }}" data-unit="{{ $d->unit->name ?? '' }}" {{ (string) ($oldRow['item_id'] ?? '') === (string) $d->id ? 'selected' : '' }}>
                                                        {{ $d->item }}@if($d->unit) ({{ $d->unit->name }})@endif
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </td>
                                    <td>
                                        <select name="items[{{ $rowIdx }}][entry_type]" id="inv_entry_type_{{ $rowIdx }}" onchange="toggleInventoryRowMode({{ $rowIdx }})">
                                            <option value="quantity" {{ $rowEntryType === 'quantity' ? 'selected' : '' }}>بالكمية</option>
                                            <option value="amount" {{ $rowEntryType === 'amount' ? 'selected' : '' }}>مبلغ مباشر</option>
                                        </select>
                                    </td>
                                    <td>
                                        <div class="inv-qty-wrap" id="inv_qty_wrap_{{ $rowIdx }}" style="display: {{ $rowEntryType === 'amount' ? 'none' : 'flex' }}; align-items: center; gap: 5px;">
                                            <input type="number" step="any" min="0" name="items[{{ $rowIdx }}][quantity]" id="inv_qty_{{ $rowIdx }}" value="{{ $oldRow['quantity'] ?? '' }}" placeholder="الكمية" {{ $rowEntryType === 'quantity' ? 'required' : '' }} oninput="updateInventoryRow({{ $rowIdx }})">
                                            <span id="inv_unit_{{ $rowIdx }}" style="font-size: 12px; font-weight: 700; color: #0284c7; white-space: nowrap;"></span>
                                        </div>
                                        <span id="inv_qty_na_{{ $rowIdx }}" style="color:#94a3b8; display: {{ $rowEntryType === 'amount' ? 'inline' : 'none' }};">—</span>
                                    </td>
                                    <td>
                                        <div id="inv_price_wrap_{{ $rowIdx }}" style="display: {{ $rowEntryType === 'amount' ? 'none' : 'block' }};">
                                            <div id="inv_price_hint_{{ $rowIdx }}" style="font-size: 11.5px; margin-bottom: 4px; text-align: right;">—</div>
                                            <input type="number" step="any" min="0" name="items[{{ $rowIdx }}][unit_price]" id="inv_unit_price_{{ $rowIdx }}" value="{{ $oldRow['unit_price'] ?? '' }}" placeholder="يدوي احتياطي (اختياري)" oninput="updateInventoryRow({{ $rowIdx }})">
                                        </div>
                                        <span id="inv_price_na_{{ $rowIdx }}" style="color:#94a3b8; display: {{ $rowEntryType === 'amount' ? 'inline' : 'none' }};">—</span>
                                    </td>
                                    <td>
                                        <strong id="inv_total_preview_{{ $rowIdx }}" style="color:#15803d; font-size:14.5px; display: {{ $rowEntryType === 'amount' ? 'none' : 'inline' }};">0.00</strong>
                                        <input type="number" step="any" min="0" name="items[{{ $rowIdx }}][last_inventory]" id="inv_amount_{{ $rowIdx }}" value="{{ $oldRow['last_inventory'] ?? '' }}" placeholder="أدخل المبلغ المباشر" style="display: {{ $rowEntryType === 'amount' ? 'block' : 'none' }};" {{ $rowEntryType === 'amount' ? 'required' : '' }} oninput="recalcInventoryBatchSummary()">
                                    </td>
                                    <td>
                                        <button type="button" class="btn-remove-inv-row" onclick="removeInventoryItemRow(this)" title="حذف الصنف">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="inv-live-summary">
                    <div class="inv-summary-pill">
                        <span>عدد الأصناف:</span>
                        <strong id="inv_summary_count">{{ count($oldInventoryRows) }}</strong>
                    </div>
                    <div class="inv-summary-pill">
                        <span>إجمالي قيمة المخزون المحسوبة:</span>
                        <strong id="inv_summary_total" style="color: #15803d; font-size: 17px;">0.00 ر.س</strong>
                    </div>
                </div>
            </div>

            <div class="custom-form-group" style="margin-top: 14px; display: flex; gap: 10px;">
                <button type="submit" style="flex: 1; font-size: 15px; padding: 11px;">
                    <i class="fa-solid fa-floppy-disk"></i> حفظ أصناف المخزون
                </button>
                <button type="button" class="btn-add-inv-row" onclick="addInventoryItemRow()">
                    <i class="fa-solid fa-plus"></i> صنف إضافي
                </button>
            </div>
        </form>
    </div>
    <h2 class="section-heading">جدول عرض البيانات</h2>

    {{-- شريط البحث بالتاريخ للمخزون --}}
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
            @if(!empty($searched))
                <a href="{{ url()->current() }}" class="btn btn-secondary">
                    <i class="fa-solid fa-rotate-left"></i> إعادة تعيين
                </a>
            @endif
        </div>
    </form>

    @if($searched && $inventory->isEmpty())
        <div class="alert alert-warning">لا توجد سجلات مخزون في الفترة المحددة.</div>
    @endif

    <input type="text" class="search-input" placeholder="بحث في المخزون ..."
        onkeyup="searchTable(this, 'invoice-table')">
    <div class="tables-container">
    <table id="invoice-table">
        <thead>
            <tr>
                <th onclick="sortTable(0, 'invoice-table')">الرقم</th>
                <th onclick="sortTable(1, 'invoice-table')">الصنف</th>
                <th onclick="sortTable(2, 'invoice-table')">الفرع</th>
                <th onclick="sortTable(3, 'invoice-table')">الشهر</th>
                <th onclick="sortTable(4, 'invoice-table')">السنة</th>
                <th onclick="sortTable(5, 'invoice-table')">طريقة الإدخال</th>
                <th onclick="sortTable(6, 'invoice-table')">الكمية</th>
                <th onclick="sortTable(7, 'invoice-table')">سعر الوحدة (قبل الضريبة)</th>
                <th onclick="sortTable(8, 'invoice-table')">قيمة المخزون (المبلغ)</th>
                <th>الإجراءات</th>
            </tr>
        </thead>
        <tbody>
            @if($searched)
                @foreach ($inventory as $i)
                    @php
                        $entryType = $i->entry_type ?: 'amount';
                        $unitName = $i->item?->unit?->name ?? '';
                    @endphp
                    <tr>
                        <td>{{ $i->id }}</td>
                        <td>{{ $i->item?->item ?? '-' }}</td>
                        <td>{{ $i->branch?->branch ?? '-' }}</td>
                        <td>{{ $i->month }}</td>
                        <td>{{ $i->year }}</td>
                        <td>
                            @if ($entryType === 'quantity')
                                <span style="background:#e0f2fe; color:#0369a1; padding:3px 8px; border-radius:12px; font-size:12px; font-weight:600;">كمية</span>
                            @else
                                <span style="background:#f1f5f9; color:#475569; padding:3px 8px; border-radius:12px; font-size:12px; font-weight:600;">مبلغ مباشر</span>
                            @endif
                        </td>
                        <td>
                            @if ($entryType === 'quantity' && $i->quantity !== null)
                                {{ number_format((float) $i->quantity, 2, '.', '') }} {{ $unitName }}
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @if ($entryType === 'quantity')
                                @if ($i->price_source === 'last_invoice')
                                    {{ number_format((float) $i->resolved_unit_price, 2, '.', '') }}
                                    <small style="display:block; color:#0f766e; font-size:11px;">آخر فاتورة ({{ $i->price_invoice_date }})</small>
                                @elseif ($i->price_source === 'manual')
                                    {{ number_format((float) $i->resolved_unit_price, 2, '.', '') }}
                                    <small style="display:block; color:#b45309; font-size:11px;">سعر يدوي</small>
                                @elseif ($i->price_source === 'item_price')
                                    {{ number_format((float) $i->resolved_unit_price, 2, '.', '') }}
                                    <small style="display:block; color:#2563eb; font-size:11px;">سعر الصنف المسجل</small>
                                @else
                                    <span style="color:#dc2626; font-size:12px;">لا يوجد سعر</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td style="font-weight:700;">{{ number_format((float) $i->last_inventory, 2, '.', '') }}</td>
                        <td class="action-buttons">
                            <button class="edit-btn"
                                data-id="{{ $i->id }}"
                                data-item-id="{{ $i->item_id }}"
                                data-branch-id="{{ $i->branch_id }}"
                                data-month="{{ $i->month }}"
                                data-year="{{ $i->year }}"
                                data-entry-type="{{ $entryType }}"
                                data-quantity="{{ $i->quantity !== null ? (float) $i->quantity : '' }}"
                                data-unit-price="{{ $i->unit_price !== null ? (float) $i->unit_price : '' }}"
                                data-last-inventory="{{ number_format((float) $i->last_inventory, 2, '.', '') }}"
                                onclick="openModal(this)">تعديل<i class="fa-solid fa-pen-to-square"></i></button>
                            <button class="delete-btn"
                                onclick="confirmDelete({{ $i->id }},'/inventory/destroy/')">حذف<i
                                    class="fa-solid fa-trash"></i></button>
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="10" style="text-align:center; padding:30px; color:#888;">
                        <i class="fa-solid fa-calendar-days" style="font-size:24px; display:block; margin-bottom:8px;"></i>
                        يرجى تحديد الفترة الزمنية والضغط على "بحث" لعرض البيانات
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
    </div>

    <!-- نافذة تعديل المخزون -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>تعديل سجل المخزون</h2>
            <form id="editForm" action="{{ route('inventory.update') }}" method="POST">
                @csrf
                <div class="custom-form-fields">
                    <input type="hidden" id="edit_id" name="id">
                    <div class="custom-form-group fourth-width">
                        <label for="edit_item">الصنف:</label>
                        <select id="edit_item" name="item_id" required onchange="updateEditInventoryPreview()">
                            @if (isset($items))
                                @foreach ($items as $d)
                                    <option value="{{ $d->id }}" data-unit="{{ $d->unit->name ?? '' }}">
                                        {{ $d->item }}@if($d->unit) ({{ $d->unit->name }})@endif
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="custom-form-group fourth-width">
                        <label for="edit_branch">الفرع:</label>
                        <select id="edit_branch" name="branch_id" required>
                            @if (isset($branches))
                                @foreach ($branches as $b)
                                    <option value="{{ $b->id }}">{{ $b->branch }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="custom-form-group fourth-width">
                        <label for="edit_month">اختر الشهر:</label>
                        <select name="month" id="edit_month">
                            @for ($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}">{{ $m }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="custom-form-group fourth-width">
                        <label for="edit_year">اختر السنة:</label>
                        <select name="year" id="edit_year">
                            @for ($y = 2023; $y <= now()->year; $y++)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="custom-form-group fourth-width">
                        <label for="edit_entry_type">طريقة الإدخال:</label>
                        <select id="edit_entry_type" name="entry_type" onchange="toggleEditEntryMode()">
                            <option value="quantity">بالكمية (× سعر آخر فاتورة قبل الضريبة)</option>
                            <option value="amount">مبلغ مباشر (رصيد جاهز)</option>
                        </select>
                    </div>
                    <div class="custom-form-group fourth-width" id="edit_quantity_group">
                        <label for="edit_quantity">كمية آخر المدة <span id="edit_unit_label" style="color:#0d6efd;"></span>:</label>
                        <input type="number" step="any" min="0" id="edit_quantity" name="quantity" oninput="updateEditInventoryPreview()">
                    </div>
                    <div class="custom-form-group fourth-width" id="edit_manual_price_group">
                        <label for="edit_unit_price">سعر الوحدة اليدوي (احتياطي):</label>
                        <input type="number" step="any" min="0" id="edit_unit_price" name="unit_price" oninput="updateEditInventoryPreview()">
                    </div>
                    <div class="custom-form-group fourth-width" id="edit_amount_group" style="display:none;">
                        <label for="edit_last_inventory">مبلغ رصيد آخر المدة:</label>
                        <input type="number" step="any" min="0" id="edit_last_inventory" name="last_inventory">
                    </div>
                    <div class="custom-form-group" id="edit_preview_box" style="width:100%; background:#f8fafc; border:1px solid #dbe4f0; border-radius:8px; padding:10px 14px; display:flex; flex-wrap:wrap; gap:18px; align-items:center;">
                        <div>
                            <span style="color:#64748b; font-size:13px;">سعر آخر فاتورة (قبل الضريبة):</span>
                            <strong id="edit_last_price_display" style="color:#0f172a; margin-right:6px;">—</strong>
                        </div>
                        <div>
                            <span style="color:#64748b; font-size:13px;">القيمة المحسوبة:</span>
                            <strong id="edit_calculated_total_display" style="color:#15803d; font-size:15px; margin-right:6px;">0.00</strong>
                        </div>
                    </div>
                </div>
                <div class="custom-form-group">
                    <button type="submit">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const latestUnitPrices = @json($latestUnitPrices ?? []);
        let inventoryRowCounter = {{ count($oldInventoryRows) }};
        const inventoryItemsOptionsHtml = `@if (isset($items))@foreach ($items as $d)<option value="{{ $d->id }}" data-unit="{{ $d->unit->name ?? '' }}">{{ $d->item }}@if($d->unit) ({{ $d->unit->name }})@endif</option>@endforeach @endif`;

        function addInventoryItemRow() {
            const tbody = document.getElementById('inventory-entry-items-tbody');
            if (!tbody) return;

            const idx = inventoryRowCounter++;
            const tr = document.createElement('tr');
            tr.className = 'inv-entry-row';
            tr.setAttribute('data-row-idx', idx);

            tr.innerHTML = `
                <td class="inv-row-num" style="font-weight: 700;"></td>
                <td>
                    <select name="items[${idx}][item_id]" id="inv_item_${idx}" class="inv-row-item-select" required onchange="updateInventoryRow(${idx})">
                        ${inventoryItemsOptionsHtml}
                    </select>
                </td>
                <td>
                    <select name="items[${idx}][entry_type]" id="inv_entry_type_${idx}" onchange="toggleInventoryRowMode(${idx})">
                        <option value="quantity" selected>بالكمية</option>
                        <option value="amount">مبلغ مباشر</option>
                    </select>
                </td>
                <td>
                    <div class="inv-qty-wrap" id="inv_qty_wrap_${idx}" style="display: flex; align-items: center; gap: 5px;">
                        <input type="number" step="any" min="0" name="items[${idx}][quantity]" id="inv_qty_${idx}" placeholder="الكمية" required oninput="updateInventoryRow(${idx})">
                        <span id="inv_unit_${idx}" style="font-size: 12px; font-weight: 700; color: #0284c7; white-space: nowrap;"></span>
                    </div>
                    <span id="inv_qty_na_${idx}" style="color:#94a3b8; display: none;">—</span>
                </td>
                <td>
                    <div id="inv_price_wrap_${idx}">
                        <div id="inv_price_hint_${idx}" style="font-size: 11.5px; margin-bottom: 4px; text-align: right;">—</div>
                        <input type="number" step="any" min="0" name="items[${idx}][unit_price]" id="inv_unit_price_${idx}" placeholder="يدوي احتياطي (اختياري)" oninput="updateInventoryRow(${idx})">
                    </div>
                    <span id="inv_price_na_${idx}" style="color:#94a3b8; display: none;">—</span>
                </td>
                <td>
                    <strong id="inv_total_preview_${idx}" style="color:#15803d; font-size:14.5px;">0.00</strong>
                    <input type="number" step="any" min="0" name="items[${idx}][last_inventory]" id="inv_amount_${idx}" placeholder="أدخل المبلغ المباشر" style="display: none;" oninput="recalcInventoryBatchSummary()">
                </td>
                <td>
                    <button type="button" class="btn-remove-inv-row" onclick="removeInventoryItemRow(this)" title="حذف الصنف">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </td>
            `;

            tbody.appendChild(tr);

            const newSelect = tr.querySelector('.inv-row-item-select');
            if (newSelect && typeof enhanceSelectWithSearch === 'function') {
                enhanceSelectWithSearch(newSelect);
            }

            renumberInventoryRows();
            toggleInventoryRowMode(idx);
        }

        function removeInventoryItemRow(btn) {
            const tbody = document.getElementById('inventory-entry-items-tbody');
            if (!tbody) return;
            const rows = tbody.querySelectorAll('.inv-entry-row');
            if (rows.length <= 1) {
                alert('يجب أن يحتوي النموذج على صنف واحد على الأقل.');
                return;
            }
            const tr = btn.closest('tr');
            if (tr) {
                tr.remove();
            }
            renumberInventoryRows();
            recalcInventoryBatchSummary();
        }

        function renumberInventoryRows() {
            const rows = document.querySelectorAll('#inventory-entry-items-tbody .inv-entry-row');
            rows.forEach((tr, index) => {
                const cell = tr.querySelector('.inv-row-num');
                if (cell) {
                    cell.textContent = index + 1;
                }
            });
            const countEl = document.getElementById('inv_summary_count');
            if (countEl) {
                countEl.textContent = rows.length;
            }
        }

        function toggleInventoryRowMode(idx) {
            const modeEl = document.getElementById('inv_entry_type_' + idx);
            if (!modeEl) return;

            const mode = modeEl.value;
            const qtyWrap = document.getElementById('inv_qty_wrap_' + idx);
            const qtyNa = document.getElementById('inv_qty_na_' + idx);
            const priceWrap = document.getElementById('inv_price_wrap_' + idx);
            const priceNa = document.getElementById('inv_price_na_' + idx);
            const totalPreview = document.getElementById('inv_total_preview_' + idx);
            const qtyInput = document.getElementById('inv_qty_' + idx);
            const amtInput = document.getElementById('inv_amount_' + idx);

            if (mode === 'amount') {
                if (qtyWrap) qtyWrap.style.display = 'none';
                if (qtyNa) qtyNa.style.display = 'inline';
                if (priceWrap) priceWrap.style.display = 'none';
                if (priceNa) priceNa.style.display = 'inline';
                if (totalPreview) totalPreview.style.display = 'none';
                if (amtInput) {
                    amtInput.style.display = 'block';
                    amtInput.required = true;
                }
                if (qtyInput) qtyInput.required = false;
            } else {
                if (qtyWrap) qtyWrap.style.display = 'flex';
                if (qtyNa) qtyNa.style.display = 'none';
                if (priceWrap) priceWrap.style.display = 'block';
                if (priceNa) priceNa.style.display = 'none';
                if (totalPreview) totalPreview.style.display = 'inline';
                if (amtInput) {
                    amtInput.style.display = 'none';
                    amtInput.required = false;
                }
                if (qtyInput) qtyInput.required = true;
            }

            updateInventoryRow(idx);
        }

        function updateInventoryRow(idx) {
            const itemSelect = document.getElementById('inv_item_' + idx);
            const qtyInput = document.getElementById('inv_qty_' + idx);
            const manualPriceInput = document.getElementById('inv_unit_price_' + idx);
            const unitLabel = document.getElementById('inv_unit_' + idx);
            const priceHint = document.getElementById('inv_price_hint_' + idx);
            const totalPreview = document.getElementById('inv_total_preview_' + idx);

            if (!itemSelect) return;

            const itemId = itemSelect.value;
            const selectedOption = itemSelect.options[itemSelect.selectedIndex];
            const unitName = selectedOption ? (selectedOption.getAttribute('data-unit') || '') : '';
            if (unitLabel) {
                unitLabel.textContent = unitName;
            }

            const info = latestUnitPrices[itemId] || null;
            const qty = parseFloat(qtyInput ? qtyInput.value : 0) || 0;
            const manualPrice = parseFloat(manualPriceInput ? manualPriceInput.value : 0) || 0;

            let effectivePrice = 0;
            if (info && parseFloat(info.unit_price) > 0) {
                effectivePrice = parseFloat(info.unit_price);
                if (priceHint) {
                    if (info.source === 'item_price') {
                        priceHint.innerHTML = `<span style="color:#2563eb; font-weight:600;">${effectivePrice.toFixed(2)} ر.س (سعر الصنف)</span>`;
                    } else {
                        const dateNote = info.invoice_date ? ` (${info.invoice_date})` : '';
                        priceHint.innerHTML = `<span style="color:#0f766e; font-weight:600;">${effectivePrice.toFixed(2)} ر.س${dateNote}</span>`;
                    }
                }
            } else if (manualPrice > 0) {
                effectivePrice = manualPrice;
                if (priceHint) {
                    priceHint.innerHTML = `<span style="color:#b45309; font-weight:600;">${manualPrice.toFixed(2)} ر.س (يدوي)</span>`;
                }
            } else if (priceHint) {
                priceHint.innerHTML = `<span style="color:#dc2626;">لا توجد فاتورة — أدخل سعراً يدوياً</span>`;
            }

            const rowTotal = qty * effectivePrice;
            if (totalPreview) {
                totalPreview.textContent = rowTotal.toFixed(2);
                totalPreview.setAttribute('data-calc-total', rowTotal.toFixed(2));
            }

            recalcInventoryBatchSummary();
        }

        function recalcInventoryBatchSummary() {
            const rows = document.querySelectorAll('#inventory-entry-items-tbody .inv-entry-row');
            let grandTotal = 0;

            rows.forEach((tr) => {
                const idx = tr.getAttribute('data-row-idx');
                const mode = document.getElementById('inv_entry_type_' + idx)?.value || 'quantity';
                if (mode === 'amount') {
                    grandTotal += parseFloat(document.getElementById('inv_amount_' + idx)?.value) || 0;
                } else {
                    grandTotal += parseFloat(document.getElementById('inv_total_preview_' + idx)?.getAttribute('data-calc-total')) || 0;
                }
            });

            const countEl = document.getElementById('inv_summary_count');
            if (countEl) {
                countEl.textContent = rows.length;
            }
            const totalEl = document.getElementById('inv_summary_total');
            if (totalEl) {
                totalEl.textContent = grandTotal.toFixed(2) + ' ر.س';
            }
        }

        function toggleEditEntryMode() {
            const mode = document.getElementById('edit_entry_type').value;
            const qtyGroup = document.getElementById('edit_quantity_group');
            const priceGroup = document.getElementById('edit_manual_price_group');
            const amtGroup = document.getElementById('edit_amount_group');
            const previewBox = document.getElementById('edit_preview_box');
            const qtyInput = document.getElementById('edit_quantity');
            const amtInput = document.getElementById('edit_last_inventory');

            if (mode === 'amount') {
                qtyGroup.style.display = 'none';
                priceGroup.style.display = 'none';
                previewBox.style.display = 'none';
                amtGroup.style.display = '';
                qtyInput.required = false;
                amtInput.required = true;
            } else {
                qtyGroup.style.display = '';
                priceGroup.style.display = '';
                previewBox.style.display = 'flex';
                amtGroup.style.display = 'none';
                qtyInput.required = true;
                amtInput.required = false;
                updateEditInventoryPreview();
            }
        }

        function updateEditInventoryPreview() {
            const itemSelect = document.getElementById('edit_item');
            const qtyInput = document.getElementById('edit_quantity');
            const manualPriceInput = document.getElementById('edit_unit_price');
            const unitLabel = document.getElementById('edit_unit_label');
            const priceDisplay = document.getElementById('edit_last_price_display');
            const totalDisplay = document.getElementById('edit_calculated_total_display');

            const itemId = itemSelect.value;
            const selectedOption = itemSelect.options[itemSelect.selectedIndex];
            const unitName = selectedOption ? (selectedOption.getAttribute('data-unit') || '') : '';
            if (unitLabel) {
                unitLabel.textContent = unitName ? `(${unitName})` : '';
            }

            const info = latestUnitPrices[itemId] || null;
            const qty = parseFloat(qtyInput.value) || 0;
            const manualPrice = parseFloat(manualPriceInput.value) || 0;

            let effectivePrice = 0;
            if (info && parseFloat(info.unit_price) > 0) {
                effectivePrice = parseFloat(info.unit_price);
                if (info.source === 'item_price') {
                    priceDisplay.innerHTML = `<span style="color:#2563eb;">${effectivePrice.toFixed(2)} ر.س — سعر الصنف المسجل</span>`;
                } else {
                    const dateNote = info.invoice_date ? ` — فاتورة ${info.invoice_date}` : '';
                    priceDisplay.innerHTML = `<span style="color:#0f766e;">${effectivePrice.toFixed(2)} ر.س${dateNote}</span>`;
                }
            } else if (manualPrice > 0) {
                effectivePrice = manualPrice;
                priceDisplay.innerHTML = `<span style="color:#b45309;">${manualPrice.toFixed(2)} ر.س (سعر يدوي - لا توجد فاتورة سابقة)</span>`;
            } else {
                priceDisplay.innerHTML = `<span style="color:#dc2626;">لا توجد فاتورة بكمية لهذا الصنف بعد — يمكنك إدخال سعر وحدة يدوي</span>`;
            }

            const total = qty * effectivePrice;
            totalDisplay.textContent = total.toFixed(2) + ' ر.س';
        }

        function openModal(button) {
            document.getElementById('edit_id').value = button.getAttribute('data-id') || '';
            document.getElementById('edit_item').value = button.getAttribute('data-item-id') || '';
            document.getElementById('edit_branch').value = button.getAttribute('data-branch-id') || '';
            document.getElementById('edit_month').value = button.getAttribute('data-month') || '';
            document.getElementById('edit_year').value = button.getAttribute('data-year') || '';
            document.getElementById('edit_entry_type').value = button.getAttribute('data-entry-type') || 'amount';
            document.getElementById('edit_quantity').value = button.getAttribute('data-quantity') || '';
            document.getElementById('edit_unit_price').value = button.getAttribute('data-unit-price') || '';
            document.getElementById('edit_last_inventory').value = button.getAttribute('data-last-inventory') || '';

            toggleEditEntryMode();
            document.getElementById('editModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function confirmDelete(id, pa) {
            if (confirm('هل أنت متأكد أنك تريد حذف هذا السجل؟')) {
                window.location.href = pa + id;
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const rows = document.querySelectorAll('#inventory-entry-items-tbody .inv-entry-row');
            rows.forEach((tr) => {
                const idx = tr.getAttribute('data-row-idx');
                toggleInventoryRowMode(idx);
            });
            renumberInventoryRows();
        });
    </script>
@endsection
