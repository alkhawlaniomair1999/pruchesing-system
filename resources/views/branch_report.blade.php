@extends('include.app')
@section('title')
    التقارير
@endsection

@section('page')
    تقارير
@endsection
@section('main')
    <button class="print_btn" onclick="generatePDF()">طباعة<i class="fa-solid fa-print"></i></button>
    <button class="print_btn" style="background-color: #28a745;" onclick="exportTableToExcel('branch-report-table', 'تقرير_عمليات_كاشير_الفرع_{{ $month }}_{{ $year }}')">
        أكسل <i class="fa-solid fa-file-excel"></i>
    </button>
    <button class="print_btn" onclick="window.location.href='{{ url('reports') }}'">
        عودة <i class="fa-solid fa-arrow-right"></i>
    </button>
    <div class="printable-content">
        @include('components.report-header')

        <h2>تقرير عمليات الكاشير لفرع:
            @if (isset($branches))
                @foreach ($branches as $ba)
                    @if ($ba->id == $branchId)
                        {{ $ba->branch }}
                    @endif
                @endforeach
            @endif -
            @switch($month)
                @case(1)
                    يناير
                @break

                @case(2)
                    فبراير
                @break

                @case(3)
                    مارس
                @break

                @case(4)
                    أبريل
                @break

                @case(5)
                    مايو
                @break

                @case(6)
                    يونيو
                @break

                @case(7)
                    يوليو
                @break

                @case(8)
                    أغسطس
                @break

                @case(9)
                    سبتمبر
                @break

                @case(10)
                    أكتوبر
                @break

                @case(11)
                    نوفمبر
                @break

                @case(12)
                    ديسمبر
                @break

                @default
                    رقم الشهر غير صحيح
            @endswitch
            -
            {{ $year }}
            
        </h2>
        @php
            $sum_total = 0;
            $sum_bank = 0;
            $sum_cash = 0;
            $sum_out = 0;
            $sum_plus = 0;
        @endphp




        <table id="branch-report-table">
            <thead>
                <tr>
                    <th>التاريخ</th>
                    <th>المبيعات (ق.ض)</th>
                    <th>المبيعات (ش.ض)</th>
                    <th>البنك</th>
                    <th>الكاش</th>
                    <th>المصروفات</th>
                    <th>عجز-زيادة</th>
                </tr>

            </thead>
            <tbody>

                @if (isset($operations))
                    @foreach ($operations as $op)
                        @php
                            $net_total = round((float) $op->total_sum / 1.15, 2);
                        @endphp
                        <tr>

                            <td>{{ $op->operation_date }}</td>
                            <td>{{ number_format($net_total, 2) }}</td>
                            <td>{{ number_format((float) $op->total_sum, 2) }}</td>

                            <td>{{ number_format((float) $op->bank_sum, 2) }}</td>
                            <td>{{ number_format((float) $op->cash_sum, 2) }}</td>
                            <td>{{ number_format((float) $op->out_sum, 2) }}</td>
                            <td>{{ number_format((float) $op->plus_sum, 2) }}</td>


                        </tr>
                        @php
                            $sum_total += $op->total_sum;
                            $sum_bank += $op->bank_sum;
                            $sum_cash += $op->cash_sum;
                            $sum_out += $op->out_sum;
                            $sum_plus += $op->plus_sum;
                        @endphp
                    @endforeach
                @endif
            <tfoot>
                <tr>
                    <th>الاجمالي:</th>
                    <th>{{ number_format(round((float) $sum_total / 1.15, 2), 2) }}</th>
                    <th>{{ number_format((float) $sum_total, 2) }}</th>
                    <th>{{ number_format((float) $sum_bank, 2) }}</th>
                    <th>{{ number_format((float) $sum_cash, 2) }}</th>
                    <th>{{ number_format((float) $sum_out, 2) }}</th>
                    <th>{{ number_format((float) $sum_plus, 2) }}</th>


                </tr>


            </tfoot>



            </tbody>
        </table>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.9.2/html2pdf.bundle.min.js"></script>
    <script>
        function generatePDF() {
            const element = document.querySelector('.printable-content');
            html2pdf(element);
        }
    </script>

@endsection
