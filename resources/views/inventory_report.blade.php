@extends('include.app')
@section('title')
    تقرير المخزون
@endsection

@section('page')
    تقرير المخزون
@endsection
@section('main')
    <style>
        th,
        td {
            border: 1px solid #000;
            text-align: center;
        }
    </style>
    <button class="print_btn" onclick="window.print()">طباعة<i class="fa-solid fa-print"></i></button>
    <button class="print_btn" style="background-color: #28a745;"
        onclick="exportTableToExcel('tableID', 'تقرير المخزون {{ $month }}/{{ $year }}')">
        أكسل <i class="fa-solid fa-file-excel"></i></button>
    <button class="print_btn" onclick="window.location.href='{{ url('reports') }}'">
        عودة <i class="fa-solid fa-arrow-right"></i>
    </button>
    <div class="printable-content">
        @include('components.report-header')
        <h2>تقرير المخزون لشهر: {{ $year }}/{{ $month }}</h2>
        <table class="printable-content" id="tableID">
            <thead>
                @php
                    $total = 1;
                @endphp
                @foreach ($branches as $b)
                    @php
                        $total += 1;
                    @endphp
                @endforeach
                <tr>
                    <th rowspan="2">الصنف</th>
                    <th colspan="{{ $total }}">رصيد اول المدة</th>
                    <th colspan="{{ $total }}">نزل خلال الشهر</th>
                    <th colspan="{{ $total }}">الاجمالي</th>
                    <th colspan="{{ $total }}">رصيد اخر المدة</th>
                    <th colspan="{{ $total }}">المنصرف</th>
                </tr>
                <tr>
                    @if (isset($branches))
                        @foreach ($branches as $b)
                            <th>{{ $b->branch }}</th>
                        @endforeach
                        <th> الاجمالي</th>
                    @endif
                    @if (isset($branches))
                        @foreach ($branches as $b)
                            <th>{{ $b->branch }}</th>
                        @endforeach
                        <th> الاجمالي</th>
                    @endif
                    @if (isset($branches))
                        @foreach ($branches as $b)
                            <th>{{ $b->branch }}</th>
                        @endforeach
                        <th> الاجمالي</th>
                    @endif
                    @if (isset($branches))
                        @foreach ($branches as $b)
                            <th>{{ $b->branch }}</th>
                        @endforeach
                        <th> الاجمالي</th>
                    @endif
                    @if (isset($branches))
                        @foreach ($branches as $b)
                            <th>{{ $b->branch }}</th>
                        @endforeach
                        <th> الاجمالي</th>
                    @endif
            </thead>
            <tbody>
                @if (isset($items))
                    @foreach ($items as $i)
                        <tr>
                            @php
                                $total = 0;
                                $count = 0;
                                $sum_total = [];
                                $last_inv = [];
                                $total_total = 0;
                            @endphp
                            <td>{{ $i->item }}</td>
                            @if (isset($branches))
                                @foreach ($branches as $b)
                                    @php
                                        $sum_total[$b->id] = 0;
                                        $last_inv[$b->id] = 0;
                                    @endphp
                                @endforeach
                                @foreach ($branches as $b)
                                    @if (isset($prevInventories))
                                        @foreach ($prevInventories as $prevInv)
                                            @if ($prevInv->branch_id == $b->id && $prevInv->item_id == $i->id)
                                                <td>{{ $prevInv->last_inventory }}</td>
                                                @php
                                                    $total += $prevInv->last_inventory;
                                                    $total_total += $prevInv->last_inventory;
                                                    $sum_total[$b->id] += $prevInv->last_inventory;
                                                @endphp
                                            @else
                                                @php
                                                    $count += 1;
                                                @endphp
                                            @endif
                                        @endforeach
                                    @endif
                                    @if (!isset($prevInventories) || $count == count($prevInventories))
                                        <td></td>
                                    @endif
                                    @php
                                        $count = 0;
                                    @endphp
                                @endforeach
                                <td>{{ $total }}</td>
                                @php
                                    $total = 0;
                                @endphp
                                @foreach ($branches as $b)
                                    @if (isset($details))
                                        @foreach ($details as $d)
                                            @if ($d->branch_id == $b->id && $d->item_id == $i->id)
                                                <td>{{ $d->total_sum }}</td>
                                                @php
                                                    $total += $d->total_sum;
                                                    $total_total += $d->total_sum;
                                                    $sum_total[$b->id] += $d->total_sum;
                                                @endphp
                                            @else
                                                @php
                                                    $count += 1;
                                                @endphp
                                            @endif
                                        @endforeach
                                        @if ($count == count($details))
                                            <td></td>
                                        @endif
                                        @php
                                            $count = 0;
                                        @endphp
                                    @endif
                                @endforeach
                                <td>{{ $total }}</td>
                                @php
                                    $total = 0;
                                @endphp
                                @foreach ($branches as $b)
                                    <td>{{ $sum_total[$b->id] }}</td>
                                @endforeach
                                <td>{{ $total_total }}</td>
                                @foreach ($branches as $b)
                                    @if (isset($inventories))
                                        @foreach ($inventories as $inv)
                                            @if ($inv->branch_id == $b->id && $inv->item_id == $i->id)
                                                <td>{{ $inv->last_inventory }}</td>
                                                @php
                                                    $total += $inv->last_inventory;
                                                    $last_inv[$b->id] += $inv->last_inventory;
                                                @endphp
                                            @else
                                                @php
                                                    $count += 1;
                                                @endphp
                                            @endif
                                        @endforeach
                                    @endif
                                    @if ($count == count($inventories))
                                        <td></td>
                                    @endif
                                    @php
                                        $count = 0;
                                    @endphp
                                @endforeach
                                <td>{{ $total }}</td>
                                @php
                                    $total = 0;
                                @endphp
                                @foreach ($branches as $b)
                                    @php
                                        $branch_out = $sum_total[$b->id] - $last_inv[$b->id];
                                        $total += $branch_out;
                                    @endphp
                                    <td>{{ $branch_out }}</td>
                                @endforeach
                                <td>{{ $total }}</td>
                                @php
                                    $total = 0;
                                @endphp
                            @endif

                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script>
        // دالة لتصدير الجدول إلى ملف Excel
        function exportTableToExcel(tableID, filename = 'excel_data') {
            // احصل على الجدول
            const table = document.getElementById(tableID);
            const workbook = XLSX.utils.table_to_book(table, {
                sheet: "Sheet1"
            });

            if (!workbook.Workbook) workbook.Workbook = {};
            if (!workbook.Workbook.Views) workbook.Workbook.Views = [{}];
            workbook.Workbook.Views[0].RTL = true;
            if (workbook.Sheets["Sheet1"]) {
                workbook.Sheets["Sheet1"]['!dir'] = 'rtl';
            }

            // احفظ الملف
            XLSX.writeFile(workbook, `${filename}.xlsx`);
        }
    </script>
@endsection
