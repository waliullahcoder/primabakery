@extends('layouts.admin.create_app')

@section('content')
    <div class="row g-3">
        <div class="col-lg-4 col-sm-6">
            <label for="client_id" class="form-label"><b>Client <span class="text-danger">*</span></b></label>
            <select name="client_id" id="client_id" class="select form-select" data-placeholder="Select Client" required>
                <option value=""></option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}"
                        {{ old('client_id') && old('client_id') == $client->id ? 'selected' : '' }}>{{ $client->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-4 col-sm-6">
            <label for="payment_no" class="form-label"><b>Payment No <span class="text-danger">*</span></b></label>
            <input type="text" class="form-control" readonly name="payment_no" id="payment_no" placeholder="Payment No"
                value="{{ $payment_no }}" required>
        </div>
        <div class="col-lg-4 col-sm-6">
            <label for="payment_date" class="form-label"><b>Payment Date <span class="text-danger">*</span></b></label>
            <input type="text" class="form-control custom-input date_picker" id="payment_date" name="payment_date"
                value="{{ old('payment_date') ? date('d-m-Y', strtotime(old('payment_date'))) : date('d-m-Y') }}"
                placeholder="Payment Date" required>
        </div>
        <div class="col-lg-3 col-sm-6">
            <label for="payment_type" class="form-label"><b>Payment Type <span class="text-danger">*</span></b></label>
            <select name="payment_type" id="payment_type" class="select form-select" required>
                <option value="Cash" {{ old('payment_type') == 'Cash' ? 'selected' : '' }}>Cash</option>
                <option value="Bank" {{ old('payment_type') == 'Bank' ? 'selected' : '' }}>Bank</option>
            </select>
        </div>
        <div class="col-lg-3 col-sm-6">
            <label for="coa_setup_id" class="form-label"><b>Account Heads <span class="text-danger">*</span></b></label>
            <select name="coa_setup_id" id="coa_setup_id" class="select form-select" data-placeholder="Select Account Head"
                required>
                <option value="">Select Account Head</option>
                @foreach ($cash_heads as $cash_head)
                    <option value="{{ $cash_head->id }}">{{ $cash_head->head_name . ' - ' . $cash_head->head_code }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-3 col-sm-6">
            <label for="collection_type" class="form-label"><b>Collection Type <span
                        class="text-danger">*</span></b></label>
            <select name="collection_type" id="collection_type" class="select form-select" required>
                <option value="collection" {{ old('collection_type') == 'collection' ? 'selected' : '' }}>Collection
                </option>
                <!-- <option value="advance" {{ old('collection_type') == 'advance' ? 'selected' : '' }}>Advance</option>
                <option value="adjust" {{ old('collection_type') == 'adjust' ? 'selected' : '' }}>Adjust</option> -->
                
            </select>
        </div>
        <div class="col-lg-3 col-sm-6">
            <label for="balance" class="form-label"><b>Balance</b></label>
            <input type="text" class="form-control" id="balance" name="balance" placeholder="Balance" readonly
                value="{{ old('balance') ? old('balance') : 0 }}">
        </div>
        <div class="col-lg-4 col-sm-6">
            <label for="staff_id" class="form-label"><b>Staff <span class="text-danger">*</span></b></label>
            <select name="staff_id" id="staff_id" class="select form-select" data-placeholder="Select Staff" required>
                @foreach ($staffs as $staff)
                    <option value="{{ $staff->id }}" {{ Auth::user()->staff_id == $staff->id ? 'selected' : '' }}>
                        {{ $staff->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-4 col-sm-6">
            <label for="remarks" class="form-label"><b>Remarks</b></label>
            <input type="text" class="form-control" id="remarks" name="remarks" placeholder="Remarks">
        </div>
        <div class="col-lg-4 col-sm-6">
            <label for="total_collection" class="form-label"><b>Total Collection</b></label>
            <input type="text" class="form-control" id="total_collection" name="total_collection" value="0"
                placeholder="Total Collection">
        </div>

        {{-- Sales list: collection / adjust select korle e dekhabe --}}
        <div class="col-12" id="sales_area" style="display: none;">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0">
                    <thead class="bg-primary text-white align-middle text-nowrap">
                        <tr>
                            <th class="text-center">SL#</th>
                            <th>Invoice No</th>
                            <th class="text-center">Sale Amount</th>
                            <th class="text-center">Previous Collection</th>
                            <th class="text-center">Current Collection</th>
                            <th class="text-center">Due Amount</th>
                            <th>
                                <div class="custom-control custom-checkbox w-fit mx-auto">
                                    <input type="checkbox" class="custom-control-input" name="selectAll" id="checkAll">
                                    <label for="checkAll" class="custom-control-label"></label>
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody id="tbody"></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script type="text/javascript">
        $(document).ready(function() {

            if ($.fn.datepicker) {
                $(".date_picker").datepicker({
                    format: 'dd-mm-yyyy',
                    changeMonth: true,
                    changeYear: true,
                }).datepicker('setDate', 'today');
            }

            var url = "{{ Route('admin.collection.create') }}";

            var salesData = [];
            var salesLoaded = false;

            // ---------- Helpers ----------
            function isListType() {
                var t = $('#collection_type').val();
                return t == 'collection' || t == 'adjust';
            }

            function getBalance() {
                return Math.round((+$('#balance').val()) * 100) / 100;
            }

            function toggleSalesArea() {
                if (isListType() && $('#client_id').val()) {
                    $('#sales_area').show();
                } else {
                    $('#sales_area').hide();
                    $('#checkAll').prop('checked', false);
                }
            }

            function emptyRow(msg, cls) {
                $('#tbody').html('<tr><td colspan="7" class="text-center ' + cls + '">' + msg + '</td></tr>');
            }

            function calcTotal() {
                var total = 0;
                $('.curr_collection').each(function() {
                    total += +$(this).val();
                });
                $('#total_collection').val(total);
            }

            function syncCheckAll() {
                var all = $('.multi_checkbox').length;
                var checked = $('.multi_checkbox:checked').length;
                $('#checkAll').prop('checked', all > 0 && all == checked);
            }

            // ---------- Balance + type onujayi list render ----------
            function renderSales() {
                var type = $('#collection_type').val();
                var balance = getBalance();

                $('#tbody').html('');
                $('#total_collection').val(0);
                $('#checkAll').prop('checked', false);
                toggleSalesArea();

                if (!isListType() || !salesLoaded) {
                    return;
                }

                // Collection: balance minus (due ache) hole e sale dekhabe
                if (type == 'collection' && balance >= 0) {
                    emptyRow('Ei client er kono due nai (Balance: ' + balance + ')', 'text-muted');
                    return;
                }

                // Adjust: balance plus (advance ache) hole e sale dekhabe
                if (type == 'adjust' && balance <= 0) {
                    emptyRow('Ei client er adjust korar moto advance balance nai (Balance: ' + balance + ')', 'text-muted');
                    return;
                }

                if (salesData.length == 0) {
                    emptyRow('Ei client er kono due sale nai', 'text-muted');
                    return;
                }

                var i = 1;
                salesData.forEach(function(item) {
                    var saleAmount = +item.total_amount - +item.discount;
                    var prevCollection = +item.total_paid + +item.returned_amount;

                    var tr = `
                        <tr>
                            <td class="text-center"><b>${i++}</b></td>
                            <td>${item.invoice}</td>
                            <td class="text-center">
                                ${saleAmount}
                                <input type="hidden" class="amount" id="amount_${item.id}" name="amount[${item.id}]" value="${saleAmount}">
                            </td>
                            <td class="text-center">
                                ${prevCollection}
                                <input type="hidden" class="prev_collection" id="prev_collection_${item.id}" name="prev_collection[${item.id}]" value="${prevCollection}">
                            </td>
                            <td class="text-center">
                                <input type="number" step=".01" value="0" id="collection_${item.id}" name="collection[${item.id}]" max="${item.collectionable_amount}" class="curr_collection text-center mx-auto" style="width: 200px;">
                            </td>
                            <td class="text-center">
                                <span class="due" id="due_span_${item.id}">${item.collectionable_amount}</span>
                                <input type="hidden" class="due_amount" id="due_amount_${item.id}" name="due[${item.id}]" value="${item.collectionable_amount}">
                            </td>
                            <td>
                                <div class="custom-control custom-checkbox w-fit mx-auto">
                                    <input type="checkbox" class="custom-control-input multi_checkbox" name="sales_id[]"
                                        value="${item.id}" id="sale_chk_${item.id}">
                                    <label for="sale_chk_${item.id}" class="custom-control-label"></label>
                                </div>
                            </td>
                        </tr>`;
                    $('#tbody').append(tr);
                });
            }

            // ---------- Client er balance + sale load ----------
            function loadSales() {
                var client_id = $('#client_id').val();

                salesData = [];
                salesLoaded = false;
                $('#tbody').html('');
                $('#total_collection').val(0);
                $('#checkAll').prop('checked', false);

                if (!client_id) {
                    $('#balance').val(0);
                    toggleSalesArea();
                    return;
                }

                toggleSalesArea();
                emptyRow('Loading...', '');

                $.ajax({
                    url: url,
                    type: "POST",
                    data: {
                        _method: 'GET',
                        client_id: client_id
                    },
                    success: function(response) {
                        if (response.status != 'success') {
                            emptyRow('Data load kora jayni', 'text-danger');
                            return;
                        }

                        salesData = response.sales;
                        salesLoaded = true;
                        $('#balance').val(response.balance);

                        renderSales();
                    },
                    error: function(xhr) {
                        console.log(xhr.responseText);
                        emptyRow('Server error, console check koro', 'text-danger');
                    }
                });
            }

            // ---------- Events ----------
            $(document).on('change', '#payment_type', function() {
                var type = $(this).val();
                $('#coa_setup_id option').remove();
                $.ajax({
                    url: url,
                    type: "POST",
                    data: {
                        _method: 'GET',
                        type: type,
                        get_heads: true,
                    },
                    success: function(response) {
                        if (response.status == 'success') {
                            $('#coa_setup_id').append('<option value="">Select Account Head</option>');
                            response.cash_heads.forEach(function(item) {
                                $('#coa_setup_id').append(
                                    `<option value="${item.id}">${item.head_name} - ${item.head_code}</option>`);
                            });
                        }
                    }
                });
            });

            // Client change -> balance + list load
            $(document).on('change', '#client_id', function() {
                loadSales();
            });

            // Type change -> abar render (ajax lagbe na)
            $(document).on('change', '#collection_type', function() {
                if (isListType() && $('#client_id').val() && !salesLoaded) {
                    loadSales();
                } else {
                    renderSales();
                }
            });

            $(document).on('wheel keyup change', '.curr_collection', function() {
                var collection = +$(this).val();
                var max = +$(this).attr('max');
                if (collection > max) {
                    collection = max;
                    $(this).val(max);
                }

                $(this).closest('tr').find('.multi_checkbox').prop('checked', collection > 0);

                var due = +$(this).closest('tr').find('.due_amount').val();
                $(this).closest('tr').find('.due').text((due - collection).toFixed(2));

                calcTotal();
                syncCheckAll();
            });

            $(document).on('change', '#checkAll', function() {
                var checked = $(this).is(':checked');
                var total = 0;

                $('.multi_checkbox').each(function() {
                    var id = $(this).val();
                    var due = +$('#due_amount_' + id).val();

                    if (checked) {
                        $('#collection_' + id).val(due);
                        $('#due_span_' + id).text(0);
                        total += due;
                    } else {
                        $('#collection_' + id).val(0);
                        $('#due_span_' + id).text(due);
                    }
                    $(this).prop('checked', checked);
                });

                $('#total_collection').val(checked ? total : 0);
            });

            $(document).on('change', '.multi_checkbox', function() {
                var id = $(this).val();
                var due = +$('#due_amount_' + id).val();
                if ($(this).is(':checked')) {
                    $('#collection_' + id).val(due);
                    $('#due_span_' + id).text(0);
                } else {
                    $('#collection_' + id).val(0);
                    $('#due_span_' + id).text(due);
                }
                calcTotal();
                syncCheckAll();
            });

            // Total collection e Enter -> sale gulote auto distribute
            $('#total_collection').keypress(function(e) {
                if ((e.keyCode ? e.keyCode : e.which) != 13) {
                    return;
                }
                e.preventDefault();

                var totalAmount = +$(e.target).val();
                var balance = getBalance();
                var type = $('#collection_type').val();

                if (type == 'adjust' && totalAmount > balance) {
                    swal({
                        title: "<small class='text-danger'>Error!</small>",
                        type: "error",
                        text: 'Collection amount should not be cross Ballance!',
                        timer: 1000,
                        html: true,
                    });
                    return;
                }

                if (type == 'collection' && totalAmount > Math.abs(balance)) {
                    totalAmount = Math.abs(balance);
                    $(e.target).val(totalAmount);
                }

                $('.multi_checkbox').each(function() {
                    var id = $(this).val();
                    var due_amount = +$('#due_amount_' + id).val();

                    if (totalAmount > 0) {
                        if (due_amount > totalAmount) {
                            $('#due_span_' + id).text((due_amount - totalAmount).toFixed(2));
                            $('#collection_' + id).val(totalAmount);
                            totalAmount = 0;
                        } else {
                            $('#due_span_' + id).text(0);
                            $('#collection_' + id).val(due_amount);
                            totalAmount -= due_amount;
                        }
                        $(this).prop('checked', true);
                    }
                });

                syncCheckAll();
            });

            // Page load e (old input / browser back) client select thakle load koro
            if ($('#client_id').val()) {
                loadSales();
            }
            toggleSalesArea();
        });
    </script>
@endpush