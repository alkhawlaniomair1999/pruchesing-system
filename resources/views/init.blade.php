@extends('include.app')
@section('title')
    التهيئة
@endsection

@section('page')
    التهيئة
@endsection
@section('main')
    <style>
        #inventory-sheet-print-area {
            display: none;
        }

        @media print {
            body * {
                visibility: hidden;
            }

            .container,
            .tables-container,
            #myModal,
            #toast {
                display: none !important;
            }

            #inventory-sheet-print-area,
            #inventory-sheet-print-area * {
                visibility: visible;
            }

            #inventory-sheet-print-area {
                display: block !important;
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                padding: 15px;
                background: #fff;
                box-sizing: border-box;
                direction: rtl;
            }

            #inventory-sheet-table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 10px;
                font-size: 12px;
            }

            #inventory-sheet-table th,
            #inventory-sheet-table td {
                border: 1px solid #333;
                padding: 8px 6px;
                text-align: center;
            }

            #inventory-sheet-table thead th {
                background-color: #2563eb !important;
                color: #fff !important;
                font-weight: bold;
            }
        }
    </style>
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
    <div class="container">
        <button class="edit-btn" onclick="openModal1('branch_add')">إضافة فرع<i class="fa fa-plus-square"></i></button>

        <button class="edit-btn" onclick="openModal1('account_add')">إضافة حساب<i class=" fa fa-plus-square"></i></button>
        <button class="edit-btn" onclick="openModal1('department_add')">إضافة قسم<i class="fa fa-plus-square"></i></button>
        <button class="edit-btn" onclick="openModal1('unit_add')">إضافة وحدة قياس<i class="fa fa-plus-square"></i></button>
        <button class="edit-btn" onclick="openModal1('category_add')">إضافة صنف<i class="fa fa-plus-square"></i></button>
        <button class="edit-btn" onclick="openModal1('cashir_add')">إضافة كاشير<i class="fa fa-plus-square"></i></button>
        <button class="edit-btn" onclick="openModal1('supplier_add')">إضافة مورد<i class="fa fa-plus-square"></i></button>

    </div>

    <div class="tables-container">
        <input type="text" class="search-input" placeholder="بحث في الفروع..."
            onkeyup="searchTable(this, 'branches-table')">
        <table id="branches-table">
            <thead>
                <tr>
                    <th onclick="sortTable(0, 'branches-table')">الرقم</th>
                    <th onclick="sortTable(1, 'branches-table')">الفروع</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @if (isset($branchs))
                    @foreach ($branchs as $b)
                        <tr>
                            <td>{{ $b->id }}</td>
                            <td>{{ $b->branch }} </td>
                            <td class="action-buttons">
                                <button class="edit-btn"
                                    onclick="openModal({id: '{{ $b->id }}', name: '{{ $b->branch }}'}, 'branch')">تعديل<i
                                        class="fa-solid fa-pen-to-square"></i></button>
                                <button class="delete-btn"
                                    onclick="confirmDelete({{ $b->id }},'/branch/destroy/')">حذف<i
                                        class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
        <div class="pagination" id="branches-pagination"></div>

        <input type="text" class="search-input" placeholder="بحث في الحسابات..."
            onkeyup="searchTable(this, 'accounts-table')">
        <table id="accounts-table">
            <thead>
                <tr>
                    <th onclick="sortTable(0, 'accounts-table')">الرقم</th>
                    <th onclick="sortTable(1, 'accounts-table')">الحسابات</th>
                    <th onclick="sortTable(2, 'accounts-table')">الفرع</th>
                    <th onclick="sortTable(3, 'accounts-table')">مدين</th>
                    <th onclick="sortTable(4, 'accounts-table')">دائن</th>
                    <th onclick="sortTable(5, 'accounts-table')">الرصيد</th>
                    <th onclick="sortTable(6, 'accounts-table')">النوع</th>

                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @if (isset($data1))
                    @foreach ($data1 as $c)
                        <tr>
                            <td>{{ $c->id }}</td>
                            <td>{{ $c->account }} </td>
                            <td>
                                @foreach ($branchs as $b1)
                                    @if ($b1->id == $c->branch_id)
                                        {{ $b1->branch }}
                                    @endif
                                @endforeach
                            </td>
                            <td>{{ $c->debt }}</td>
                            <td>{{ $c->credit }}</td>
                            <td>{{ $c->balance }}</td>
                            <td>
                                @if ($c->type == 'box')
                                    صندوق
                                @else
                                    بنك
                                @endif
                            </td>

                            <td class="action-buttons">
                                <button class="edit-btn"
                                    onclick="openModal({id: '{{ $c->id }}', name: '{{ $c->account }}'}, 'account')">تعديل<i
                                        class="fa-solid fa-pen-to-square"></i></button>
                                <button class="delete-btn"
                                    onclick="confirmDelete({{ $c->id }},'/account/destroy/')">حذف<i
                                        class="fa-solid fa-trash"></i></button>
                            </td>

                        </tr>
                    @endforeach
                @endif

            </tbody>
        </table>
        <div class="pagination" id="accounts-pagination"></div>
        <!-- الكاشيرات -->
        <input type="text" class="search-input" placeholder="بحث في الكاشيرات..."
            onkeyup="searchTable(this, 'casher-table')">
        <table id="casher-table">
            <thead>
                <tr>
                    <th onclick="sortTable(0, 'casher-table')">الرقم</th>
                    <th onclick="sortTable(1, 'casher-table')">الاسم</th>
                    <th onclick="sortTable(1, 'casher-table')">الفرع</th>

                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @if (isset($casher))
                    @foreach ($casher as $c12)
                        <tr>
                            <td>{{ $c12->id }}</td>
                            <td>{{ $c12->casher }} </td>

                            @foreach ($branchs as $b2)
                                @if ($b2->id == $c12->branch_id)
                                    <td>{{ $b2->branch }}</td>
                                @endif
                            @endforeach





                            <td class="action-buttons">
                                <button class="edit-btn"
                                    onclick="openModal({id: '{{ $c12->id }}', casher: '{{ $c12->casher }}', branch: '{{ $b2->branch }}'}, 'casher')">تعديل<i
                                        class="fa-solid fa-pen-to-square"></i></button>
                                <button class="delete-btn"
                                    onclick="confirmDelete({{ $c12->id }},'/casher/destroy/')">حذف<i
                                        class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
        <div class="pagination" id="casher-pagination"></div>

        <!-- نهاية الكاشيرات -->

        <!-- الموردين -->
        <input type="text" class="search-input" placeholder="بحث في الموردين..."
            onkeyup="searchTable(this, 'suppliers-table')">
        <table id="suppliers-table">
            <thead>
                <tr>
                    <th onclick="sortTable(0, 'suppliers-table')">الرقم</th>
                    <th onclick="sortTable(1, 'suppliers-table')">الاسم</th>
                    <th onclick="sortTable(2, 'suppliers-table')">الرقم الضريبي</th>
                    <th onclick="sortTable(3, 'suppliers-table')">المدين</th>
                    <th onclick="sortTable(4, 'suppliers-table')">الدائن</th>
                    <th onclick="sortTable(5, 'suppliers-table')">الرصيد</th>

                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @if (isset($suppliers))
                    @foreach ($suppliers as $c11)
                        <tr>
                            <td>{{ $c11->id }}</td>
                            <td>{{ $c11->supplier }} </td>
                            <td>{{ $c11->tax_number ?: '-' }}</td>
                            <td>{{ $c11->debt }}</td>
                            <td>{{ $c11->credit }}</td>
                            <td>{{ $c11->balance }}</td>
                            <td class="action-buttons">
                                <button class="edit-btn"
                                    onclick="openModal({id: '{{ $c11->id }}', name: '{{ $c11->supplier }}', tax_number: '{{ $c11->tax_number }}'}, 'supplier')">تعديل<i
                                        class="fa-solid fa-pen-to-square"></i></button>
                                <button class="delete-btn"
                                    onclick="confirmDelete({{ $c11->id }},'/supplier/destroy/')">حذف<i
                                        class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
        <div class="pagination" id="suppliers-pagination"></div>

        <!-- الأقسام -->
        <input type="text" class="search-input" placeholder="بحث في الأقسام..."
            onkeyup="searchTable(this, 'departments-table')">
        <table id="departments-table">
            <thead>
                <tr>
                    <th onclick="sortTable(0, 'departments-table')">الرقم</th>
                    <th onclick="sortTable(1, 'departments-table')">القسم</th>
                    <th onclick="sortTable(2, 'departments-table')">عدد الأصناف</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @if (isset($departments))
                    @foreach ($departments as $dept)
                        <tr>
                            <td>{{ $dept->id }}</td>
                            <td>{{ $dept->name }}</td>
                            <td>{{ $dept->items->count() }}</td>
                            <td class="action-buttons">
                                <button class="edit-btn"
                                    onclick="openModal({id: '{{ $dept->id }}', name: '{{ $dept->name }}'}, 'department')">تعديل<i
                                        class="fa-solid fa-pen-to-square"></i></button>
                                <button class="delete-btn"
                                    onclick="confirmDelete({{ $dept->id }},'/department/destroy/')">حذف<i
                                        class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
        <div class="pagination" id="departments-pagination"></div>

        <!-- وحدات القياس -->
        <input type="text" class="search-input" placeholder="بحث في وحدات القياس..."
            onkeyup="searchTable(this, 'units-table')">
        <table id="units-table">
            <thead>
                <tr>
                    <th onclick="sortTable(0, 'units-table')">الرقم</th>
                    <th onclick="sortTable(1, 'units-table')">وحدة القياس</th>
                    <th onclick="sortTable(2, 'units-table')">عدد الأصناف</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @if (isset($units))
                    @foreach ($units as $unit)
                        <tr>
                            <td>{{ $unit->id }}</td>
                            <td>{{ $unit->name }}</td>
                            <td>{{ $unit->items_count }}</td>
                            <td class="action-buttons">
                                <button class="edit-btn"
                                    onclick="openModal({id: '{{ $unit->id }}', name: '{{ $unit->name }}'}, 'unit')">تعديل<i
                                        class="fa-solid fa-pen-to-square"></i></button>
                                <button class="delete-btn"
                                    onclick="confirmDelete({{ $unit->id }},'/unit/destroy/')">حذف<i
                                        class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
        <div class="pagination" id="units-pagination"></div>

        <!--                             الاصناااااااااااااااااااااف -->

        <div style="display: flex; gap: 10px; align-items: center; margin-top: 20px; margin-bottom: 10px; flex-wrap: wrap;">
            <input type="text" id="items-search-input" class="search-input" style="flex: 1; min-width: 220px; margin: 0;"
                placeholder="بحث في الأصناف بالاسم أو الرقم أو القسم..."
                onkeyup="filterItemsTable()">
            <select id="items-dept-filter" onchange="filterItemsTable()"
                style="padding: 10px; border: 1px solid #ccc; border-radius: 4px; min-width: 200px;">
                <option value="">كل الأقسام</option>
                @if (isset($departments))
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                @endif
            </select>
            <button type="button" onclick="printInventorySheet('count')"
                style="background-color: #007bff; color: #fff; padding: 10px 14px; border: none; border-radius: 4px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; font-weight: bold;">
                <i class="fa-solid fa-print" style="margin: 0;"></i> طباعة نموذج جرد
            </button>
            <button type="button" onclick="exportInventorySheet('count')"
                style="background-color: #28a745; color: #fff; padding: 10px 14px; border: none; border-radius: 4px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; font-weight: bold;">
                <i class="fa-solid fa-file-excel" style="margin: 0;"></i> تصدير نموذج جرد (Excel)
            </button>
            <button type="button" onclick="printInventorySheet('valuation')"
                style="background-color: #6f42c1; color: #fff; padding: 10px 14px; border: none; border-radius: 4px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; font-weight: bold;">
                <i class="fa-solid fa-print" style="margin: 0;"></i> طباعة نموذج قيمة مخزون آخر المدة
            </button>
            <button type="button" onclick="exportInventorySheet('valuation')"
                style="background-color: #17a2b8; color: #fff; padding: 10px 14px; border: none; border-radius: 4px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; font-weight: bold;">
                <i class="fa-solid fa-file-excel" style="margin: 0;"></i> تصدير نموذج قيمة مخزون آخر المدة (Excel)
            </button>
        </div>
        <div style="max-height: 500px; overflow-y: auto; border: 1px solid #ddd; border-radius: 6px;">
            <table id="categories-table" style="margin-top: 0;">
                <thead>
                    <tr>
                        <th onclick="sortTable(0, 'categories-table')">الرقم</th>
                        <th onclick="sortTable(1, 'categories-table')">الأصناف</th>
                        <th onclick="sortTable(2, 'categories-table')">القسم</th>
                        <th onclick="sortTable(3, 'categories-table')">وحدة القياس</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @if (isset($data))
                        @foreach ($data as $d)
                            <tr data-dept-id="{{ $d->department_id ?? '' }}"
                                data-unit-price="{{ $lastUnitPrices[$d->id] ?? '' }}">
                                <td>{{ $d->id }}</td>
                                <td>{{ $d->item }} </td>
                                <td>{{ $d->department->name ?? 'غير مصنف' }}</td>
                                <td>{{ $d->unit->name ?? '-' }}</td>
                                <td class="action-buttons">
                                    <button class="edit-btn"
                                        onclick="openModal({id: '{{ $d->id }}', name: '{{ $d->item }}', department_id: '{{ $d->department_id }}', unit_id: '{{ $d->unit_id }}'}, 'category')">تعديل<i
                                            class="fa-solid fa-pen-to-square"></i></button>
                                    <button class="delete-btn"
                                        onclick="confirmDelete({{ $d->id }},'/items/destroy/')">حذف<i
                                            class="fa-solid fa-trash"></i></button>
                                </td>
                            </tr>
                        @endforeach
                    @endif

                </tbody>
            </table>
        </div>
    </div>

    <!-- منطقة طباعة وتصدير نموذج الجرد ونموذج حساب قيمة مخزون آخر المدة -->
    <div id="inventory-sheet-print-area">
        @include('components.report-header')

        <h2 id="inventory-sheet-title" style="text-align: center; margin: 10px 0 15px 0; color: #222;">
            نموذج جرد المخزون الفعلي
        </h2>

        <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px; background: #f8f9fa; border: 1px solid #333; border-radius: 4px; padding: 10px 15px; margin-bottom: 12px; font-size: 13px;">
            <div><strong>الفرع:</strong> ........................................</div>
            <div><strong>القسم:</strong> <span id="inventory-sheet-dept-label">جميع أقسام المخزون</span></div>
            <div><strong>التاريخ:</strong> <span id="inventory-sheet-date-label"></span></div>
            <div><strong>عدد الأصناف:</strong> <span id="inventory-sheet-count-label">0</span></div>
        </div>

        <table id="inventory-sheet-table">
            <thead id="inventory-sheet-thead">
                <tr>
                    <th style="width: 45px;">م</th>
                    <th>الصنف</th>
                    <th style="width: 110px;">وحدة القياس</th>
                    <th style="width: 130px;">الكمية الفعلية</th>
                    <th style="width: 180px;">ملاحظات</th>
                </tr>
            </thead>
            <tbody id="inventory-sheet-tbody">
            </tbody>
        </table>

        <div style="display: flex; justify-content: space-between; margin-top: 35px; padding: 0 20px; font-size: 14px; font-weight: bold;">
            <div style="text-align: center;">
                <p>أمين المستودع / لجنة الجرد</p>
                <p style="margin-top: 30px;">........................................</p>
            </div>
            <div style="text-align: center;">
                <p>المراجع / المحاسب</p>
                <p style="margin-top: 30px;">........................................</p>
            </div>
            <div style="text-align: center;">
                <p>اعتماد الإدارة</p>
                <p style="margin-top: 30px;">........................................</p>
            </div>
        </div>
    </div>
    </div>






    <!-- النافذة المنبثقة (Modal) -->
    <div id="myModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <!-- سيتم تحميل النموذج المناسب هنا -->
            <div id="modalFormContent"></div>
        </div>
    </div>

    <!-- عنصر التوست (Toast) الذي سيظهر في أعلى الشاشة -->
    <div id="toast"></div>

    <script>
        const modal = document.getElementById("myModal");
        const closeBtn = document.querySelector(".close");
        const modalFormContent = document.getElementById("modalFormContent");

        /**
         * دالة فتح النافذة واستدعاء النموذج المناسب بناءً على السجل والنوع.
         * @param {Object} record - يحتوي على بيانات السجل {id, name}.
         * @param {string} type - نوع الكيان ("branch", "account", "category").
         */
        function openModal(record, type) {
            let formHtml = "";
            if (type === "branch") {
                formHtml = `
          <form id="editForm"  action="{{ route('branch.update') }}" method="POST">
            @csrf
            <h2>تعديل بيانات الفرع</h2>
            
            <input type="number" id="branchId" name="id" value="${record.id}" hidden>
            <label for="branchOldName">الاسم السابق:</label>
            <input type="text" id="branchOldName" name="oldName" value="${record.name}" disabled>
            <label for="branchNewName">الاسم الجديد:</label>
            <input type="text" id="branchNewName" name="newName" placeholder="أدخل الاسم الجديد" required>
            <button type="submit">حفظ التعديلات</button>
          </form>
        `;
            } else if (type === "account") {
                formHtml = `
          <form id="editForm" action="{{ route('account.update') }}" method="POST">
            @csrf
            <h2>تعديل بيانات الحساب</h2>
            
            <input type="text" id="accountId" name="id" value="${record.id}" hidden>
            <label for="accountOldName">الاسم السابق:</label>
            <input type="text" id="accountOldName" name="oldName" value="${record.name}" disabled>
            <label for="accountNewName">الاسم الجديد:</label>
            <input type="text" id="accountNewName" name="newName" placeholder="أدخل الاسم الجديد" required>
            <div class="custom-form-group half-width">
                        <label for="type">النوع:</label>
                        <select id="type" name="type" required>
                            <option value="box">صندوق</option>
                            <option value="bank">بنك</option>
                        </select>
                    </div>
            <button type="submit">حفظ التعديلات</button>
          </form>
        `;
            } else if (type === "department") {
                formHtml = `
          <form id="editForm" action="{{ route('department.update') }}" method="POST">
            @csrf
            <h2>تعديل بيانات القسم</h2>
            <input type="hidden" id="departmentId" name="id" value="${record.id}">
            <label for="departmentOldName">الاسم السابق:</label>
            <input type="text" id="departmentOldName" name="oldName" value="${record.name}" disabled>
            <label for="departmentNewName">الاسم الجديد:</label>
            <input type="text" id="departmentNewName" name="newName" value="${record.name}" placeholder="أدخل اسم القسم الجديد" required>
            <button type="submit">حفظ التعديلات</button>
          </form>
        `;
            } else if (type === "unit") {
                formHtml = `
          <form id="editForm" action="{{ route('unit.update') }}" method="POST">
            @csrf
            <h2>تعديل وحدة القياس</h2>
            <input type="hidden" id="unitId" name="id" value="${record.id}">
            <label for="unitOldName">الاسم السابق:</label>
            <input type="text" id="unitOldName" name="oldName" value="${record.name}" disabled>
            <label for="unitNewName">الاسم الجديد:</label>
            <input type="text" id="unitNewName" name="newName" value="${record.name}" placeholder="أدخل اسم وحدة القياس" required>
            <button type="submit">حفظ التعديلات</button>
          </form>
        `;
            } else if (type === "category") {
                formHtml = `
          <form id="editForm" action="{{ route('items.update') }}" method="POST">
            @csrf
            <h2>تعديل بيانات الصنف</h2>
            <input type="text" id="categoryId" name="id" value="${record.id}" hidden>
            <label for="categoryOldName">الاسم السابق:</label>
            <input type="text" id="categoryOldName" name="oldName" value="${record.name}" disabled>
            <label for="categoryNewName">الاسم الجديد:</label>
            <input type="text" id="categoryNewName" name="newName" value="${record.name}" placeholder="أدخل الاسم الجديد" required>
            <label for="department_id">القسم:</label>
            <select id="department_id" name="department_id" required style="width:100%; padding:10px; margin:8px 0; border:1px solid #ccc; border-radius:4px;">
                <option value="">-- اختر القسم --</option>
                @if (isset($departments))
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" ${record.department_id == '{{ $dept->id }}' ? 'selected' : ''}>{{ $dept->name }}</option>
                    @endforeach
                @endif
            </select>
            <label for="edit_unit_id">وحدة القياس:</label>
            <select id="edit_unit_id" name="unit_id" style="width:100%; padding:10px; margin:8px 0; border:1px solid #ccc; border-radius:4px;">
                <option value="">-- اختر وحدة القياس --</option>
                @if (isset($units))
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" ${record.unit_id == '{{ $unit->id }}' ? 'selected' : ''}>{{ $unit->name }}</option>
                    @endforeach
                @endif
            </select>
            <button type="submit">حفظ التعديلات</button>
          </form>
        `;
            } else if (type === "casher") {
                formHtml = `
          <form id="editForm" action="{{ route('casher.update') }}" method="POST">
            @csrf
            <h2>تعديل بيانات الكاشير</h2>
            <input type="text" id="id" name="id" value="${record.id}" hidden>
            <label for="casherOldName">الاسم السابق:</label>
            <input type="text" id="casherOldName" name="oldName" value="${record.casher}" disabled>
            <label for="casherNewName">الاسم الجديد:</label>
            <input type="text" id="categoryNewName" name="newName" placeholder="أدخل الاسم الجديد" required>

<label for="casherOldbranch">الفرع السابق:</label>

            <input type="text" id="casherOldbranch" name="oldbranch" value="${record.branch}" disabled>
            <label for="casherNewName">الفرع الجديد:</label>
            <div class="custom-form-group half-width">
                        
                   
<select id="branch" name="branch" required>                   
                        @if (isset($branchs))
                            @foreach ($branchs as $b)
                                <option value="{{ $b->id }}">{{ $b->branch }}</option>
                            @endforeach
                        @endif
                    </select>  
                     </div>
            <button type="submit">حفظ التعديلات</button>
          </form>
        `;
            }
            // تعديييلللللللل بيانات المورد
            else if (type === "supplier") {
                formHtml = `
          <form id="editForm" action="{{ route('supplier.update') }}" method="POST">
            @csrf
            <h2>تعديل بيانات المورد</h2>
            <input type="text" id="supplierid" name="id" value="${record.id}" hidden>
            <label for="supplier_oldname">الاسم السابق:</label>
            <input type="text" id="supplier_oldname" name="oldName" value="${record.name}" disabled>
            <label for="supplier_newname">الاسم الجديد:</label>
            <input type="text" id="supplier_newname" name="newName" value="${record.name}" placeholder="أدخل الاسم الجديد" required>
            <label for="supplier_tax_number">الرقم الضريبي:</label>
            <input type="text" id="supplier_tax_number" name="tax_number" value="${record.tax_number || ''}" placeholder="أدخل الرقم الضريبي للمورد">
            <button type="submit">حفظ التعديلات</button>
          </form>
        `;
            }








            modalFormContent.innerHTML = formHtml;
            modal.style.display = "block";

            // //   معالجة حدث إرسال النموذج، مع إخفاء النافذة فوراً وإظهار التوست بعد تأخير بسيط
            //   document.getElementById("editForm").addEventListener("submit", function(e) {
            //     // e.preventDefault();
            //     const formData = new FormData(this);
            //     let message = "تم حفظ التعديلات:\n";
            //     for (const [key, value] of formData.entries()) {
            //       message += `${key}: ${value}\n`;
            //     }
            //     closeModal();
            //     setTimeout(() => {
            //       showToast(message);
            //     }, 100);
            //   }, { once: true });
        }

        // دالة إغلاق النافذة
        function closeModal() {
            modal.style.display = "none";
            modalFormContent.innerHTML = "";
        }

        // دالة إظهار رسالة التوست في أعلى الشاشة ثم إخفاؤها تلقائيًا بعد 2 ثانية
        function showToast(message) {
            const toast = document.getElementById("toast");
            toast.innerText = message;
            toast.classList.add("show");
            setTimeout(() => {
                toast.classList.remove("show");
            }, 2000);
        }

        function confirmDelete(id, pa) {
            if (confirm('هل أنت متأكد أنك تريد حذف هذا السجل؟')) {
                // إذا تم التأكيد، قم بتوجيه المستخدم إلى الراوت الخاص بالحذف
                window.location.href = pa + id;
            }
        }

        function filterItemsTable() {
            const searchInput = document.getElementById('items-search-input');
            const deptFilter = document.getElementById('items-dept-filter');
            const filterText = (searchInput ? searchInput.value : '').toLowerCase().trim();
            const selectedDept = deptFilter ? deptFilter.value : '';
            const table = document.getElementById('categories-table');
            if (!table) return;
            const rows = table.getElementsByTagName('tr');

            for (let i = 1; i < rows.length; i++) {
                const row = rows[i];
                const rowDept = row.getAttribute('data-dept-id') || '';
                const cells = row.getElementsByTagName('td');
                let textMatch = false;

                if (filterText === '') {
                    textMatch = true;
                } else {
                    for (let j = 0; j < cells.length - 1; j++) {
                        if (cells[j] && cells[j].innerText.toLowerCase().indexOf(filterText) > -1) {
                            textMatch = true;
                            break;
                        }
                    }
                }

                const deptMatch = (selectedDept === '' || rowDept === selectedDept);
                row.style.display = (textMatch && deptMatch) ? '' : 'none';
            }
        }

        function prepareInventorySheet(mode = 'count') {
            const searchInput = document.getElementById('items-search-input');
            const deptFilter = document.getElementById('items-dept-filter');
            const filterText = (searchInput ? searchInput.value : '').toLowerCase().trim();
            const selectedDept = deptFilter ? deptFilter.value : '';
            const selectedDeptText = (deptFilter && selectedDept !== '')
                ? deptFilter.options[deptFilter.selectedIndex].text
                : 'جميع أقسام المخزون (باستثناء الخضار والفواكه والمصروفات)';

            const sourceTable = document.getElementById('categories-table');
            const targetThead = document.getElementById('inventory-sheet-thead');
            const targetTbody = document.getElementById('inventory-sheet-tbody');
            const titleEl = document.getElementById('inventory-sheet-title');
            if (!sourceTable || !targetTbody || !targetThead) return 0;

            if (mode === 'valuation') {
                titleEl.innerText = 'نموذج حساب قيمة مخزون آخر المدة';
                targetThead.innerHTML = `
                    <tr>
                        <th style="width: 45px;">م</th>
                        <th>الصنف</th>
                        <th style="width: 120px;">وحدة القياس</th>
                        <th style="width: 130px;">سعر الوحدة</th>
                        <th style="width: 150px;">الإجمالي</th>
                    </tr>
                `;
            } else {
                titleEl.innerText = 'نموذج جرد المخزون الفعلي';
                targetThead.innerHTML = `
                    <tr>
                        <th style="width: 45px;">م</th>
                        <th>الصنف</th>
                        <th style="width: 120px;">وحدة القياس</th>
                        <th style="width: 130px;">الكمية الفعلية</th>
                        <th style="width: 180px;">ملاحظات</th>
                    </tr>
                `;
            }

            targetTbody.innerHTML = '';
            const rows = Array.from(sourceTable.querySelectorAll('tbody tr'));
            const matchedItems = [];

            rows.forEach(row => {
                const rowDept = row.getAttribute('data-dept-id') || '';
                const unitPrice = row.getAttribute('data-unit-price') || '';
                const cells = row.getElementsByTagName('td');
                if (cells.length < 4) return;

                const deptName = cells[2].innerText.trim();

                // استثناء قسم الخضار والفواكه (2) وقسم المصروفات العمومية والإدارية (10) افتراضياً إلا إذا تم اختياره صراحةً
                if (selectedDept === '') {
                    if (
                        rowDept === '2' ||
                        rowDept === '10' ||
                        deptName.includes('خضار') ||
                        deptName.includes('مصروفات')
                    ) {
                        return;
                    }
                } else if (rowDept !== selectedDept) {
                    return;
                }

                if (filterText !== '') {
                    let matched = false;
                    for (let j = 0; j < 4; j++) {
                        if (cells[j] && cells[j].innerText.toLowerCase().indexOf(filterText) > -1) {
                            matched = true;
                            break;
                        }
                    }
                    if (!matched) return;
                }

                matchedItems.push({
                    id: parseInt(cells[0].innerText.trim(), 10) || 0,
                    deptId: parseInt(rowDept, 10) || 999,
                    name: cells[1].innerText.trim(),
                    unit: cells[3].innerText.trim(),
                    unitPrice: unitPrice
                });
            });

            // ترتيب الأصناف حسب القسم ثم رقم الصنف لضمان تجميع كل قسم معاً
            matchedItems.sort((a, b) => {
                if (a.deptId !== b.deptId) return a.deptId - b.deptId;
                return a.id - b.id;
            });

            let count = 0;
            let previousDeptId = null;

            matchedItems.forEach(item => {
                // الفصل بين الأقسام بصفين فارغين
                if (previousDeptId !== null && previousDeptId !== item.deptId) {
                    for (let r = 0; r < 2; r++) {
                        const emptyTr = document.createElement('tr');
                        emptyTr.innerHTML = `
                            <td style="height: 26px;">&nbsp;</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        `;
                        targetTbody.appendChild(emptyTr);
                    }
                }
                previousDeptId = item.deptId;

                count++;
                const tr = document.createElement('tr');
                if (mode === 'valuation') {
                    const formattedUnitPrice = item.unitPrice !== ''
                        ? parseFloat(item.unitPrice).toFixed(2)
                        : '';
                    tr.innerHTML = `
                        <td>${count}</td>
                        <td style="text-align: right; font-weight: 600;">${item.name}</td>
                        <td>${item.unit}</td>
                        <td style="font-weight: bold; color: #0056b3;">${formattedUnitPrice}</td>
                        <td></td>
                    `;
                } else {
                    tr.innerHTML = `
                        <td>${count}</td>
                        <td style="text-align: right; font-weight: 600;">${item.name}</td>
                        <td>${item.unit}</td>
                        <td></td>
                        <td></td>
                    `;
                }
                targetTbody.appendChild(tr);
            });

            document.getElementById('inventory-sheet-dept-label').innerText = selectedDeptText;
            document.getElementById('inventory-sheet-date-label').innerText = new Date().toISOString().split('T')[0];
            document.getElementById('inventory-sheet-count-label').innerText = count;

            return count;
        }

        function printInventorySheet(mode = 'count') {
            const count = prepareInventorySheet(mode);
            if (count === 0) {
                alert('لا توجد أصناف مطابقة للطباعة.');
                return;
            }
            window.print();
        }

        function exportInventorySheet(mode = 'count') {
            const count = prepareInventorySheet(mode);
            if (count === 0) {
                alert('لا توجد أصناف مطابقة للتصدير.');
                return;
            }
            const todayStr = new Date().toISOString().split('T')[0];
            const filePrefix = mode === 'valuation'
                ? 'نموذج_حساب_قيمة_مخزون_آخر_المدة'
                : 'نموذج_جرد_المخزون';
            exportTableToExcel('inventory-sheet-table', `${filePrefix}_${todayStr}`);
        }

        // إغلاق النافذة عند النقر على أيقونة الإغلاق أو خارج المحتوى
        closeBtn.onclick = closeModal;
        window.onclick = function(event) {
            if (event.target === modal) {
                closeModal();
            }
        };


        /**
         * دالة فتح النافذة واستدعاء النموذج المناسب بناءً على السجل والنوع.
         * @param {Object} record - يحتوي على بيانات السجل {id, name}.
         * @param {string} type - نوع الكيان ("branch", "account", "category").
         */
        function openModal1(type) {
            let formHtml = "";
            if (type === "branch_add") {
                formHtml = `
                <h3>إضافة فرع</h3>
          <form method="POST" action="{{ route('branch.store') }}">
                @csrf
                <div class="form-group">
                    <label for="branch_name">اسم الفرع</label>
                    <input type="text" id="branch_name" name="branch_name" required>
                    <button type="submit">إضافة</button>
                </div>
            </form>
        `;
            } else if (type === "account_add") {
                formHtml = `
            <h3>إضافة حساب</h3>
            <form action="{{ route('account.store') }}" method="POST">
                @csrf
                <div class="form-group">
                <div class="custom-form-group third-width" style="width: 100%;">
                    <label for="account">اسم الحساب:</label>                    
                    <input type="text" id="account" name="account_name" required>
                    <label for="branch">الفرع:</label>
                    <select id="branch" name="branch" required>                   
                        @if (isset($branchs))
                            @foreach ($branchs as $bc)
                                <option value="{{ $bc->id }}">{{ $bc->branch }}</option>
                            @endforeach
                        @endif
                    </select>  
                    <label for="type">نوع الحساب:</label>
                    <select id="type" name="type" required>
                        <option value="box">صندوق</option>
                        <option value="bank">بنك</option>
                    </select>
                    <label for="opening_balance">الرصيد الافتتاحي:</label>
                    <input type="number" step="0.01" id="opening_balance" name="opening_balance" value="0" required style="width: 100%; padding: 10px; margin: 8px 0; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px;">
                    </div>                    
                </div>
                <div class="custom-form-group third-width">
                    <button type="submit">إضافة</button>
                    </div>
            </form>
        `;
            } else if (type === "department_add") {
                formHtml = `
           <h3>إضافة قسم</h3>
            <form action="{{ route('department.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="department_name">اسم القسم</label>
                    <input type="text" id="department_name" name="department_name" required>
                    <button type="submit">إضافة</button>
                </div>
            </form>
        `;
            } else if (type === "unit_add") {
                formHtml = `
           <h3>إضافة وحدة قياس</h3>
            <form action="{{ route('unit.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="unit_name">اسم وحدة القياس</label>
                    <input type="text" id="unit_name" name="unit_name" required>
                    <button type="submit">إضافة</button>
                </div>
            </form>
        `;
            } else if (type === "category_add") {
                formHtml = `
           <h3>إضافة صنف</h3>
            <form action="{{ route('items.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <div class="custom-form-group third-width" style="width: 100%;">
                        <label for="category-name">اسم الصنف:</label>
                        <input type="text" id="category-name" name="category_name" required style="width: 100%; box-sizing: border-box;">
                        <label for="department_id" style="margin-top: 10px;">القسم:</label>
                        <select id="department_id" name="department_id" required style="width: 100%; padding: 10px; margin: 8px 0; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;">
                            <option value="">-- اختر القسم --</option>
                            @if (isset($departments))
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            @endif
                        </select>
                        <label for="unit_id" style="margin-top: 10px;">وحدة القياس:</label>
                        <select id="unit_id" name="unit_id" style="width: 100%; padding: 10px; margin: 8px 0; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;">
                            <option value="">-- اختر وحدة القياس --</option>
                            @if (isset($units))
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>
                <div class="custom-form-group third-width">
                    <button type="submit">إضافة</button>
                </div>
            </form>
        `;
            } else if (type === "cashir_add") {
                formHtml = `
           <h3>إضافة كاشير</h3>
            <form action="{{ route('casher.store') }}" method="POST">
                @csrf
                <div class="form-group">
                <div class="custom-form-group third-width">
                    <label for="casher">اسم الكاشير</label>
                    
                    <input type="text" id="casher" name="casher" required>
                    <label for="branch">الفرع:</label>
                    <select id="branch" name="branch" required>
                    
                        @if (isset($branchs))
                            @foreach ($branchs as $b)
                                <option value="{{ $b->id }}">{{ $b->branch }}</option>
                            @endforeach
                        @endif
                    </select>                 
                    </div>
                    
                </div>
                <div class="custom-form-group third-width">
                    <button type="submit">إضافة</button>
                    </div>
            </form>
        `;
            } else if (type === "supplier_add") {
                formHtml = `
           <h3>إضافة مورد</h3>
            <form action="{{ route('supplier.store') }}" method="POST">
                @csrf
                <div class="form-group">
                <div class="custom-form-group third-width">
                    <label for="supplier">اسم المورد</label>
                    
                    <input type="text" id="supplier" name="supplier" required>
                    <label for="tax_number">الرقم الضريبي:</label>
                    <input type="text" id="tax_number" name="tax_number" placeholder="اختياري">
                    <label for="debt">المدين:</label>
                     <input type="flaot" id="debt" name="debt" required>
          <label for="credit">الدائن:</label>
                     <input type="flaot" id="credit" name="credit" required>
                    </div>
                    
                </div>
                <div class="custom-form-group third-width">
                    <button type="submit">إضافة</button>
                    </div>
            </form>
        `;
            }






            modalFormContent.innerHTML = formHtml;
            modal.style.display = "block";

            // //   معالجة حدث إرسال النموذج، مع إخفاء النافذة فوراً وإظهار التوست بعد تأخير بسيط
            //   document.getElementById("editForm").addEventListener("submit", function(e) {
            //     // e.preventDefault();
            //     const formData = new FormData(this);
            //     let message = "تم حفظ التعديلات:\n";
            //     for (const [key, value] of formData.entries()) {
            //       message += `${key}: ${value}\n`;
            //     }
            //     closeModal();
            //     setTimeout(() => {
            //       showToast(message);
            //     }, 100);
            //   }, { once: true });
        }

        // دالة إغلاق النافذة


        // دالة إظهار رسالة التوست في أعلى الشاشة ثم إخفاؤها تلقائيًا بعد 2 ثانية



        // إغلاق النافذة عند النقر على أيقونة الإغلاق أو خارج المحتوى
    </script>






@endsection
