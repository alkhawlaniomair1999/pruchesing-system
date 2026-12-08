@extends('include.app')
@section('title')
    الموظفين
@endsection

@section('page')
    الموظفين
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

    <!-- Employee Form using the custom form container -->
    <div class="custom-form-container">
        <div class="custom-form-header">
            <!-- Toggle button to show/hide the form -->
            <button type="button" id="toggleButton" onclick="toggleForm()">-</button>
            <h2 class="custom-form-title">تهيئة الموظفين</h2>
            <p></p>
        </div>
        <form id="detailsForm" action="{{ route('emps.store') }}" method="POST">
            @csrf
            <div class="custom-form-fields">
                <div class="custom-form-group half-width">
                    <label for="name_emp">اسم الموظف</label>
                    <input type="text" id="name_emp" name="name_emp" placeholder="اسم الموظف" required>
                </div>
                <div class="custom-form-group third-width">
                    <label for="branch">الفرع</label>
                    <input type="text" id="branch" name="branch" placeholder="الفرع" required>
                </div>
                <div class="custom-form-group third-width">
                    <label for="country">الجنسية</label>
                    <input type="text" id="country" name="country" placeholder="الجنسية" required>
                </div>
                <div class="custom-form-group third-width">
                    <label for="salary">الراتب</label>
                    <input type="number" step="0.01" id="salary" name="salary" placeholder="الراتب" required>
                </div>
                <div class="custom-form-group third-width">
                    <label for="date_hirring">تاريخ التوظيف</label>
                    <input type="date" id="date_hirring" name="date_hirring" value="{{ old('date_hirring', now()->subDay()->toDateString()) }}" placeholder="تاريخ التوظيف" required>
                </div>
                <div class="custom-form-group">
                    <button type="submit">تأكيد</button>
                </div>
            </div>
        </form>
    </div>

    <div class="section-header-strip">
        <h2 class="section-heading">جدول عرض بيانات الموظفين</h2>
        <div class="btn-toolbar" style="margin-bottom: 0;">
            <button type="button" class="print_btn" style="margin-bottom: 0;" onclick="window.location.href='{{ url('emps/print_report') }}'">
                طباعة <i class="fa-solid fa-print"></i>
            </button>
            <button type="button" class="print_btn" style="background-color: #0d9488; margin-bottom: 0;" onclick="window.location.href='{{ route('emp_vacations.index') }}'">
                إجازات الموظفين <i class="fa-solid fa-plane-departure"></i>
            </button>
            <button type="button" class="sBtn" onclick="confirmZeros('/emps/zeros')">تصفير الخصومات</button>
        </div>
    </div>
    <input type="text" class="search-input" placeholder="بحث في الموظفين..."
        onkeyup="searchTable(this, 'employee-table')">
    <div class="tables-container">
    <table id="employee-table">
        <thead>
            <tr>
                <th onclick="sortTable(0, 'employee-table')">رقم الموظف</th>
                <th onclick="sortTable(1, 'employee-table')">اسم الموظف</th>
                <th onclick="sortTable(2, 'employee-table')">الفرع</th>
                <th onclick="sortTable(3, 'employee-table')">الجنسية</th>
                <th onclick="sortTable(4, 'employee-table')">الراتب</th>
                <th onclick="sortTable(5, 'employee-table')">تاريخ التوظيف</th>
                <th>الاجراءات</th>
            </tr>
        </thead>
        <tbody>
            @if (isset($emps) && !empty($emps))
                @php
                    $dissesMap = collect($disses ?? [])->keyBy('emp_id');
                @endphp
                @foreach ($emps as $d)
                    @php
                        $dis = $dissesMap[$d->id] ?? null;
                    @endphp
                    <tr data-id="{{ $d->id }}"
                        data-name="{{ $d->name_emp }}"
                        data-branch="{{ $d->branch }}"
                        data-country="{{ $d->country }}"
                        data-salary="{{ number_format((float) $d->salary, 2, '.', '') }}"
                        data-date-hirring="{{ $d->date_hirring }}"
                        data-slf="{{ number_format((float) ($dis->slf ?? 0), 2, '.', '') }}"
                        data-absence="{{ number_format((float) ($dis->absence ?? 0), 2, '.', '') }}"
                        data-discount="{{ number_format((float) ($dis->discount ?? 0), 2, '.', '') }}"
                        data-bank="{{ number_format((float) ($dis->bank ?? 0), 2, '.', '') }}">
                        <td>{{ $d->id }}</td>
                        <td>{{ $d->name_emp }}</td>
                        <td>{{ $d->branch }}</td>
                        <td>{{ $d->country }}</td>
                        <td>{{ number_format((float) $d->salary, 2, '.', '') }}</td>
                        <td>{{ $d->date_hirring }}</td>
                        <td class="action-buttons">
                            <button type="button" class="edit-btn" onclick="openModal(this)">تعديل</button>
                            <button type="button" class="delete-btn"
                                onclick="confirmDelete({{ $d->id }},'/emps/destroy/')">حذف</button>
                            <button type="button" class="edit-btn" style="background-color:#d97706;" onclick="openModal2(this)">خصم</button>
                            <button type="button" class="btn btn-success"
                                onclick="window.location.href='{{ route('emps.print', $d->id) }}'">طباعة</button>
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="7" style="text-align:center;">لا توجد بيانات لعرضها</td>
                </tr>
            @endif
        </tbody>
    </table>
    </div>
    <div class="pagination" id="employee-pagination"></div>
    <!-- Modal for Editing Employee Data -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>تعديل بيانات الموظف</h2>
            <form id="editForm" action="{{ route('emps.update') }}" method="POST">
                @csrf
                <div class="custom-form-fields">
                    <input type="hidden" id="editEmpId" name="id">
                    <div class="custom-form-group full-width">
                        <label for="editNameEmp">اسم الموظف:</label>
                        <input type="text" id="editNameEmp" name="name_emp" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editBranch">الفرع:</label>
                        <input type="text" id="editBranch" name="branch" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editCountry">الجنسية:</label>
                        <input type="text" id="editCountry" name="country" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editSalary">الراتب:</label>
                        <input type="number" step="0.01" id="editSalary" name="salary" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editDateHirring">تاريخ التوظيف:</label>
                        <input type="date" id="editDateHirring" name="date_hirring" required>
                    </div>
                </div>
                <div class="custom-form-group">
                    <button type="submit">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
    <div id="editModal2" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal2()">&times;</span>
            <h2>إدارة خصومات وسلف الموظف</h2>
            <form id="editDiscountForm" action="{{ route('emps.dis') }}" method="POST">
                @csrf
                <div class="custom-form-fields">
                    <input type="hidden" id="disEmpId" name="id">
                    <div class="custom-form-group full-width">
                        <label for="disEmpName">اسم الموظف:</label>
                        <input type="text" id="disEmpName" name="name_emp" disabled>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editslf">سلفة:</label>
                        <input type="number" step="0.01" id="editslf" name="slf" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editabsence">غياب:</label>
                        <input type="number" step="0.01" id="editabsence" name="absence" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editdiscount">خصم:</label>
                        <input type="number" step="0.01" id="editdiscount" name="discount" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editbank">مسلم صرافة:</label>
                        <input type="number" step="0.01" id="editbank" name="bank" required>
                    </div>
                </div>
                <div class="custom-form-group">
                    <button type="submit">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        function openModal(button) {
            const currentRow = button.closest('tr');
            if (!currentRow) return;
            document.getElementById('editEmpId').value = currentRow.dataset.id || '';
            document.getElementById('editNameEmp').value = currentRow.dataset.name || '';
            document.getElementById('editBranch').value = currentRow.dataset.branch || '';
            document.getElementById('editCountry').value = currentRow.dataset.country || '';
            document.getElementById('editSalary').value = currentRow.dataset.salary || '';
            document.getElementById('editDateHirring').value = currentRow.dataset.dateHirring || '';
            document.getElementById('editModal').style.display = 'block';
        }

        function openModal2(button) {
            const currentRow = button.closest('tr');
            if (!currentRow) return;
            document.getElementById('disEmpId').value = currentRow.dataset.id || '';
            document.getElementById('disEmpName').value = currentRow.dataset.name || '';
            document.getElementById('editslf').value = currentRow.dataset.slf || '0.00';
            document.getElementById('editabsence').value = currentRow.dataset.absence || '0.00';
            document.getElementById('editdiscount').value = currentRow.dataset.discount || '0.00';
            document.getElementById('editbank').value = currentRow.dataset.bank || '0.00';
            document.getElementById('editModal2').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function closeModal2() {
            document.getElementById('editModal2').style.display = 'none';
        }

        function confirmDelete(id, urlBase) {
            if (confirm('هل أنت متأكد أنك تريد حذف هذا السجل؟')) {
                window.location.href = urlBase + id;
            }
        }

        function confirmZeros(urlBase) {
            if (confirm('هل أنت متأكد أنك تريد تصفير جميع الخصومات')) {
                window.location.href = urlBase;
            }
        }
    </script>
@endsection
