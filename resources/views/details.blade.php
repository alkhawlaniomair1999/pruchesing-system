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
    <div class="custom-form-container">
        <div class="custom-form-header">
            <button type="button" id="toggleButton" onclick="toggleForm()">-</button>
            <h2 class="custom-form-title">نموذج إضافة تسجيل يومي</h2>
            <p></p>
        </div>
        <form id="detailsForm" action="{{ route('details.store') }}" method="POST">
            @csrf
            <div class="custom-form-fields">
                <div class="custom-form-group third-width">
                    <label for="description">التفصيل:</label>
                    <input type="text" id="description" name="detail" required>
                </div>

                <div class="custom-form-group fourth-width">
                    <label for="invoice_number">رقم الفاتورة:</label>
                    <input type="text" id="invoice_number" name="invoice_number" placeholder="اختياري">
                </div>

                <div class="custom-form-group fourth-width">
                    <label for="totalPrice">السعر الإجمالي:</label>
                    <input type="float" id="totalPrice" name="totalPrice" required>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="item">الصنف:</label>
                    <select id="item" name="item" required>
                        @if (isset($items))
                            @foreach ($items as $d)
                                <option value="{{ $d->id }}" data-unit="{{ $d->unit->name ?? '' }}">{{ $d->item }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="quantity">الكمية: <span id="quantity_unit_label" style="color:#007bff;"></span></label>
                    <input type="number" step="0.001" min="0" id="quantity" name="quantity" placeholder="0">
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="tax">الضريبة:</label>
                    <select id="tax" name="tax" required>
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
                <div class="custom-form-group fourth-width">
                    <label for="payment_method">طريقة الدفع:</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="cash">نقد</option>
                        <option value="credit">اجل</option>
                    </select>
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

                <div class="custom-form-group third-width">
                    <label for="account">الحساب:</label>
                    <select id="account" name="account" required>
                        @if (isset($accounts))
                            @foreach ($accounts as $d1)
                                <option value="{{ $d1->id }}">{{ $d1->account }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>
                <div class="custom-form-group third-width">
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
                    <label for="date">التاريخ:</label>
                    <input type="date" id="date" name="date" required>
                </div>

            </div>

            <div class="custom-form-group">
                <button type="submit">إضافة</button>
            </div>
        </form>
    </div>

    <h2>جدول عرض البيانات</h2>

    {{-- شريط البحث بالتاريخ --}}
    <form method="GET" action="{{ url()->current() }}" style="display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap; margin-bottom:16px;">
        <div style="display:flex; flex-direction:column; gap:4px;">
            <label style="font-size:13px; font-weight:600;">من تاريخ:</label>
            <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}"
                   style="padding:8px 10px; border:1px solid #ccc; border-radius:6px; font-size:14px;">
        </div>
        <div style="display:flex; flex-direction:column; gap:4px;">
            <label style="font-size:13px; font-weight:600;">إلى تاريخ:</label>
            <input type="date" name="date_to" value="{{ $dateTo ?? '' }}"
                   style="padding:8px 10px; border:1px solid #ccc; border-radius:6px; font-size:14px;">
        </div>
        <button type="submit" class="btn btn-primary" style="padding:8px 20px; border-radius:6px;">
            <i class="fa-solid fa-search"></i> بحث
        </button>
        @if(!empty($searched))
        <a href="{{ url()->current() }}" class="btn btn-secondary" style="padding:8px 16px; border-radius:6px; text-decoration:none;">
            <i class="fa-solid fa-rotate-left"></i> إعادة تعيين
        </a>
        @endif
    </form>

    @if($searched && $details->isEmpty())
        <div class="alert alert-warning">لا توجد سجلات في الفترة المحددة.</div>
    @endif

    <input type="text" class="search-input" placeholder="بحث في الأصناف..."
        onkeyup="searchTable(this, 'categories-table')">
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
                @endphp
                @foreach ($details as $d)
                    <tr data-tax-supplier-id="{{ $d->supplier_id ?? '' }}" data-quantity="{{ $d->quantity !== null ? $d->quantity + 0 : '' }}">
                        <td>{{ $d->id }}</td>
                        <td>{{ $d->detail }}</td>
                        <td>{{ $d->invoice_number ?? '-' }}</td>
                        @foreach ($items as $i)
                            @if ($i->id == $d->item_id)
                                <td>{{ $i->item }}</td>
                            @endif
                        @endforeach
                        <td>
                            @if ($d->quantity !== null)
                                {{ $d->quantity + 0 }} {{ $itemsById[$d->item_id]->unit->name ?? '' }}
                            @else
                                -
                            @endif
                        </td>
                        @foreach ($Branch as $b)
                            @if ($b->id == $d->branch_id)
                                <td>{{ $b->branch }}</td>
                            @endif
                        @endforeach
                        @if ($d->payment_method == 'cash')
                            <td>نقد</td>
                        @elseif ($d->payment_method == 'credit')
                            <td>اجل</td>
                        @else
                            <td></td>
                        @endif
                        @if ($d->payment_method == 'cash')
                            @foreach ($accounts as $a)
                                @if ($a->id == $d->account_id)
                                    <td>{{ $a->account }}</td>
                                @endif
                            @endforeach
                        @else
                            @foreach ($suppliers as $s)
                                @if ($s->id == $d->account_id)
                                    <td>{{ $s->supplier }}</td>
                                @endif
                            @endforeach
                        @endif
                        <td>{{ $d->total }}</td>

                        @if ($d->tax == 'True')
                            <td>نعم</td>
                        @elseif ($d->tax == 'False')
                            <td>لا</td>
                        @else
                            <td></td>
                        @endif

                        <td>{{ $d->price }}</td>
                        <td>
                            {{ $d->date }}
                        </td>
                        <td class="action-buttons">
                            <button class="edit-btn" onclick="openModal(this)">تعديل<i
                                    class="fa-solid fa-pen-to-square"></i></button>
                            <button class="delete-btn" onclick="confirmDelete({{ $d->id }})">حذف<i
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
                        <label for="date">التاريخ:</label>
                        <input type="date" id="date" name="date" required>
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
                        <input type="number" step="0.001" min="0" id="editQuantity" name="quantity" placeholder="0">
                    </div>
                </div>

                <div class="custom-form-group">
                    <button type="submit">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>

    <!-- تضمين jQuery أولاً ثم Select2 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <style>
        /* مطابقة تنسيق Select2 مع .custom-form-group input/select في main.css */
        .select2-container--default .select2-selection--single {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background-color: #f9f9f9;
            height: auto;
            font-size: inherit;
            box-sizing: border-box;
            display: flex;
            align-items: center;
            transition: border-color 0.3s;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            padding: 0;
            line-height: normal;
            color: #333;
            font-size: inherit;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            top: 50%;
            transform: translateY(-50%);
            height: 20px;
            left: 8px;
            right: auto;
        }
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #007bff;
            outline: none;
        }
        .select2-container {
            width: 100% !important;
            box-sizing: border-box;
        }
        .select2-dropdown {
            border: 1px solid #007bff;
            border-radius: 4px;
            font-size: inherit;
            z-index: 9999;
            direction: rtl;
            text-align: right;
        }
        .select2-container--default .select2-results__option {
            direction: rtl;
            text-align: right;
            padding: 8px 10px;
        }
        .select2-search--dropdown .select2-search__field {
            direction: rtl;
            text-align: right;
        }
        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: #007bff;
        }
    </style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

    <script>
        let currentRow; // متغير لتخزين الصف الحالي الذي يتم تعديله

        // فتح النموذج المنبثق وتعبئة البيانات الحالية
        function openModal(button) {
            currentRow = button.parentElement.parentElement; // الحصول على الصف الحالي
            const cells = currentRow.getElementsByTagName('td');

            // تعبئة النموذج بالبيانات الحالية
            document.getElementById('id').value = cells[0].innerText;
            document.getElementById('editDescription').value = cells[1].innerText;

            // تعيين رقم الفاتورة
            const invText = cells[2].innerText.trim();
            document.getElementById('editInvoiceNumber').value = (invText === '-') ? '' : invText;

            // تعيين القيمة الافتراضية لعنصر "select" الخاص بالصنف
            const itemText = cells[3].innerText;
            const itemSelect = document.getElementById('editItem');
            for (let i = 0; i < itemSelect.options.length; i++) {
                if (itemSelect.options[i].text === itemText) {
                    itemSelect.selectedIndex = i;
                    break;
                }
            }
            if (window.jQuery) {
                $('#editItem').trigger('change');
            }

            // تعيين الكمية
            document.getElementById('editQuantity').value = currentRow.getAttribute('data-quantity') || '';

            // تعيين القيمة الافتراضية لعنصر "select" الخاص بالفرع
            const branchText = cells[5].innerText;
            const branchSelect = document.getElementById('editBranch');
            for (let i = 0; i < branchSelect.options.length; i++) {
                if (branchSelect.options[i].text === branchText) {
                    branchSelect.selectedIndex = i;
                    break;
                }
            }
            // تعيين القيمة الافتراضية لعنصر "select" الخاص بطريقة الدفع
            const paymentMethodText = cells[6].innerText;
            const paymentMethodSelect = document.getElementById('edit_payment_method');
            for (let i = 0; i < paymentMethodSelect.options.length; i++) {
                if (paymentMethodSelect.options[i].text === paymentMethodText) {
                    paymentMethodSelect.selectedIndex = i;
                    break;
                }
            }
            toggleAccountSupplier2();

            // تعيين القيمة الافتراضية لعنصر "select" الخاص بالحساب
            if (paymentMethodText == 'نقد') {
                const accountText = cells[7].innerText;
                const accountSelect = document.getElementById('editAccount');
                for (let i = 0; i < accountSelect.options.length; i++) {
                    if (accountSelect.options[i].text === accountText) {
                        accountSelect.selectedIndex = i;
                        break;
                    }
                }
            } else {
                const supplierText = cells[7].innerText;
                const supplierSelect = document.getElementById('edit_supplier');
                for (let i = 0; i < supplierSelect.options.length; i++) {
                    if (supplierSelect.options[i].text === supplierText) {
                        supplierSelect.selectedIndex = i;
                        break;
                    }
                }
            }

            document.getElementById('editTotalPrice').value = cells[8].innerText;

            // تعيين القيمة الافتراضية لعنصر "select" الخاص بالضريبة
            const taxText = cells[9].innerText.trim();
            const taxSelect = document.getElementById('editTax');
            taxSelect.value = (taxText === 'نعم') ? 'True' : 'False';

            // إظهار/إخفاء حقل مورد الضريبة وتعيين قيمته
            if (window.toggleEditTaxSupplierFromModal) {
                window.toggleEditTaxSupplierFromModal(taxSelect.value);
            }
            // تعيين مورد الضريبة المحفوظ
            const taxSupplierId = currentRow.getAttribute('data-tax-supplier-id');
            const editTaxSupplierSelect = document.getElementById('edit_tax_supplier_id');
            if (taxSupplierId && editTaxSupplierSelect) {
                editTaxSupplierSelect.value = taxSupplierId;
            } else if (editTaxSupplierSelect) {
                editTaxSupplierSelect.value = '';
            }

            // تعيين التاريخ كقيمة افتراضية
            const dateText = cells[11].innerText; // التاريخ في العمود الثاني عشر
            document.getElementById('date').value = dateText;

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
        $(document).ready(function() {
            // تهيئة Select2 على قائمة الخيارات الخاصة بالصنف
            $('#item').select2({
                placeholder: "اختر صنفًا",
                allowClear: true
            });

            // تهيئة Select2 على قائمة الخيارات الخاصة بالصنف في النموذج المنبثق
            $('#editItem').select2({
                placeholder: "اختر صنفًا",
                allowClear: true
            });

            // إظهار وحدة القياس الخاصة بالصنف المختار بجانب حقل الكمية
            function updateUnitLabel(selectId, labelId) {
                const selectedOption = $('#' + selectId).find('option:selected');
                const unitName = selectedOption.data('unit') || '';
                $('#' + labelId).text(unitName ? '(' + unitName + ')' : '');
            }

            $('#item').on('change', function() {
                updateUnitLabel('item', 'quantity_unit_label');
            });
            $('#editItem').on('change', function() {
                updateUnitLabel('editItem', 'edit_quantity_unit_label');
            });
            updateUnitLabel('item', 'quantity_unit_label');
        });
        document.addEventListener("DOMContentLoaded", function() {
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
        });
    </script>
@endsection
