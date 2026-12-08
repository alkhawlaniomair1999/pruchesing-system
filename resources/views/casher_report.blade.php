@extends('include.app')
@section('title')
    التقارير
@endsection

@section('page')
    تقارير
@endsection
@section('main')
    <button class="print_btn" onclick="generatePDF()">طباعة<i class="fa-solid fa-print"></i></button>
    <button class="print_btn" style="background-color: #28a745;" onclick="exportTableToExcel('casher-report-table', 'تقرير_الكاشير_{{ $c->casher ?? '' }}_{{ $month }}_{{ $year }}')">
        أكسل <i class="fa-solid fa-file-excel"></i>
    </button>
    <button class="print_btn" onclick="window.location.href='{{ url('reports') }}'">
        عودة <i class="fa-solid fa-arrow-right"></i>
    </button>
    <div class="printable-content">
        @include('components.report-header')
        <h2>تقرير شهر:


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

            {{ $month }}-{{ $year }} للموظف: {{ $c->casher }}</h2>
        <table id="casher-report-table">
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
                @php
                    $sum_net_total = 0;
                    $sum_total = 0;
                    $sum_bank = 0;
                    $sum_cash = 0;
                    $sum_out = 0;
                    $sum_plus = 0;
                @endphp


                @if (isset($casher_proc))
                    @foreach ($casher_proc as $cp)
                        @php
                            $net_total = round((float) $cp->total / 1.15, 2);
                        @endphp
                        <tr>
                            <td>{{ $cp->date }}</td>
                            <td>{{ number_format($net_total, 2) }}</td>
                            <td>{{ number_format((float) $cp->total, 2) }}</td>

                            <td>{{ number_format((float) $cp->bank, 2) }}</td>
                            <td>{{ number_format((float) $cp->cash, 2) }}</td>
                            <td>{{ number_format((float) $cp->out, 2) }}</td>
                            <td>{{ number_format((float) $cp->plus, 2) }}</td>


                        </tr>
                        @php
                            $sum_net_total += $net_total;
                            $sum_total += $cp->total;
                            $sum_bank += $cp->bank;
                            $sum_cash += $cp->cash;
                            $sum_out += $cp->out;
                            $sum_plus += $cp->plus;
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
