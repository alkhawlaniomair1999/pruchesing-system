@extends('include.app')
@section('title')
    عمليات الكاشيرات
@endsection

@section('page')
    عمليات الكاشيرات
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
            <h2 class="custom-form-title">نموذج إضافة عمليات كاشير</h2>
            <p></p>
        </div>
        <form id="detailsForm" action="{{ route('casher_proc.store') }}" method="POST">
            @csrf
            <div class="custom-form-fields">
                <div class="custom-form-group third-width">
                    <label for="casher">الكاشير:</label>
                    <select id="casher" name="casher" required>
                        @if (isset($casher))
                            @foreach ($casher as $ca)
                                @foreach ($branch as $b)
                                    @if ($b->id == $ca->branch_id)
                                        <option value="{{ $ca->id }}">{{ $ca->casher }} ({{ $b->branch }})
                                        </option>
                                    @endif
                                @endforeach
                            @endforeach
                        @endif
                    </select>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="total">الاجمالي:</label>
                    <input type="number" step="0.01" id="total" name="total" required>
                </div>

                <div class="custom-form-group fourth-width">
                    <label for="cash">الكاش:</label>
                    <input type="number" step="0.01" id="cash" name="cash" required>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="box_account_id">الصندوق:</label>
                    <select id="box_account_id" name="box_account_id" required>
                        @if (isset($boxes))
                            @foreach ($boxes as $box)
                                <option value="{{ $box->id }}" data-branch-id="{{ $box->branch_id }}">
                                    {{ $box->account }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="bank">البنك:</label>
                    <input type="number" step="0.01" id="bank" name="bank" required>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="out">المصروفات :</label>
                    <input type="number" step="0.01" id="out" name="out" required>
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

    @if($searched && $casher_proc->isEmpty())
        <div class="alert alert-warning">لا توجد سجلات في الفترة المحددة.</div>
    @endif

    <input type="text" class="search-input" placeholder="بحث في بيانات الكواشير..."
        onkeyup="searchTable(this, 'categories-table')">
    <div class="tables-container">
    <table id="categories-table">
        <thead>
            <tr>
                <th onclick="sortTable(0, 'categories-table')">الرقم</th>
                <th onclick="sortTable(1, 'categories-table')">الكاشير</th>
                <th onclick="sortTable(2, 'categories-table')">الفرع</th>
                <th onclick="sortTable(3, 'categories-table')">الإجمالي</th>
                <th onclick="sortTable(4, 'categories-table')">البنك</th>
                <th onclick="sortTable(5, 'categories-table')">الكاش</th>
                <th onclick="sortTable(6, 'categories-table')">الصندوق</th>
                <th onclick="sortTable(7, 'categories-table')">المصروفات</th>
                <th onclick="sortTable(8, 'categories-table')">عجز/زياده</th>
                <th onclick="sortTable(9, 'categories-table')">التاريخ</th>
                <th>العمليات</th>
            </tr>
        </thead>
        <tbody>
            @if($searched)
                @php
                    $cashersMap = collect($casher ?? [])->keyBy('id');
                    $branchesMap = collect($branch ?? [])->keyBy('id');
                @endphp
                @foreach ($casher_proc as $d)
                    @php
                        $casherObj = $cashersMap[$d->casher_id] ?? null;
                        $branchObj = $casherObj ? ($branchesMap[$casherObj->branch_id] ?? null) : null;
                    @endphp
                    <tr data-id="{{ $d->id }}"
                        data-casher-id="{{ $d->casher_id }}"
                        data-total="{{ number_format((float) $d->total, 2, '.', '') }}"
                        data-bank="{{ number_format((float) $d->bank, 2, '.', '') }}"
                        data-cash="{{ number_format((float) $d->cash, 2, '.', '') }}"
                        data-box-id="{{ $d->box_account_id ?? '' }}"
                        data-out="{{ number_format((float) $d->out, 2, '.', '') }}"
                        data-date="{{ $d->date }}">
                        <td>{{ $d->id }}</td>
                        <td>{{ $casherObj->casher ?? '-' }}</td>
                        <td>{{ $branchObj->branch ?? '-' }}</td>
                        <td>{{ number_format((float) $d->total, 2, '.', '') }}</td>
                        <td>{{ number_format((float) $d->bank, 2, '.', '') }}</td>
                        <td>{{ number_format((float) $d->cash, 2, '.', '') }}</td>
                        <td>{{ $d->boxAccount->account ?? '-' }}</td>
                        <td>{{ number_format((float) $d->out, 2, '.', '') }}</td>
                        <td>{{ number_format((float) $d->plus, 2, '.', '') }}</td>
                        <td>{{ $d->date }}</td>
                        <td class="action-buttons">
                            <button type="button" class="edit-btn" onclick="openModal(this)">تعديل <i
                                    class="fa-solid fa-pen-to-square"></i></button>
                            <button type="button" class="delete-btn" onclick="confirmDelete({{ $d->id }})">حذف <i
                                    class="fa-solid fa-trash"></i></button>
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="11" style="text-align:center; padding:30px; color:#888;">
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
            <form id="editForm" action="{{ route('casher_proc.update') }}" method="POST">
                @csrf
                <div class="custom-form-fields">
                    <input type="hidden" id="editCasherProcId" name="id">
                    <div class="custom-form-group half-width">
                        <label for="editCasher">الكاشير:</label>
                        <select id="editCasher" name="casher_id" required>
                            @if (isset($casher))
                                @foreach ($casher as $ca)
                                    @foreach ($branch as $b)
                                        @if ($b->id == $ca->branch_id)
                                            <option value="{{ $ca->id }}">{{ $ca->casher }} ({{ $b->branch }})</option>
                                        @endif
                                    @endforeach
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editTotal">الاجمالي:</label>
                        <input type="number" step="0.01" id="editTotal" name="total" required>
                    </div>

                    <div class="custom-form-group half-width">
                        <label for="editCash"> الكاش:</label>
                        <input type="number" step="0.01" id="editCash" name="cash" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editBoxAccount">الصندوق:</label>
                        <select id="editBoxAccount" name="box_account_id" required>
                            @if (isset($boxes))
                                @foreach ($boxes as $box)
                                    <option value="{{ $box->id }}">{{ $box->account }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editBank"> البنك:</label>
                        <input type="number" step="0.01" id="editBank" name="bank" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="editOut"> المصروفات:</label>
                        <input type="number" step="0.01" id="editOut" name="out" required>
                    </div>
                    <div class="custom-form-group full-width">
                        <label for="editDate">التاريخ:</label>
                        <input type="date" id="editDate" name="date" required>
                    </div>
                </div>
                <div class="custom-form-group">
                    <button type="submit">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>

    <!-- JavaScript لفتح وإغلاق النموذج المنبثق -->
    <script>
        let currentRow; // متغير لتخزين الصف الحالي الذي يتم تعديله

        // اختيار الصندوق تلقائياً حسب اسم الكاشير عند تغييره
        function syncBoxByCasher(casherSelectId, boxSelectId) {
            const casherSelect = document.getElementById(casherSelectId);
            const boxSelect = document.getElementById(boxSelectId);
            if (!casherSelect || !boxSelect || casherSelect.selectedIndex < 0) return;

            const casherText = casherSelect.options[casherSelect.selectedIndex].text;
            for (let i = 0; i < boxSelect.options.length; i++) {
                const boxText = boxSelect.options[i].text;
                if (casherText.includes('عمران') && boxText.includes('عمران')) {
                    boxSelect.selectedIndex = i;
                    return;
                }
                if ((casherText.includes('بسام') || casherText.includes('احمد') || casherText.includes('أحمد')) && boxText.includes('بسام')) {
                    boxSelect.selectedIndex = i;
                    return;
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const casherSelect = document.getElementById('casher');
            if (casherSelect) {
                syncBoxByCasher('casher', 'box_account_id');
                casherSelect.addEventListener('change', function() {
                    syncBoxByCasher('casher', 'box_account_id');
                });
            }
        });

        // فتح النموذج المنبثق وتعبئة البيانات الحالية
        function openModal(button) {
            currentRow = button.closest('tr');
            if (!currentRow) return;

            document.getElementById('editCasherProcId').value = currentRow.dataset.id || '';
            setSelectValue('editCasher', currentRow.dataset.casherId || '');
            document.getElementById('editTotal').value = currentRow.dataset.total || '';
            document.getElementById('editBank').value = currentRow.dataset.bank || '';
            document.getElementById('editCash').value = currentRow.dataset.cash || '';

            if (currentRow.dataset.boxId) {
                setSelectValue('editBoxAccount', currentRow.dataset.boxId);
            } else {
                syncBoxByCasher('editCasher', 'editBoxAccount');
            }

            document.getElementById('editOut').value = currentRow.dataset.out || '';
            document.getElementById('editDate').value = currentRow.dataset.date || '';

            document.getElementById('editModal').style.display = 'block';
        }

        // إغلاق النموذج المنبثق
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function confirmDelete(id) {
            if (confirm('هل أنت متأكد أنك تريد حذف هذا السجل؟')) {
                // إذا تم التأكيد، قم بتوجيه المستخدم إلى الراوت الخاص بالحذف
                window.location.href = '/casher_proc/destroy/' + id;
            }
        }
    </script>
@endsection
