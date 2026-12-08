@extends('include.app')
@section('title')
    المستخدمين
@endsection

@section('page')
    إدارة المستخدمين
@endsection

@section('main')
    @if (session('success'))
        <div class="alert alert-success" id="success-alert">
            {{ session('success') }}
        </div>
    @endif

    @if (session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" id="error-alert">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul style="margin: 0; padding-right: 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="container" style="justify-content: space-between;">
        <h2 class="custom-form-title" style="margin: 0;">
            <i class="fa-solid fa-users-gear"></i> قائمة المستخدمين
        </h2>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button type="button" onclick="openAddUserModal()">
                <i class="fa-solid fa-user-plus"></i> إضافة مستخدم جديد
            </button>
            <button type="button" class="btn-back-action" onclick="window.location.href='{{ url('reports/opreation_sys') }}'">
                <i class="fa-solid fa-clock-rotate-left"></i> عمليات المستخدمين
            </button>
        </div>
    </div>

    <div class="tables-container">
        <table id="users-table">
            <thead>
                <tr>
                    <th onclick="sortTable(0, 'users-table')">الاسم</th>
                    <th onclick="sortTable(1, 'users-table')">البريد الإلكتروني</th>
                    <th>خيارات</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr data-id="{{ $user->id }}"
                        data-name="{{ $user->name }}"
                        data-email="{{ $user->email }}">
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td class="action-buttons">
                            <button type="button" class="edit-btn" onclick="openEditUserModal(this)">
                                تعديل <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="delete-btn" onclick="confirmDelete({{ $user->id }},'/users/destroy/')">
                                حذف <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div id="myModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <div id="modalFormContent"></div>
        </div>
    </div>

    <div id="toast"></div>

    <script>
        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function openEditUserModal(button) {
            const row = button.closest('tr');
            if (!row) return;

            const userId = row.dataset.id || '';
            const userName = row.dataset.name || '';
            const userEmail = row.dataset.email || '';

            const modalFormContent = document.getElementById('modalFormContent');
            modalFormContent.innerHTML = `
                <h2>تعديل بيانات المستخدم</h2>
                <form id="editForm" action="/users/update/${encodeURIComponent(userId)}" method="POST">
                    @csrf
                    <div class="custom-form-fields">
                        <div class="custom-form-group half-width">
                            <label for="userName">الاسم:</label>
                            <input type="text" id="userName" name="name" value="${escapeHtml(userName)}" required>
                        </div>
                        <div class="custom-form-group half-width">
                            <label for="userEmail">البريد الإلكتروني:</label>
                            <input type="email" id="userEmail" name="email" value="${escapeHtml(userEmail)}" required>
                        </div>
                        <div class="custom-form-group half-width">
                            <label for="userPassword">كلمة المرور (اختياري):</label>
                            <input type="password" id="userPassword" name="password">
                        </div>
                        <div class="custom-form-group half-width">
                            <label for="userPasswordConfirmation">تأكيد كلمة المرور:</label>
                            <input type="password" id="userPasswordConfirmation" name="password_confirmation">
                        </div>
                    </div>
                    <div class="custom-form-group">
                        <button type="submit">حفظ التعديلات</button>
                    </div>
                </form>
            `;
            document.getElementById('myModal').style.display = 'block';
        }

        function openAddUserModal() {
            const modalFormContent = document.getElementById('modalFormContent');
            modalFormContent.innerHTML = `
                <h2>إضافة مستخدم جديد</h2>
                <form method="POST" action="{{ route('users.store') }}">
                    @csrf
                    <div class="custom-form-fields">
                        <div class="custom-form-group half-width">
                            <label for="user_name">الاسم:</label>
                            <input type="text" id="user_name" name="name" required>
                        </div>
                        <div class="custom-form-group half-width">
                            <label for="user_email">البريد الإلكتروني:</label>
                            <input type="email" id="user_email" name="email" required>
                        </div>
                        <div class="custom-form-group half-width">
                            <label for="user_password">كلمة المرور:</label>
                            <input type="password" id="user_password" name="password" required>
                        </div>
                        <div class="custom-form-group half-width">
                            <label for="user_password_confirmation">تأكيد كلمة المرور:</label>
                            <input type="password" id="user_password_confirmation" name="password_confirmation" required>
                        </div>
                    </div>
                    <div class="custom-form-group">
                        <button type="submit">إضافة</button>
                    </div>
                </form>
            `;
            document.getElementById('myModal').style.display = 'block';
        }

        function closeModal() {
            const modal = document.getElementById('myModal');
            if (modal) modal.style.display = 'none';
            const modalFormContent = document.getElementById('modalFormContent');
            if (modalFormContent) modalFormContent.innerHTML = '';
        }

        function confirmDelete(id, pa) {
            if (confirm('هل أنت متأكد أنك تريد حذف هذا السجل؟')) {
                window.location.href = pa + id;
            }
        }
    </script>
@endsection
