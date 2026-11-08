@extends('include.app')
@section('title')
    التقارير
@endsection

@section('page')
    تقارير
@endsection

@section('main')
    <!-- تقرير التسجيل اليومي الشهري -->
    <fieldset>
        <legend>تقرير التسجيل اليومي الشهري</legend>
        <form action="{{ route('reports.monthly') }}" method="post">
            @csrf
            <div class="form-row">
                <label for="month">اختر الشهر:</label>
                <select name="month" id="month">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                    @endfor
                </select>

                <label for="year">اختر السنة:</label>
                <select name="year" id="year">
                    @for ($y = 2023; $y <= now()->year; $y++)
                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
                <button type="submit">
                    <i class="fas fa-calendar-alt"></i> عرض التقرير
                </button>
            </div>
        </form>
    </fieldset>

    <!-- تقرير التسجيل اليومي الشهري بدون الضريبة -->
    <fieldset>
        <legend>تقرير التسجيل اليومي الشهري بدون الضريبة</legend>
        <form action="{{ route('reports.monthly_tax') }}" method="post">
            @csrf
            <div class="form-row">
                <label for="month">اختر الشهر:</label>
                <select name="month" id="month">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                    @endfor
                </select>

                <label for="year">اختر السنة:</label>
                <select name="year" id="year">
                    @for ($y = 2023; $y <= now()->year; $y++)
                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
                <button type="submit">
                    <i class="fas fa-percent"></i> عرض التقرير
                </button>
            </div>
        </form>
    </fieldset>

    <!-- التقرير التفصيلي للتسجيل اليومي -->
    <fieldset>
        <legend>التقرير التفصيلي للتسجيل اليومي</legend>
        <form action="{{ route('reports.details_report') }}" method="post">
            @csrf
            <div class="form-row">
                <label for="det_date_from">من تاريخ:</label>
                <input type="date" name="date_from" id="det_date_from" value="{{ date('Y-m-01') }}" required
                       style="padding: 12px 15px; font-size: 16px; border-radius: 10px; border: 1px solid #007BFF; background-color: #f9f9f9;">

                <label for="det_date_to">إلى تاريخ:</label>
                <input type="date" name="date_to" id="det_date_to" value="{{ date('Y-m-d') }}" required
                       style="padding: 12px 15px; font-size: 16px; border-radius: 10px; border: 1px solid #007BFF; background-color: #f9f9f9;">

                <label for="det_branch_id">الفرع:</label>
                <select name="branch_id" id="det_branch_id">
                    <option value="">جميع الفروع</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->branch }}</option>
                    @endforeach
                </select>

                <label for="det_department_id">القسم:</label>
                <select name="department_id" id="det_department_id">
                    <option value="">جميع الأقسام</option>
                    @if (isset($departments))
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    @endif
                </select>

                <label for="det_payment_method">طريقة الدفع:</label>
                <select name="payment_method" id="det_payment_method">
                    <option value="">الكل</option>
                    <option value="cash">نقد</option>
                    <option value="credit">آجل</option>
                </select>

                <button type="submit">
                    <i class="fas fa-list-check"></i> عرض التقرير التفصيلي
                </button>
            </div>
        </form>
    </fieldset>

    <!-- تقرير المخزون الشهري -->
    <fieldset>
        <legend>تقرير المخزون الشهري</legend>
        <form action="{{ route('reports.inventory') }}" method="post">
            @csrf
            <div class="form-row">
                <label for="month">اختر الشهر:</label>
                <select name="month" id="month">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                    @endfor
                </select>

                <label for="year">اختر السنة:</label>
                <select name="year" id="year">
                    @for ($y = 2023; $y <= now()->year; $y++)
                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
                <button type="submit">
                    <i class="fas fa-box"></i> عرض التقرير
                </button>
            </div>
        </form>
    </fieldset>

    <!-- تقرير الكاشير اليومي الشهري -->
    <fieldset>
        <legend>تقرير الكاشير اليومي الشهري</legend>
        <form action="{{ route('reports.casher') }}" method="post">
            @csrf
            <div class="form-row">
                <label for="casher">الكاشير:</label>
                <select name="casher" id="casher">
                    @foreach ($cashers as $casher)
                        <option value="{{ $casher->id }}">{{ $casher->casher }}</option>
                    @endforeach
                </select>

                <label for="month">الشهر:</label>
                <select name="month" id="month">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                    @endfor
                </select>

                <label for="year">السنة:</label>
                <select name="year" id="year">
                    @for ($y = 2023; $y <= now()->year; $y++)
                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
                <button type="submit">
                    <i class="fas fa-user"></i> عرض التقرير
                </button>
            </div>
        </form>
    </fieldset>

    <!-- تقرير عمليات الكواشير لفرع معين خلال شهر -->
    <fieldset>
        <legend>تقرير عمليات الكواشير لفرع معين خلال شهر</legend>
        <form action="{{ route('reports.branch') }}" method="post">
            @csrf
            <div class="form-row">
                <label for="branch">الفروع:</label>
                <select name="branch" id="branch">
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->branch }}</option>
                    @endforeach
                </select>

                <label for="month">الشهر:</label>
                <select name="month" id="month">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                    @endfor
                </select>

                <label for="year">السنة:</label>
                <select name="year" id="year">
                    @for ($y = 2023; $y <= now()->year; $y++)
                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
                <button type="submit">
                    <i class="fas fa-map-marker-alt"></i> عرض التقرير
                </button>
            </div>
        </form>
    </fieldset>

    <!-- التقرير الإجمالي لعمليات الكاشير خلال الشهر -->
    <fieldset>
        <legend>التقرير الإجمالي لعمليات الكاشير خلال الشهر</legend>
        <form action="{{ route('reports.total') }}" method="post">
            @csrf
            <div class="form-row">
                <label for="month">اختر الشهر:</label>
                <select name="month" id="month">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>{{ $m }}</option>
                    @endfor
                </select>

                <label for="year">اختر السنة:</label>
                <select name="year" id="year">
                    @for ($y = 2023; $y <= now()->year; $y++)
                        <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
                <button type="submit">
                    <i class="fas fa-chart-bar"></i> عرض التقرير
                </button>
            </div>
        </form>
    </fieldset>

    <!-- تقرير كشف حساب مورد بين تاريخين -->
    <fieldset>
        <legend>تقرير كشف حساب مورد بين تاريخين</legend>
        <form action="{{ route('reports.supplier_statement') }}" method="post">
            @csrf
            <div class="form-row">
                <label for="supplier_id">المورد:</label>
                <select name="supplier_id" id="supplier_id" required>
                    @if(isset($suppliers))
                        @foreach ($suppliers as $s)
                            <option value="{{ $s->id }}">{{ $s->supplier }}</option>
                        @endforeach
                    @endif
                </select>

                <label for="date_from">من تاريخ:</label>
                <input type="date" name="date_from" id="date_from" value="{{ date('Y-m-01') }}" required
                       style="padding: 12px 15px; font-size: 16px; border-radius: 10px; border: 1px solid #007BFF; background-color: #f9f9f9;">

                <label for="date_to">إلى تاريخ:</label>
                <input type="date" name="date_to" id="date_to" value="{{ date('Y-m-d') }}" required
                       style="padding: 12px 15px; font-size: 16px; border-radius: 10px; border: 1px solid #007BFF; background-color: #f9f9f9;">

                <button type="submit">
                    <i class="fas fa-file-invoice-dollar"></i> عرض كشف الحساب
                </button>
            </div>
        </form>
    </fieldset>

    <!-- تقرير الضريبة بين تاريخين -->
    <fieldset>
        <legend>تقرير الضريبة بين تاريخين</legend>
        <form action="{{ route('reports.tax_report') }}" method="post">
            @csrf
            <div class="form-row">
                <label for="tax_date_from">من تاريخ:</label>
                <input type="date" name="date_from" id="tax_date_from" value="{{ date('Y-m-01') }}" required
                       style="padding: 12px 15px; font-size: 16px; border-radius: 10px; border: 1px solid #007BFF; background-color: #f9f9f9;">

                <label for="tax_date_to">إلى تاريخ:</label>
                <input type="date" name="date_to" id="tax_date_to" value="{{ date('Y-m-d') }}" required
                       style="padding: 12px 15px; font-size: 16px; border-radius: 10px; border: 1px solid #007BFF; background-color: #f9f9f9;">

                <button type="submit">
                    <i class="fas fa-percent"></i> عرض تقرير الضريبة
                </button>
            </div>
        </form>
    </fieldset>

    <!-- تقرير قائمة الدخل التفصيلية (الأرباح والخسائر) -->
    <fieldset>
        <legend>تقرير قائمة الدخل التفصيلية (الأرباح والخسائر)</legend>
        <form action="{{ route('reports.income_statement') }}" method="post">
            @csrf
            <div class="form-row">
                <label for="inc_date_from">من تاريخ:</label>
                <input type="date" name="date_from" id="inc_date_from" value="{{ date('Y-m-01') }}" required
                       style="padding: 12px 15px; font-size: 16px; border-radius: 10px; border: 1px solid #007BFF; background-color: #f9f9f9;">

                <label for="inc_date_to">إلى تاريخ:</label>
                <input type="date" name="date_to" id="inc_date_to" value="{{ date('Y-m-d') }}" required
                       style="padding: 12px 15px; font-size: 16px; border-radius: 10px; border: 1px solid #007BFF; background-color: #f9f9f9;">

                <label for="sales_revenue">المبيعات (ق.ض):</label>
                <input type="number" step="0.01" min="0" name="sales_revenue" id="sales_revenue" placeholder="أدخل إجمالي المبيعات" required
                       style="padding: 12px 15px; font-size: 16px; border-radius: 10px; border: 1px solid #007BFF; background-color: #f9f9f9; min-width: 190px;">

                <button type="submit">
                    <i class="fas fa-chart-line"></i> عرض قائمة الدخل
                </button>
            </div>
        </form>
    </fieldset>
@endsection