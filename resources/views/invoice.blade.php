@extends('include.app')
@section('title')
    فاتورة ضريبية
@endsection

@section('page')
    فاتورة ضريبية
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
            <h2 class="custom-form-title"> إضافة فاتورة ضريبية </h2>
            <p></p>
        </div>
        <form id="detailsForm" action="{{ route('invoices.store') }}" method="POST">
            @csrf
            <div class="custom-form-fields">
                <div class="custom-form-group third-width">
                    <label for="customer_name">اسم العميل:</label>
                    <input type="text" id="customer_name" name="customer_name" required>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="tax_id">الرقم الضريبي:</label>
                    <input type="number" id="tax_id" name="tax_id" required>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="address">العنوان:</label>
                    <input type="text" id="address" name="address">
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="phone_number">رقم الجوال:</label>
                    <input type="number" id="phone_number" name="phone_number">
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="invoice_date">تاريخ الفاتورة:</label>
                    <input type="date" id="invoice_date" name="invoice_date" value="{{ old('invoice_date', now()->subDay()->toDateString()) }}" required>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="supply_date">تاريخ التوريد:</label>
                    <input type="date" id="supply_date" name="supply_date" value="{{ old('supply_date', now()->subDay()->toDateString()) }}">
                </div>
            </div>
            <div class="custom-form-group">
                <button type="submit">إضافة</button>
            </div>
        </form>
    </div>
    <h2 class="section-heading">جدول عرض البيانات</h2>
    <input type="text" class="search-input" placeholder="بحث في الفواتير الضريبية..."
        onkeyup="searchTable(this, 'invoice-table')">
    <div class="tables-container">
    <table id="invoice-table">
        <thead>
            <tr>
                <th onclick="sortTable(0, 'invoice-table')">الرقم</th>
                <th onclick="sortTable(1, 'invoice-table')">اسم العميل</th>
                <th onclick="sortTable(2, 'invoice-table')">الرقم الضريبي</th>
                <th onclick="sortTable(3, 'invoice-table')"> العنوان</th>
                <th onclick="sortTable(4, 'invoice-table')">رقم الهاتف</th>
                <th onclick="sortTable(5, 'invoice-table')">تاريخ الفاتورة</th>
                <th onclick="sortTable(6, 'invoice-table')"> تاريخ التوريد </th>
                <th onclick="sortTable(7, 'invoice-table')">الإجراءات</th>
            </tr>
        </thead>
        <tbody>
            @if (isset($invoices))
                @foreach ($invoices as $invoice)
                    <tr data-id="{{ $invoice->id }}"
                        data-customer-name="{{ $invoice->customer_name }}"
                        data-tax-id="{{ $invoice->tax_id }}"
                        data-address="{{ $invoice->address }}"
                        data-phone-number="{{ $invoice->phone_number }}"
                        data-invoice-date="{{ $invoice->invoice_date }}"
                        data-supply-date="{{ $invoice->supply_date }}">
                        <td>{{ $invoice->id }}</td>
                        <td>{{ $invoice->customer_name }}</td>
                        <td>{{ $invoice->tax_id }}</td>
                        <td>{{ $invoice->address }}</td>
                        <td>{{ $invoice->phone_number }}</td>
                        <td>{{ $invoice->invoice_date }}</td>
                        <td>{{ $invoice->supply_date }}</td>
                        <td class="action-buttons">
                            <button type="button" class="edit-btn" onclick="openModal(this)">تعديل <i
                                    class="fa-solid fa-pen-to-square"></i></button>
                            <button type="button" class="delete-btn"
                                onclick="confirmDelete({{ $invoice->id }},'/invoices/destroy/')">حذف <i
                                    class="fa-solid fa-trash"></i></button>
                            <button type="button" class="btn btn-success"
                                onclick="window.location.href='/invoices/print/{{ $invoice->id }}'">
                                طباعة <i class="fa-solid fa-print"></i>
                            </button>
                            <button type="button" class="btn btn-primary"
                                onclick="window.location.href='/invoices/show/{{ $invoice->id }}'">
                                تفاصيل <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            @endif
        </tbody>
    </table>
    </div>

    <!-- HTML للنموذج المنبثق -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>تعديل البيانات</h2>
            <form id="editForm" action="{{ route('invoices.update') }}" method="POST">
                @csrf
                <div class="custom-form-fields">
                    <input type="hidden" id="edit_invoice_id" name="id">
                    <div class="custom-form-group half-width">
                        <label for="edit_customer_name">اسم العميل:</label>
                        <input type="text" id="edit_customer_name" name="customer_name" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="edit_tax_id">الرقم الضريبي:</label>
                        <input type="number" id="edit_tax_id" name="tax_id" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="edit_address">العنوان:</label>
                        <input type="text" id="edit_address" name="address">
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="edit_phone_number">رقم الجوال:</label>
                        <input type="number" id="edit_phone_number" name="phone_number">
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="edit_invoice_date">تاريخ الفاتورة:</label>
                        <input type="date" id="edit_invoice_date" name="invoice_date" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="edit_supply_date">تاريخ التوريد:</label>
                        <input type="date" id="edit_supply_date" name="supply_date">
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
            document.getElementById('edit_invoice_id').value = currentRow.dataset.id || '';
            document.getElementById('edit_customer_name').value = currentRow.dataset.customerName || '';
            document.getElementById('edit_tax_id').value = currentRow.dataset.taxId || '';
            document.getElementById('edit_address').value = currentRow.dataset.address || '';
            document.getElementById('edit_phone_number').value = currentRow.dataset.phoneNumber || '';
            document.getElementById('edit_invoice_date').value = currentRow.dataset.invoiceDate || '';
            document.getElementById('edit_supply_date').value = currentRow.dataset.supplyDate || '';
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
