@extends('layouts.admin.report_app')

@section('form')
    <input type="hidden" name="filter" value="1">
    <div class="row g-3">
        <div class="col-lg-3 col-md-4 col-sm-6">
            <label for="staff_id" class="form-label"><b>Employee</b></label>
            <select name="staff_id" id="staff_id" class="form-select select" data-placeholder="Select Employee">
                <option value=""></option>
                @foreach ($staffs as $staff)
                    <option value="{{ $staff->id }}" {{ $staff->id == $staff_id ? 'selected' : '' }}>{{ $staff->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-3 col-md-4 col-sm-6">
            <label for="distribution" class="form-label"><b>Distribution</b></label>
            <select name="distribution" id="distribution" class="form-select select" data-placeholder="Select Distribution">
                <option value="">Select Distribution</option>
                @foreach ($distributions as $key => $value)
                    <option value="{{ $key }}" {{ $key == $distribution ? 'selected' : '' }}>
                        {{ $value }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-3 col-md-4 col-sm-6">
            <label for="location_id" class="form-label"><b>Region/Area/Territory</b></label>
            <select name="location_id" id="location_id" class="form-select select" data-placeholder="Select Location">
                <option value=""></option>
                @foreach ($locations as $location)
                    <option value="{{ $location->id }}" {{ $location->id == $location_id ? 'selected' : '' }}>
                        {{ $location->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-3 col-md-4 col-sm-6">
            <label for="date_range" class="form-label"><b>Date Range</b></label>
            <input type="text" class="form-control date-range" name="date_range" id="date_range"
                placeholder="{{ __('Select Date Range') }}" data-time-picker="true" data-format="DD-MM-Y"
                data-separator=" to " autocomplete="off" required
                value="{{ date('d-m-Y', strtotime($start_date)) . ' to ' . date('d-m-Y', strtotime($end_date)) }}">
        </div>
    </div>
@endsection

@section('content')
    <style>
        .print-header { display: none; }

        @media print {
            @page { size: A4 landscape; margin: 10mm; }

            body * { visibility: hidden !important; }
            #printArea, #printArea * { visibility: visible !important; }
            #printArea { position: absolute; left: 0; top: 0; width: 100%; }

            #printArea .print-header { display: block !important; text-align: center; margin-bottom: 12px; }

            .dataTables_filter, .dt-buttons, .dataTables_length,
            .dataTables_info, .dataTables_paginate { display: none !important; }

            .table-responsive { overflow: visible !important; }
            #dataTable { font-size: 11px; width: 100% !important; }
            #dataTable th, #dataTable td { padding: 3px 5px !important; }
            #dataTable thead { display: table-header-group; }
            #dataTable tfoot { display: table-footer-group; }
            #dataTable tr { page-break-inside: avoid; }

            .progress { border: 1px solid #bbb; height: 6px !important; }
            .progress-bar {
                background-color: #198754 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>

    <div id="printArea">
        <div class="print-header">
            <h4 class="mb-1">{{ $print_title }}</h4>
            <div>{!! $print_info !!}</div>
            <h5 class="mt-2 mb-0">Client Outstanding Ratio</h5>
            <small>{{ date('d-m-Y', strtotime($start_date)) }} to {{ date('d-m-Y', strtotime($end_date)) }}</small>
        </div>

        <div class="table-responsive">
            <table id="dataTable" class="table table-bordered table-sm">
                <thead class="text-nowrap">
                    <tr>
                        <th class="px-3" width="40px">SL#</th>
                        <th class="px-3">Client Name</th>
                        <th class="px-3">Contact No.</th>
                        <th class="px-3 text-end">Opening</th>
                        <th class="px-3 text-end">Sales</th>
                        <th class="px-3 text-end">Collection</th>
                        <th class="px-3 text-end">Return</th>
                        <th class="px-3 text-end">Outstanding</th>
                        <th class="px-3 text-center">Sales By</th>
                        <th class="px-3 text-center">Due Ratio</th>
                    </tr>
                </thead>
                @php
                    $total_opening = 0;
                    $total_sales_sum = 0;
                    $total_collection = 0;
                    $total_return = 0;
                    $total_outstanding = 0;
                    $sl = 0;
                @endphp
                @if (count($data) > 0)
                    <tbody>
                        @foreach ($data['clients'] as $row)
                            @php
                                $opening_sales = $row->opening_sales;
                                $opening_returns = $row->opening_returns;
                                $opening_collections = $row->opening_collections;

                                $period_sales = $row->period_sales;
                                $period_returns = $row->period_returns;
                                $period_collections = $row->period_collections;

                                $opening = $opening_sales - $opening_returns - $opening_collections;
                                $outStanding = $opening + $period_sales - $period_returns - $period_collections;

                                // Due ratio calculation
                                $client_total_sales = $opening_sales + $period_sales;
                                $client_total_returns = $opening_returns + $period_returns;
                                $client_total_collections = $opening_collections + $period_collections;
                                $net_sales = $client_total_sales - $client_total_returns;

                                if ($client_total_collections == 0) {
                                    $averagePercent = 100;
                                } elseif ($net_sales != 0) {
                                    $percent = ($client_total_collections / $net_sales) * 100;
                                    $averagePercent = round(100 - $percent, 2);
                                } else {
                                    $averagePercent = 0;
                                }
                                $barWidth = max(0, min(100, round($averagePercent)));
                            @endphp
                            @if ($outStanding == 0)
                                @continue
                            @endif
                            @php $sl++; @endphp
                            <tr>
                                <td class="px-3 text-center" width="40px">{{ $sl }}</td>
                                <td class="px-3">{{ $row->client_name }}</td>
                                <td class="px-3">{{ $row->client_phone }}</td>
                                <td class="text-end px-3">{{ number_format($opening, 2, '.', ',') }}</td>
                                <td class="text-end px-3">{{ number_format($period_sales, 2, '.', ',') }}</td>
                                <td class="text-end px-3">{{ number_format($period_collections, 2, '.', ',') }}</td>
                                <td class="text-end px-3">{{ number_format($period_returns, 2, '.', ',') }}</td>
                                <td class="text-end px-3">{{ number_format($outStanding, 2, '.', ',') }}</td>
                                <td class="text-center px-3">{{ @$row->staff_name }}</td>
                                <td class="text-center px-3">
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-success" role="progressbar"
                                            style="width:{{ $barWidth }}%; height:5px;"
                                            aria-valuenow="{{ $barWidth }}" aria-valuemin="0" aria-valuemax="100">
                                        </div>
                                    </div>
                                    <span class="progress-parcent">{{ number_format($averagePercent, 2, '.', ',') }}%</span>
                                </td>
                            </tr>
                            @php
                                $total_opening += $opening;
                                $total_sales_sum += $period_sales;
                                $total_collection += $period_collections;
                                $total_return += $period_returns;
                                $total_outstanding += $outStanding;
                            @endphp
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th class="text-end" colspan="3">Total Summary</th>
                            <th class="text-end">{{ number_format($total_opening, 2, '.', ',') }}</th>
                            <th class="text-end">{{ number_format($total_sales_sum, 2, '.', ',') }}</th>
                            <th class="text-end">{{ number_format($total_collection, 2, '.', ',') }}</th>
                            <th class="text-end">{{ number_format($total_return, 2, '.', ',') }}</th>
                            <th class="text-end">{{ number_format($total_outstanding, 2, '.', ',') }}</th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection

@push('js')
    <script type="text/javascript">
        $(document).ready(function() {
            $('#dataTable').DataTable({
                "order": false,
                paging: false, // sob row ekshathe print hobe
                dom: 'Bfrtip',
                buttons: [
                    'excelHtml5',
                    {
                        text: '<i class="fal fa-print"></i> Print',
                        className: 'getPrint',
                        action: function() {
                            window.print();
                        }
                    },
                ]
            });

            $(document).on('change', '#distribution', function() {
                let distribution = $(this).val();
                let url = "{{ Route('admin.client-outstanding.index') }}";
                $.ajax({
                    url: url,
                    type: "POST",
                    data: {
                        _method: 'GET',
                        distribution: distribution,
                        get_location: true,
                    },
                    success: function(response) {
                        if (response.status == 'success') {
                            $('#location_id option').remove();
                            $('#location_id').append('<option value=""></option>');
                            $.each(response.locations, function(key, value) {
                                var html =
                                    `<option value="${value.id}">${value.name}</option>`;
                                $('#location_id').append(html);
                            });
                        }
                    }
                });
            });

            $(document).on('click', '#filter_btn', function(e) {
                e.preventDefault();
                $('.filter_form').submit();
            });
        });
    </script>
@endpush