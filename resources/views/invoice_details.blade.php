@extends('include.app')
@section('title')
    تفاصيل فاتورة ضريبية
@endsection

@section('page')
    تفاصيل فاتورة ضريبية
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
            <h2 class="custom-form-title"> إضافة تفاصيل فاتورة ضريبية رقم: {{ $invoice->id }}</h2>
            <p>اسم العميل: {{ $invoice->customer_name }}</p>
        </div>
        <form id="detailsForm" action="{{ route('invoices.details') }}" method="POST">
            @csrf
            <div class="custom-form-fields">
                <input type="text" id="invoice_id" name="invoice_id" value="{{ $invoice->id }}" style="display: none;">
                <div class="custom-form-group third-width">
                    <label for="product_name">اسم الصنف:</label>
                    <input type="text" id="product_name" name="product_name" required>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="product_code">كود الصنف:</label>
                    <input type="number" id="product_code" name="product_code">
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="price">سعر الصنف:</label>
                    <input type="number" step="0.01" id="price" name="price" required>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="quantity">الكمية:</label>
                    <input type="number" step="0.01" id="quantity" name="quantity" required>
                </div>
                <div class="custom-form-group fourth-width">
                    <label for="discount"> الخصم:</label>
                    <input type="number" step="0.01" id="discount" name="discount">
                </div>
                <div class="custom-form-group third-width">
                    <label for="tax"> الضريبة:</label>
                    <select id="tax" name="tax" required>
                        <option value="نعم">نعم</option>
                        <option value="لا">لا</option>
                    </select>
                </div>
            </div>
            <div class="custom-form-group">
                <button type="submit">إضافة</button>
            </div>
        </form>
    </div>
    <div class="section-header-strip">
        <h2 class="section-heading">جدول عرض بيانات الفاتورة الضريبة رقم: {{ $invoice->id }}</h2>
        <button type="button" class="print_btn" style="margin-bottom: 0;" onclick="window.location.href='/invoices/print/{{ $invoice->id }}'">
            طباعة <i class="fa-solid fa-print"></i>
        </button>
    </div>
    <input type="text" class="search-input" placeholder="بحث في الفواتير الضريبية..."
        onkeyup="searchTable(this, 'invoice-table')">
    <div class="tables-container">
    <table id="invoice-table">
        <thead>
            <tr>
                <th onclick="sortTable(0, 'invoice-table')">الرقم</th>
                <th onclick="sortTable(1, 'invoice-table')">رمز الصنف</th>
                <th onclick="sortTable(2, 'invoice-table')">اسم الصنف</th>
                <th onclick="sortTable(3, 'invoice-table')"> الكمية</th>
                <th onclick="sortTable(4, 'invoice-table')"> السعر</th>
                <th onclick="sortTable(5, 'invoice-table')"> الخصم</th>
                <th onclick="sortTable(6, 'invoice-table')">السعر الاجمالي </th>
                <th onclick="sortTable(7, 'invoice-table')">الضريبة %</th>
                <th onclick="sortTable(8, 'invoice-table')">قيمة الضريبة </th>
                <th onclick="sortTable(9, 'invoice-table')"> الصافي </th>
                <th>الإجراءات</th>
            </tr>
        </thead>
        <tbody>
            @if (isset($invoice_details))
                @foreach ($invoice_details as $invoice_detail)
                    <tr data-id="{{ $invoice_detail->id }}"
                        data-product-code="{{ $invoice_detail->product_code }}"
                        data-product-name="{{ $invoice_detail->product_name }}"
                        data-quantity="{{ number_format((float) $invoice_detail->quantity, 2, '.', '') }}"
                        data-price="{{ number_format((float) $invoice_detail->price, 2, '.', '') }}"
                        data-discount="{{ number_format((float) $invoice_detail->discount, 2, '.', '') }}"
                        data-tax="{{ $invoice_detail->tax }}">
                        <td>{{ $invoice_detail->id }}</td>
                        <td>{{ $invoice_detail->product_code }}</td>
                        <td>{{ $invoice_detail->product_name }}</td>
                        <td>{{ number_format((float) $invoice_detail->quantity, 2, '.', '') }}</td>
                        <td>{{ number_format((float) $invoice_detail->price, 2, '.', '') }}</td>
                        <td>{{ number_format((float) $invoice_detail->discount, 2, '.', '') }}</td>
                        <td>{{ number_format((float) ($invoice_detail->price * $invoice_detail->quantity - $invoice_detail->discount), 2, '.', '') }}</td>
                        <td>{{ $invoice_detail->tax }}</td>
                        <td>{{ number_format((float) ($invoice_detail->tax == 'نعم' ? ($invoice_detail->price * $invoice_detail->quantity - $invoice_detail->discount) * 0.15 : 0), 2, '.', '') }}</td>
                        <td>{{ number_format((float) ($invoice_detail->tax == 'نعم' ? $invoice_detail->price * $invoice_detail->quantity - $invoice_detail->discount + ($invoice_detail->price * $invoice_detail->quantity - $invoice_detail->discount) * 0.15 : $invoice_detail->price * $invoice_detail->quantity - $invoice_detail->discount), 2, '.', '') }}</td>
                        <td class="action-buttons">
                            <button type="button" class="edit-btn" onclick="openModal(this)">تعديل <i
                                    class="fa-solid fa-pen-to-square"></i></button>
                            <button type="button" class="delete-btn"
                                onclick="confirmDelete({{ $invoice_detail->id }},'/invoices/destroy_detail/')">حذف <i
                                    class="fa-solid fa-trash"></i></button>
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="11">لا توجد بيانات لعرضها</td>
                </tr>
            @endif
        </tbody>
    </table>
    </div>

    <!-- HTML للنموذج المنبثق -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>تعديل البيانات</h2>
            <form id="editForm" action="{{ route('invoices.update_detail') }}" method="POST">
                @csrf
                <div class="custom-form-fields">
                    <input type="hidden" id="edit_invoice_id" name="invoice_id" value="{{ $invoice->id }}">
                    <input type="hidden" id="edit_detail_id" name="id">
                    <div class="custom-form-group half-width">
                        <label for="edit_product_name">اسم الصنف:</label>
                        <input type="text" id="edit_product_name" name="product_name" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="edit_product_code">كود الصنف:</label>
                        <input type="number" id="edit_product_code" name="product_code">
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="edit_price">سعر الصنف:</label>
                        <input type="number" step="0.01" id="edit_price" name="price" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="edit_quantity">الكمية:</label>
                        <input type="number" step="0.01" id="edit_quantity" name="quantity" required>
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="edit_discount"> الخصم:</label>
                        <input type="number" step="0.01" id="edit_discount" name="discount">
                    </div>
                    <div class="custom-form-group half-width">
                        <label for="edit_tax"> الضريبة:</label>
                        <select id="edit_tax" name="tax" required>
                            <option value="نعم">نعم</option>
                            <option value="لا">لا</option>
                        </select>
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
            document.getElementById('edit_detail_id').value = currentRow.dataset.id || '';
            document.getElementById('edit_product_name').value = currentRow.dataset.productName || '';
            document.getElementById('edit_product_code').value = currentRow.dataset.productCode || '';
            document.getElementById('edit_price').value = currentRow.dataset.price || '';
            document.getElementById('edit_quantity').value = currentRow.dataset.quantity || '';
            document.getElementById('edit_discount').value = currentRow.dataset.discount || '0.00';
            setSelectValue('edit_tax', currentRow.dataset.tax || 'نعم');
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
