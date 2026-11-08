@extends('include.app')
@section('title')
    التقارير
@endsection

@section('page')
    تقارير
@endsection
@section('main')
    <style>
.page-border {
        border: 5px solid #000; /* تحديد الحدود بعرض 5 بكسل */
        padding: 15px; /* مسافة داخلية بين الحدود والمحتوى */
        margin: 10px auto; /* ضبط الهوامش */
        width: 100%;
        box-sizing: border-box; /* ضمان احتساب الحواف مع الحجم الكلي */
    }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .company-info {
            width: 45%;
        }

        .company-info-right {
            text-align: right;
            direction: rtl;
        }

        .company-info-left {
            text-align: left;
            direction: ltr;
        }

        .logo {
            text-align: center;
            margin-bottom: 10px;
        }

        .logo img {
            max-width: 120px;
            height: auto;
        }

        .dept-header th {
            background-color: #2c3e50 !important;
            color: #ffffff !important;
            font-size: 16px;
            text-align: center;
            padding: 10px;
        }

        .dept-total th {
            background-color: #e9ecef !important;
            color: #1a252f !important;
            font-weight: bold;
            border-top: 2px solid #2c3e50;
            border-bottom: 2px solid #2c3e50;
        }
    </style>
    <button class="print_btn" onclick="generatePDF()">طباعة<i class="fa-solid fa-print"></i></button>
    <button class="print_btn" style="background-color: #28a745;" onclick="exportTableToExcel('monthly-tax-table', 'تقرير_شهري_بدون_ضريبة_{{ $month }}_{{ $year }}')">
        أكسل <i class="fa-solid fa-file-excel"></i>
    </button>
    <button class="print_btn" onclick="window.location.href='{{ url('reports') }}'">
        عودة <i class="fa-solid fa-arrow-right"></i>
    </button>
    <div class="printable-content">
                @include('components.report-header')
        <h2>تقرير شهر   : {{ $month }}/{{ $year }} --بدون ضريــبـة</h2>
        <table class="printable-content" id="monthly-tax-table">
            <thead>
                <tr>
                    <th>الصنف</th>
                    <th>الاجمالي</th>
                    @if (isset($branches))
                        @foreach ($branches as $b)
                            <th>{{ $b->branch }}</th>
                        @endforeach
                    @endif

                </tr>
            </thead>
            <tbody>
                @php
                    $colCount = 2 + (isset($branches) ? $branches->count() : 0);
                @endphp
                @if (isset($departments) && $departments->isNotEmpty())
                    @foreach ($departments as $dept)
                        <tr class="dept-header">
                            <th colspan="{{ $colCount }}">قسم: {{ $dept->name }}</th>
                        </tr>
                        @php
                            $deptTotal = 0;
                            $deptBranchTotals = [];
                            if (isset($branches)) {
                                foreach ($branches as $b) {
                                    $deptBranchTotals[$b->id] = 0;
                                }
                            }
                        @endphp
                        @foreach ($dept->items as $i)
                            @php
                                $total = 0;
                            @endphp
                            <tr>
                                <td>{{ $i->item }}</td>
                                @foreach ($details as $d)
                                    @if ($d->item_id == $i->id)
                                        @php
                                            $total += $d->price;
                                        @endphp
                                    @endif
                                @endforeach
                                @php
                                    $deptTotal += $total;
                                @endphp
                                <td>{{ $total }}</td>
                                @if (isset($branches))
                                    @foreach ($branches as $b)
                                        @php
                                            $branchItemTotal = 0;
                                        @endphp
                                        @foreach ($details as $d)
                                            @if ($d->item_id == $i->id && $d->branch_id == $b->id)
                                                @php
                                                    $branchItemTotal += $d->price;
                                                @endphp
                                            @endif
                                        @endforeach
                                        @php
                                            $deptBranchTotals[$b->id] += $branchItemTotal;
                                        @endphp
                                        <td>{{ $branchItemTotal }}</td>
                                    @endforeach
                                @endif
                            </tr>
                        @endforeach
                        <tr class="dept-total">
                            <th>إجمالي {{ $dept->name }}</th>
                            <th>{{ $deptTotal }}</th>
                            @if (isset($branches))
                                @foreach ($branches as $b)
                                    <th>{{ $deptBranchTotals[$b->id] ?? 0 }}</th>
                                @endforeach
                            @endif
                        </tr>
                    @endforeach
                @elseif (isset($items))
                    @foreach ($items as $i)
                        @php
                            $total = 0;
                        @endphp
                        <tr>
                            <td>{{ $i->item }}</td>
                            @foreach ($details as $d)
                                @if ($d->item_id == $i->id)
                                    @php
                                        $total += $d->price;
                                    @endphp
                                @endif
                            @endforeach
                            <td>{{ $total }}</td>
                            @if (isset($branches))
                                @foreach ($branches as $b)
                                    @php
                                        $total = 0;
                                    @endphp
                                    @foreach ($details as $d)
                                        @if ($d->item_id == $i->id && $d->branch_id == $b->id)
                                            @php
                                                $total += $d->price;
                                            @endphp
                                        @endif
                                    @endforeach
                                    <td>{{ $total }}</td>
                                @endforeach
                            @endif
                        </tr>
                    @endforeach
                @endif
            </tbody>
            <tfoot>
                <tr>
                    <th>الاجمالي: </th>
                    @php
                        $total = 0;
                    @endphp
                    @if (isset($details))
                        @foreach ($details as $det)
                            @php
                                $total += $det->price;
                            @endphp
                        @endforeach
                    @endif
                    <th>{{ $total }}</th>
                    @if (isset($branches))
                        @foreach ($branches as $b)
                            @php
                                $total = 0;
                            @endphp
                            @if (isset($details))
                                @foreach ($details as $det)
                                    @if ($det->branch_id == $b->id)
                                        @php
                                            $total += $det->price;
                                        @endphp
                                    @endif
                                @endforeach
                            @endif
                            <th>{{ $total }}</th>
                        @endforeach
                    @endif
                </tr>
            </tfoot>

        </table>

    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.9.2/html2pdf.bundle.min.js"></script>
    <script>
      function generatePDF() {
    const element = document.querySelector('.printable-content');
    const options = {
        margin: 3, // الهوامش داخل الملف
        filename: 'report_with_border.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };
    html2pdf().set(options).from(element).save();
}
    </script>


@endsection






