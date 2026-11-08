@extends('include.app')
@section('title')
    تحويل بين الحسابات
@endsection

@section('page')
    تحويل بين الحسابات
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
        <div class="alert alert-danger" id="error-alert">
            <ul style="margin: 0; padding-right: 20px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="custom-form-container">
        <div class="custom-form-header">
            <button type="button" id="toggleButton" onclick="toggleForm()">-</button>
            <h2 class="custom-form-title">تحويل رصيد بين الحسابات</h2>
            <p></p>
        </div>

        <form id="detailsForm" action="{{ route('account_transfer.store') }}" method="POST">
            @csrf
            <div class="custom-form-fields">
                <div class="custom-form-group third-width">
                    <label for="from_account_id">من حساب (المحوَّل منه):</label>
                    <select id="from_account_id" name="from_account_id" required onchange="updateAccountBalance('from')">
                        <option value="">-- اختر الحساب المحوَّل منه --</option>
                        @foreach ($allAccounts as $acc)
                            <option value="{{ $acc->id }}" data-balance="{{ $acc->balance }}"
                                {{ old('from_account_id') == $acc->id ? 'selected' : '' }}>
                                {{ $acc->account }} (الرصيد: {{ number_format($acc->balance, 2) }})
                            </option>
                        @endforeach
                    </select>
                    <small id="from_balance_info" style="color: #0056b3; font-weight: bold; display: block; margin-top: 4px;"></small>
                </div>

                <div class="custom-form-group third-width">
                    <label for="to_account_id">إلى حساب (المحوَّل إليه):</label>
                    <select id="to_account_id" name="to_account_id" required onchange="updateAccountBalance('to')">
                        <option value="">-- اختر الحساب المحوَّل إليه --</option>
                        @foreach ($allAccounts as $acc)
                            <option value="{{ $acc->id }}" data-balance="{{ $acc->balance }}"
                                {{ old('to_account_id') == $acc->id ? 'selected' : '' }}>
                                {{ $acc->account }} (الرصيد: {{ number_format($acc->balance, 2) }})
                            </option>
                        @endforeach
                    </select>
                    <small id="to_balance_info" style="color: #28a745; font-weight: bold; display: block; margin-top: 4px;"></small>
                </div>

                <div class="custom-form-group third-width">
                    <label for="amount">المبلغ المحوَّل:</label>
                    <input type="number" step="0.01" min="0.01" id="amount" name="amount" value="{{ old('amount') }}" required placeholder="0.00">
                </div>

                <div class="custom-form-group third-width">
                    <label for="date">التاريخ:</label>
                    <input type="date" id="date" name="date" value="{{ old('date', date('Y-m-d')) }}" required>
                </div>

                <div class="custom-form-group half-width" style="flex: 1;">
                    <label for="notes">البيان / ملاحظات:</label>
                    <input type="text" id="notes" name="notes" value="{{ old('notes') }}" placeholder="بيان عملية التحويل (اختياري)">
                </div>
            </div>

            <div class="custom-form-group">
                <button type="submit">تنفيذ التحويل <i class="fa-solid fa-right-left"></i></button>
            </div>
        </form>
    </div>

    <h2>سجل التحويلات بين الحسابات</h2>

    <form method="GET" action="{{ route('account_transfer.index') }}" style="display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap; margin-bottom:16px;">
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
            <a href="{{ route('account_transfer.index') }}" class="btn btn-secondary" style="padding:8px 16px; border-radius:6px; text-decoration:none;">
                <i class="fa-solid fa-rotate-left"></i> إعادة تعيين
            </a>
        @endif
    </form>

    <input type="text" class="search-input" placeholder="بحث في التحويلات..." onkeyup="searchTable(this, 'transfers-table')">
    <table id="transfers-table">
        <thead>
            <tr>
                <th onclick="sortTable(0, 'transfers-table')">رقم التحويل</th>
                <th onclick="sortTable(1, 'transfers-table')">من حساب</th>
                <th onclick="sortTable(2, 'transfers-table')">إلى حساب</th>
                <th onclick="sortTable(3, 'transfers-table')">المبلغ</th>
                <th onclick="sortTable(4, 'transfers-table')">التاريخ</th>
                <th onclick="sortTable(5, 'transfers-table')">البيان</th>
                <th>الإجراءات</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transfers as $trf)
                <tr>
                    <td>{{ $trf->transfer_number }}</td>
                    <td>{{ $trf->fromAccount->account ?? '-' }}</td>
                    <td>{{ $trf->toAccount->account ?? '-' }}</td>
                    <td>{{ number_format($trf->amount, 2) }}</td>
                    <td>{{ $trf->date }}</td>
                    <td>{{ $trf->notes ?: '-' }}</td>
                    <td class="action-buttons">
                        <button class="delete-btn" onclick="confirmDeleteTransfer({{ $trf->id }})">
                            حذف وعكس العملية <i class="fa-solid fa-trash"></i>
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align:center; padding:20px; color:#888;">
                        لا توجد عمليات تحويل مسجلة.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        function updateAccountBalance(type) {
            const select = document.getElementById(type + '_account_id');
            const info = document.getElementById(type + '_balance_info');
            if (!select || !info) return;
            const selectedOption = select.options[select.selectedIndex];
            if (selectedOption && selectedOption.value) {
                const bal = parseFloat(selectedOption.getAttribute('data-balance') || 0).toFixed(2);
                info.innerText = 'الرصيد المتاح حالياً: ' + bal;
            } else {
                info.innerText = '';
            }
        }

        function confirmDeleteTransfer(id) {
            if (confirm('هل أنت متأكد من حذف هذا التحويل؟ سيتم عكس أثر العملية وإرجاع الرصيد للحساب المحوَّل منه.')) {
                window.location.href = '{{ url("/account-transfers/destroy") }}/' + id;
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateAccountBalance('from');
            updateAccountBalance('to');
        });
    </script>
@endsection
