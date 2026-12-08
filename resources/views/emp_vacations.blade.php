@extends('include.app')
@section('title')
    إجازات الموظفين
@endsection

@section('page')
    إجازات الموظفين
@endsection

@section('main')
    <style>
        .vacation-print-header {
            display: none;
        }

        .status-badge-eligible {
            display: inline-block;
            background-color: #dcfce7;
            color: #166534;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
        }

        .status-badge-pending {
            display: inline-block;
            background-color: #fef3c7;
            color: #92400e;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
        }

        .section-header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin: 22px 0 12px;
        }

        .section-header-bar h2 {
            margin: 0;
            color: #1e3a8a;
            font-size: 19px;
        }

        @media print {
            .no-print,
            .custom-form-container,
            .search-input,
            .pagination,
            .action-buttons,
            .no-print-col,
            .history-section,
            #editModal,
            .alert {
                display: none !important;
            }

            .vacation-print-header {
                display: block !important;
                margin-bottom: 15px;
            }

            .printable-vacations {
                width: 100%;
                padding: 10px;
                background: #fff;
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

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul style="margin: 0; padding-right: 20px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- نموذج تسجيل إجازة / تاريخ عودة موظف -->
    <div class="custom-form-container no-print">
        <div class="custom-form-header">
            <button type="button" id="toggleButton" onclick="toggleForm()">-</button>
            <h2 class="custom-form-title">تسجيل تاريخ عودة موظف من الإجازة</h2>
            <p></p>
        </div>
        <form id="detailsForm" action="{{ route('emp_vacations.store') }}" method="POST">
            @csrf
            <div class="custom-form-fields">
                <div class="custom-form-group half-width">
                    <label for="emp_id">اسم الموظف:</label>
                    <select id="emp_id" name="emp_id" required>
                        <option value="">-- اختر الموظف --</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" {{ old('emp_id') == $emp->id ? 'selected' : '' }}>
                                {{ $emp->name_emp }} @if ($emp->branch) ({{ $emp->branch }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="custom-form-group half-width">
                    <label for="return_date">تاريخ عودة الموظف:</label>
                    <input type="date" id="return_date" name="return_date" value="{{ old('return_date', now()->subDay()->toDateString()) }}" required>
                </div>
            </div>

            <div class="custom-form-group">
                <button type="submit">
                    <i class="fa-solid fa-floppy-disk"></i> حفظ تاريخ العودة
                </button>
            </div>
        </form>
    </div>

    <!-- جدول مستحقات إجازات الموظفين -->
    <div class="printable-vacations">
        <div class="vacation-print-header">
            @include('components.report-header')
            <h2 style="text-align: center; margin: 10px 0;">كشف مستحقات إجازات الموظفين حتى تاريخ {{ date('Y-m-d') }}</h2>
        </div>

        <div class="section-header-bar no-print">
            <h2><i class="fa-solid fa-calendar-check"></i> جدول مستحقات إجازات الموظفين</h2>
            <div class="btn-toolbar" style="margin-bottom: 0;">
                <button type="button" class="print_btn btn-print-action" style="margin-bottom: 0;" onclick="window.print()">
                    <i class="fa-solid fa-print"></i> طباعة
                </button>
                <button type="button" class="print_btn btn-excel-action" style="margin-bottom: 0;"
                    onclick="exportTableToExcel('vacations-summary-table', 'إجازات_الموظفين_{{ date('Y-m-d') }}')">
                    <i class="fa-solid fa-file-excel"></i> تصدير إكسل
                </button>
                <button type="button" class="print_btn btn-back-action" style="margin-bottom: 0;"
                    onclick="window.location.href='{{ route('emps.index') }}'">
                    <i class="fa-solid fa-users"></i> صفحة الموظفين
                </button>
            </div>
        </div>

        <input type="text" class="search-input no-print" placeholder="بحث في إجازات الموظفين..."
            onkeyup="searchTable(this, 'vacations-summary-table')">

        <table id="vacations-summary-table">
            <thead>
                <tr>
                    <th onclick="sortTable(0, 'vacations-summary-table')">الرقم</th>
                    <th onclick="sortTable(1, 'vacations-summary-table')">اسم الموظف</th>
                    <th onclick="sortTable(2, 'vacations-summary-table')">تاريخ التوظيف</th>
                    <th onclick="sortTable(3, 'vacations-summary-table')">تاريخ آخر عودة / إجازة</th>
                    <th onclick="sortTable(4, 'vacations-summary-table')">عدد الأيام المستحقة</th>
                    <th onclick="sortTable(5, 'vacations-summary-table')">المبلغ المستحق</th>
                    <th class="no-print-col no-export">الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vacationSummaries as $row)
                    <tr>
                        <td>{{ $row['id'] }}</td>
                        <td style="font-weight: 700;">{{ $row['name_emp'] }}</td>
                        <td>{{ $row['hire_date'] ?? '-' }}</td>
                        <td>
                            @if ($row['last_return_date'])
                                {{ $row['last_return_date'] }}
                            @else
                                <span style="color: #64748b;">لم يأخذ إجازة</span>
                            @endif
                        </td>
                        <td>
                            <span style="font-weight: 700;">{{ number_format((float) $row['entitled_days'], 2, '.', '') }}</span>
                            @if (! $row['completed_first_year'])
                                <span class="status-badge-pending">لم يكمل سنة</span>
                            @endif
                        </td>
                        <td style="font-weight: 700; color: #15803d;">
                            {{ number_format((float) $row['entitled_amount'], 2, '.', '') }}
                        </td>
                        <td class="action-buttons no-print-col no-export">
                            <button type="button" class="edit-btn" style="background-color: #2563eb;"
                                onclick="selectEmployeeForVacation({{ $row['id'] }})">
                                تسجيل عودة <i class="fa-solid fa-calendar-plus"></i>
                            </button>
                            @if ($row['last_vacation_id'])
                                <button type="button" class="edit-btn"
                                    onclick="openEditVacationModal({{ $row['last_vacation_id'] }}, {{ $row['id'] }}, '{{ $row['last_return_date'] }}')">
                                    تعديل <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button type="button" class="delete-btn"
                                    onclick="confirmDeleteVacation({{ $row['last_vacation_id'] }})">
                                    حذف <i class="fa-solid fa-trash"></i>
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 25px; color: #64748b;">
                            لا يوجد موظفون مسجلون حالياً.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4" style="text-align: right;">الإجمالي الكلي:</th>
                    <th>{{ number_format((float) $totalEntitledDays, 2, '.', '') }}</th>
                    <th>{{ number_format((float) $totalEntitledAmount, 2, '.', '') }}</th>
                    <th class="no-print-col no-export"></th>
                </tr>
            </tfoot>
        </table>
        <div class="pagination no-print" id="vacations-summary-pagination"></div>
    </div>

    <!-- سجل تواريخ العودة المسجلة -->
    <div class="history-section no-print" style="margin-top: 28px;">
        <div class="section-header-bar">
            <h2><i class="fa-solid fa-clock-rotate-left"></i> سجل الإجازات وتواريخ العودة المسجلة</h2>
        </div>

        <input type="text" class="search-input" placeholder="بحث في سجل الإجازات..."
            onkeyup="searchTable(this, 'vacations-history-table')">

        <table id="vacations-history-table">
            <thead>
                <tr>
                    <th onclick="sortTable(0, 'vacations-history-table')">الرقم</th>
                    <th onclick="sortTable(1, 'vacations-history-table')">اسم الموظف</th>
                    <th onclick="sortTable(2, 'vacations-history-table')">تاريخ العودة</th>
                    <th onclick="sortTable(3, 'vacations-history-table')">تاريخ التسجيل</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vacationRecords as $vac)
                    <tr>
                        <td>{{ $vac->id }}</td>
                        <td>{{ $vac->employee->name_emp ?? '-' }}</td>
                        <td>{{ $vac->return_date ? $vac->return_date->format('Y-m-d') : '-' }}</td>
                        <td>{{ $vac->created_at ? $vac->created_at->format('Y-m-d') : '-' }}</td>
                        <td class="action-buttons">
                            <button type="button" class="edit-btn"
                                onclick="openEditVacationModal({{ $vac->id }}, {{ $vac->emp_id }}, '{{ $vac->return_date ? $vac->return_date->format('Y-m-d') : '' }}')">
                                تعديل <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="delete-btn"
                                onclick="confirmDeleteVacation({{ $vac->id }})">
                                حذف <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 20px; color: #64748b;">
                            لا توجد إجازات مسجلة حتى الآن.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="pagination" id="vacations-history-pagination"></div>
    </div>

    <!-- نافذة تعديل سجل الإجازة -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditVacationModal()">&times;</span>
            <h2>تعديل تاريخ عودة الموظف</h2>
            <form id="editVacationForm" action="{{ route('emp_vacations.update') }}" method="POST">
                @csrf
                <input type="hidden" id="edit_vacation_id" name="id">
                <div class="custom-form-fields">
                    <div class="custom-form-group full-width">
                        <label for="edit_emp_id">اسم الموظف:</label>
                        <select id="edit_emp_id" name="emp_id" required>
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->id }}">
                                    {{ $emp->name_emp }} @if ($emp->branch) ({{ $emp->branch }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="custom-form-group full-width">
                        <label for="edit_return_date">تاريخ العودة:</label>
                        <input type="date" id="edit_return_date" name="return_date" required>
                    </div>
                </div>
                <div class="custom-form-group">
                    <button type="submit">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function selectEmployeeForVacation(empId) {
            const select = document.getElementById('emp_id');
            if (select) {
                select.value = String(empId);
            }
            const form = document.getElementById('detailsForm');
            const toggleBtn = document.getElementById('toggleButton');
            if (form && form.style.display === 'none') {
                form.style.display = 'block';
                if (toggleBtn) toggleBtn.textContent = '-';
            }
            const returnDateInput = document.getElementById('return_date');
            if (returnDateInput) {
                returnDateInput.focus();
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function openEditVacationModal(id, empId, returnDate) {
            document.getElementById('edit_vacation_id').value = id;
            const empSelect = document.getElementById('edit_emp_id');
            if (empSelect) {
                empSelect.value = String(empId);
            }
            document.getElementById('edit_return_date').value = returnDate;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditVacationModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function confirmDeleteVacation(id) {
            if (confirm('هل أنت متأكد أنك تريد حذف سجل الإجازة هذا؟')) {
                window.location.href = '{{ url('/emp-vacations/destroy') }}/' + id;
            }
        }

        window.addEventListener('click', function(event) {
            const modal = document.getElementById('editModal');
            if (event.target === modal) {
                closeEditVacationModal();
            }
        });
    </script>
@endsection
