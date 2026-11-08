@extends('include.app')
@section('title')
    المستخدمين
@endsection

@section('page')
    إدارة المستخدمين
@endsection
<style>
    .modal {
        display: none;
        position: fixed;
        z-index: 1;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.6);
        padding-top: 60px;
    }

    .modal-content {
        background-color: #fff;
        margin: 5% auto;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        width: 80%;
        max-width: 500px;
    }

    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }

    .close:hover,
    .close:focus {
        color: #000;
        text-decoration: none;
    }

    button {
        padding: 10px 20px;
        font-size: 16px;
        background-color: #007bff;
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        transition: background-color 0.3s ease;
    }

    button:hover {
        background-color: #0056b3;
    }

    input[type="text"],
    input[type="password"],
    input[type="email"],
    input[type="hidden"] {
        width: 100%;
        padding: 10px;
        margin: 8px 0;
        box-sizing: border-box;
        border: 1px solid #ccc;
        border-radius: 4px;
    }





    input[disabled] {
        background-color: #f2f2f2;
        cursor: not-allowed;
    }

    #toast {
        visibility: hidden;
        min-width: 250px;
        max-width: 90%;
        background-color: #444;
        color: #fff;
        text-align: center;
        border-radius: 4px;
        padding: 16px 20px;
        position: fixed;
        z-index: 999;
        left: 50%;
        top: 20px;
        transform: translateX(-50%);
        font-size: 16px;
        opacity: 0;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        line-height: 1.4;
        transition: opacity 0.5s ease, visibility 0.5s ease;
    }

    #toast.show {
        visibility: visible;
        opacity: 1;
    }

    i {
        margin-right: 10px
    }
</style>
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

    <!-- resources/views/users/index.blade.php -->

    <h1>قائمة عمليات المستخدمين على النظام</h1>

    <br></br>

    {{-- شريط البحث بالتاريخ لعمليات المستخدمين --}}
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
        @if(!$opreations->isEmpty())
        <button type="button" class="btn" style="background-color: #1d6f42; color:#fff; padding:8px 18px; border-radius:6px; border:none; cursor:pointer;" onclick="exportTableToExcel('sys-table', 'تقرير_عمليات_النظام_{{ $dateFrom ?? '' }}_{{ $dateTo ?? '' }}')">
            <i class="fa-solid fa-file-excel"></i> تصدير إكسل
        </button>
        @endif
        @endif
    </form>

    @if($searched && $opreations->isEmpty())
        <div class="alert alert-warning">لا توجد عمليات مسجلة في الفترة المحددة.</div>
    @endif

    <input type="text" class="search-input" placeholder="بحث في العمليات..." onkeyup="searchTable(this, 'sys-table')">
    <table id="sys-table">
        <thead>
            <tr>
                <th onclick="sortTable(0, 'sys-table')">رقم</th>
                <th onclick="sortTable(1, 'sys-table')">نوع العملية </th>
                <th onclick="sortTable(2, 'sys-table')">التفاصيل </th>
                <th onclick="sortTable(3, 'sys-table')"> المستخدم </th>
                <th onclick="sortTable(4, 'sys-table')"> الوقت </th>
            </tr>
        </thead>
        <tbody>
            @if($searched)
                @foreach ($opreations as $op)
                    <tr>
                        <td>{{ $op->id }}</td>
                        <td>{{ $op->operation_type }}</td>
                        <td>{{ $op->details }}</td>
                        <td>
                            @if (isset($users))
                                @foreach ($users as $user)
                                    @if ($user->id == $op->user_id)
                                        {{ $user->name }}
                                    @endif
                                @endforeach
                            @endif
                        </td>
                        <td>{{ $op->created_at }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="5" style="text-align:center; padding:30px; color:#888;">
                        <i class="fa-solid fa-calendar-days" style="font-size:24px; display:block; margin-bottom:8px;"></i>
                        يرجى تحديد الفترة الزمنية والضغط على "بحث" لعرض البيانات
                    </td>
                </tr>
            @endif
        </tbody>
    </table>







    <!-- عنصر التوست (Toast) الذي سيظهر في أعلى الشاشة -->


    @if (session('status'))
        <div style="color: green;">{{ session('status') }}</div>
    @elseif (session('error'))
        <div style="color: red;">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div style="color: red;">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif








@endsection
