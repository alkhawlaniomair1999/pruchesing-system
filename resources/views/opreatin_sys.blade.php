@extends('include.app')
@section('title')
    سجل عمليات النظام
@endsection

@section('page')
    سجل عمليات النظام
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

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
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

    <div class="section-header-strip">
        <h2 class="section-heading">قائمة عمليات المستخدمين على النظام</h2>
    </div>

    <form method="GET" action="{{ url()->current() }}" class="filter-bar-card">
        <div class="filter-field">
            <label for="sys_date_from">من تاريخ:</label>
            <input type="date" id="sys_date_from" name="date_from" value="{{ $dateFrom ?? '' }}">
        </div>
        <div class="filter-field">
            <label for="sys_date_to">إلى تاريخ:</label>
            <input type="date" id="sys_date_to" name="date_to" value="{{ $dateTo ?? '' }}">
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-search"></i> بحث
            </button>
            @if(!empty($searched))
                <a href="{{ url()->current() }}" class="btn btn-secondary">
                    <i class="fa-solid fa-rotate-left"></i> إعادة تعيين
                </a>
                @if(!$opreations->isEmpty())
                    <button type="button" class="btn btn-success" onclick="exportTableToExcel('sys-table', 'تقرير_عمليات_النظام_{{ $dateFrom ?? '' }}_{{ $dateTo ?? '' }}')">
                        <i class="fa-solid fa-file-excel"></i> تصدير إكسل
                    </button>
                @endif
            @endif
        </div>
    </form>

    @if($searched && $opreations->isEmpty())
        <div class="alert alert-warning">لا توجد عمليات مسجلة في الفترة المحددة.</div>
    @endif

    <input type="text" class="search-input" placeholder="بحث في العمليات..." onkeyup="searchTable(this, 'sys-table')">

    <div class="tables-container">
        <table id="sys-table">
            <thead>
                <tr>
                    <th onclick="sortTable(0, 'sys-table')">رقم</th>
                    <th onclick="sortTable(1, 'sys-table')">نوع العملية</th>
                    <th onclick="sortTable(2, 'sys-table')">التفاصيل</th>
                    <th onclick="sortTable(3, 'sys-table')">المستخدم</th>
                    <th onclick="sortTable(4, 'sys-table')">الوقت</th>
                </tr>
            </thead>
            <tbody>
                @if($searched)
                    @php
                        $usersMap = collect($users ?? [])->keyBy('id');
                    @endphp
                    @foreach ($opreations as $op)
                        <tr>
                            <td>{{ $op->id }}</td>
                            <td><span class="badge-soft badge-soft-blue">{{ $op->operation_type }}</span></td>
                            <td>{{ $op->details }}</td>
                            <td>{{ $usersMap[$op->user_id]->name ?? '-' }}</td>
                            <td>{{ $op->created_at }}</td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="5" style="text-align:center; padding:30px; color:#64748b;">
                            <i class="fa-solid fa-calendar-days" style="font-size:24px; display:block; margin-bottom:8px;"></i>
                            يرجى تحديد الفترة الزمنية والضغط على "بحث" لعرض البيانات
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    <div class="pagination" id="sys-pagination"></div>
@endsection
