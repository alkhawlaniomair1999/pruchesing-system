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
            <p>
                <a href="{{ route('settlement-discounts.index') }}" class="button_add" style="text-decoration: none; background: #059669; padding: 7px 14px; font-size: 13px;">
                    <i class="fa-solid fa-percent"></i> خصم سداد فاتورة
                </a>
            </p>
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
                    <input type="number" step="0.01" id="price" name="amount" required>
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
                    <input type="date" id="date" name="date" value="{{ old('date', now()->subDay()->toDateString()) }}" required>
                </div>
            </div>
            <div class="custom-form-group">
                <button type="submit">إضافة</button>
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
            @if(!empty($searched))
                <a href="{{ url()->current() }}" class="btn btn-secondary">
                    <i class="fa-solid fa-rotate-left"></i> إعادة تعيين
                </a>
            @endif
        </div>
    </form>

    @if($searched && $proc->isEmpty())
        <div class="alert alert-warning">لا توجد سجلات في الفترة المحددة.</div>
    @endif

    <input type="text" class="search-input" placeholder="بحث في السندات..." onkeyup="searchTable(this, 'pro-table')">
    <div class="tables-container">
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
                @php
                    $suppliersMap = collect($suppliers ?? [])->keyBy('id');
                    $accountsMap = collect($accounts ?? [])->keyBy('id');
                @endphp
                @foreach ($proc as $p)
                    <tr data-id="{{ $p->id }}"
                        data-details="{{ $p->details }}"
                        data-supplier-id="{{ $p->supplier }}"
                        data-amount="{{ number_format((float) $p->amount, 2, '.', '') }}"
                        data-account-id="{{ $p->account }}"
                        data-date="{{ $p->date }}">
                        <td>{{ $p->id }}</td>
                        <td>{{ $p->details }}</td>
                        <td>{{ $suppliersMap[$p->supplier]->supplier ?? '-' }}</td>
                        <td>{{ number_format((float) $p->amount, 2, '.', '') }}</td>
                        <td>{{ $accountsMap[$p->account]->account ?? '-' }}</td>
                        <td>{{ $p->date }}</td>
                        <td class="action-buttons">
                            <button type="button" class="edit-btn" onclick="openModal(this)">تعديل <i
                                    class="fa-solid fa-pen-to-square"></i></button>
                            <button type="button" class="delete-btn" onclick="confirmDelete({{ $p->id }},'/pay/destroy/')">حذف <i
                                    class="fa-solid fa-trash"></i></button>
                            <button type="button" class="btn btn-success"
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
    </div>
    <div class="pagination" id="pro-pagination"></div>


    <!-- HTML للنموذج المنبثق -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>تعديل البيانات</h2>
            <form id="editForm" action="{{ route('pay.updatePay') }}" method="POST">
                @csrf
                <div class="custom-form-fields">
                    <input type="hidden" id="editPayId" name="id">
                    <div class="custom-form-group full-width">
                        <label for="editDescription">التفصيل:</label>
                        <input type="text" id="editDescription" name="details" required>
                    </div>

                    <div class="custom-form-group half-width">
                        <label for="editSupplier">المورد :</label>
                        <select id="editSupplier" name="supplier" required>
                            @if (isset($suppliers))
                                @foreach ($suppliers as $s)
                                    <option value="{{ $s->id }}">{{ $s->supplier }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editAmount">المبلغ:</label>
                        <input type="number" step="0.01" id="editAmount" name="amount" required>
                    </div>

                    <div class="custom-form-group half-width">
                        <label for="editAccount">الحساب:</label>
                        <select id="editAccount" name="account" required>
                            @if (isset($accounts))
                                @php
                                    $branchesMap = collect($Branch ?? [])->keyBy('id');
                                @endphp
                                @foreach ($accounts as $d1)
                                    @php
                                        $branchName = $branchesMap[$d1->branch_id]->branch ?? null;
                                    @endphp
                                    <option value="{{ $d1->id }}">{{ $d1->account }}{{ $branchName ? ' (' . $branchName . ')' : '' }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editPayDate">التاريخ:</label>
                        <input type="date" id="editPayDate" name="date" required>
                    </div>
                </div>

                <div class="custom-form-group">
                    <button type="submit">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentRow;

        function openModal(button) {
            currentRow = button.closest('tr');
            if (!currentRow) return;

            document.getElementById('editPayId').value = currentRow.dataset.id || '';
            document.getElementById('editDescription').value = currentRow.dataset.details || '';
            setSelectValue('editSupplier', currentRow.dataset.supplierId || '');
            document.getElementById('editAmount').value = currentRow.dataset.amount || '';
            setSelectValue('editAccount', currentRow.dataset.accountId || '');
            document.getElementById('editPayDate').value = currentRow.dataset.date || '';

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
    </script>


@endsection
