@extends('include.app')
@section('title')
    قيد سداد
@endsection

@section('page')
    قيد سداد الموردين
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
            <h2 class="custom-form-title"> قيد تسديد المورد</h2>
            <p></p>
        </div>
        <form id="detailsForm" action="{{ route('pay.storepay') }}" method="POST">
            @csrf
            <div class="custom-form-fields">
                <div class="custom-form-group third-width">
                    <label for="description">التفصيل:</label>
                    <input type="text" id="description" name="details" required>
                </div>
                <div class="custom-form-group third-width">
                    <label for="price">المبلغ:</label>
                    <input type="float" id="price" name="amount" required>
                </div>
                <div class="custom-form-group third-width">
                    <label for="supplier"> حساب المورد:</label>
                    <select id="supplier" name="supplier" required>
                        @if (isset($suppliers))
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->supplier }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="account"> حساب:</label>
                    <select id="account" name="account">
                        @if (isset($accounts))
                            @foreach ($accounts as $d1)
                                <option value="{{ $d1->id }}">{{ $d1->account }}
                                </option>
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

    @if($searched && $proc->isEmpty())
        <div class="alert alert-warning">لا توجد سجلات في الفترة المحددة.</div>
    @endif

    <input type="text" class="search-input" placeholder="بحث في السندات..." onkeyup="searchTable(this, 'pro-table')">
    <table id="pro-table">
        <thead>
            <tr>
                <th onclick="sortTable(0, 'pro-table')">الرقم</th>
                <th onclick="sortTable(1, 'pro-table')">التفصيل</th>
                <th onclick="sortTable(2, 'pro-table')"> المورد</th>
                <th onclick="sortTable(3, 'pro-table')">المبلغ</th>
                <th onclick="sortTable(4, 'pro-table')">الحساب</th>
                <th onclick="sortTable(5, 'pro-table')">التاريخ</th>
                <th>الإجراءات</th>
            </tr>
        </thead>
        <tbody>
            @if($searched)
                @foreach ($proc as $p)
                    <tr>
                        <td>{{ $p->id }}</td>
                        <td>{{ $p->details }}</td>
                        @foreach ($suppliers as $s)
                            @if ($s->id == $p->supplier)
                                <td>{{ $s->supplier }}</td>
                            @endif
                        @endforeach
                        <td>{{ $p->amount }}</td>

                        @foreach ($accounts as $a)
                            @if ($a->id == $p->account)
                                <td>{{ $a->account }}</td>
                            @endif
                        @endforeach

                        <td>{{ $p->date }}</td>
                        <td class="action-buttons">
                            <button class="edit-btn" onclick="openModal(this)">تعديل<i
                                    class="fa-solid fa-pen-to-square"></i></button>
                            <button class="delete-btn" onclick="confirmDelete({{ $p->id }},'/pay/destroy/')">حذف<i
                                    class="fa-solid fa-trash"></i></button>
                            <button class="btn btn-success"
                                onclick="window.location.href='/pay/printpay/{{ $p->id }}'">
                                طباعة <i class="fa-solid fa-print"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="7" style="text-align:center; padding:30px; color:#888;">
                        <i class="fa-solid fa-calendar-days" style="font-size:24px; display:block; margin-bottom:8px;"></i>
                        يرجى تحديد الفترة الزمنية والضغط على "بحث" لعرض البيانات
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
    <div class="pagination" id="pro-pagination"></div>


    <!-- HTML للنموذج المنبثق -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>تعديل البيانات</h2>
            <form id="editForm" action="{{ route('pay.updatePay') }}" method="POST">
                @csrf
                <div class="custom-form-fields">
                    <input type="text" id="id" name="id" style="display: none;">
                    <div class="custom-form-group full-width">
                        <label for="editDescription">التفصيل:</label>
                        <input type="text" id="editDescription" name="details" required>
                    </div>

                    <div class="custom-form-group third-width">
                        <label for="editSupplier">المورد :</label>
                        <select id="editSupplier" name="supplier" required>
                            @if (isset($suppliers))
                                @foreach ($suppliers as $s)
                                    <option value="{{ $s->id }}">{{ $s->supplier }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="custom-form-group third-width">
                        <label for="editAmount">المبلغ:</label>
                        <input type="text" id="editAmount" name="amount" required>
                    </div>

                    <div class="custom-form-group third-width">
                        <label for="editAccount">الحساب:</label>
                        <select id="editAccount" name="account" required>
                            @if (isset($accounts))
                                @foreach ($accounts as $d1)
                                    @foreach ($Branch as $b1)
                                        @if ($b1->id == $d1->branch_id)
                                            <option value="{{ $d1->id }}">{{ $d1->account }}({{ $b1->branch }})
                                            </option>
                                        @endif
                                    @endforeach
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="custom-form-group third-width">
                        <label for="date">التاريخ:</label>
                        <input type="date" id="date" name="date" required>
                    </div>
                </div>

                <div class="custom-form-group">
                    <button type="submit">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentRow; // متغير لتخزين الصف الحالي الذي يتم تعديله

        // فتح النموذج المنبثق وتعبئة البيانات الحالية
        function openModal(button) {
            currentRow = button.parentElement.parentElement; // الحصول على الصف الحالي
            const cells = currentRow.getElementsByTagName('td');

            // تعبئة النموذج بالبيانات الحالية
            document.getElementById('id').value = cells[0].innerText;
            document.getElementById('editDescription').value = cells[1].innerText;

            // تعيين القيمة الافتراضية لعنصر "select" الخاص بالصنف
            const itemText = cells[2].innerText;
            const itemSelect = document.getElementById('editSupplier');
            for (let i = 0; i < itemSelect.options.length; i++) {
                if (itemSelect.options[i].text === itemText) {
                    itemSelect.selectedIndex = i;
                    break;
                }
            }
            document.getElementById('editAmount').value = cells[3].innerText;

            // تعيين القيمة الافتراضية لعنصر "select" الخاص بالحساب
            const accountText = cells[4].innerText;
            const accountSelect = document.getElementById('editAccount');
            for (let i = 0; i < accountSelect.options.length; i++) {
                if (accountSelect.options[i].text === accountText) {
                    accountSelect.selectedIndex = i;
                    break;
                }
            }
            // تعيين التاريخ كقيمة افتراضية
            const dateText = cells[5].innerText; // افترض أن التاريخ في العمود التاسع
            document.getElementById('date').value = dateText;

            document.getElementById('editModal').style.display = 'block';
        }
        // إغلاق النموذج المنبثق
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function confirmDelete(id, pa) {
            if (confirm('هل أنت متأكد أنك تريد حذف هذا السجل؟')) {
                // إذا تم التأكيد، قم بتوجيه المستخدم إلى الراوت الخاص بالحذف
                window.location.href = pa + id;
            }
        }
    </script>


@endsection
