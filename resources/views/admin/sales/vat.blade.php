<!DOCTYPE html>
<html lang="bn">

<head>
    <meta charset="UTF-8">
    <title>{{ $report_title }}</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
    @font-face {
        font-family: solaimanlipi;
        src: url("{{ asset('backend/fonts/solaimanlipi/solaimanlipi_20-04-07.woff') }}") format("woff"),
        url("{{ asset('backend/fonts/solaimanlipi/solaimanlipi_20-04-07.ttf') }}") format("truetype");
    }

    * {
        box-sizing: border-box;
    }

    @page {
        size: A4 portrait;
        margin: 5mm;
    }

    body {
        margin: 0;
        padding: 0;
        font-family: solaimanlipi, sans-serif;
        font-size: 10px;
        color: #000;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .chalan_wrapper {
        width: 100%;
        min-height: 287mm;
        padding: 3mm;
        background: #568fd1 !important;
       
        color: #000;
    }

    /* HEADER */

    .chalan-header {
        width: 100%;
    }

    .header-top {
        position: relative;
        text-align: center;
        padding: 0 0 3px;
        line-height: 1.3;
    }

    .header-top h1 {
        font-size: 14px;
        font-weight: bold;
        margin: 0;
    }

    .header-top h2 {
        font-size: 13px;
        font-weight: bold;
        margin: 1px 0;
    }

    .header-top h3 {
        font-size: 10px;
        font-weight: normal;
        margin: 2px 0;
    }

    .copy {
        position: absolute;
        top: 0;
        right: 17%;
        font-size: 10px;
        font-weight: bold;
    }

    .musok {
        position: absolute;
        top: 20px;
        right: 0;
        font-size: 11px;
        font-weight: bold;
    }

    .header-middle {
        padding: 3px 0 5px;
        line-height: 1.6;
    }

    .label-wrapper {
        display: flex;
        gap: 4px;
        align-items: baseline;
    }

    .header-label {
        font-weight: bold;
        white-space: nowrap;
    }

    .label-val {
        font-weight: normal;
    }

    /* CUSTOMER INFORMATION */

    .header-bottom {
        width: 100%;
        margin-top: 2px;
        font-size: 9px;
    }

    .info-table {
        width: 100%;
        border-collapse: collapse;
    }

    .info-table td {
        padding: 2px 3px;
        vertical-align: top;
    }

    .info-table .right-value {
        width: 26%;
        white-space: nowrap;
    }

    .invoice-number {
        font-size: 19px;
        font-weight: bold;
        text-align: center;
    }

    .invoice-date {
        font-size: 17px;
        font-weight: bold;
        text-align: center;
    }

    /* PRODUCT TABLE */

    .chalan-body {
        width: 100%;
        margin-top: 4px;
    }

    .content-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        border: 2px solid #000;
        font-size: 8px;
    }

    .content-table th,
    .content-table td {
        border: 1px solid #000;
        padding: 3px 2px;
        vertical-align: middle;
        text-align: center;
        line-height: 1.25;
        overflow-wrap: break-word;
    }

    .content-table thead th {
        font-weight: bold;
        height: 43px;
        font-size: 8px;
    }

    .content-table .serial {
        width: 4%;
    }

    .content-table .product {
        width: 18%;
        text-align: left;
    }

    .content-table .unit {
        width: 6%;
    }

    .content-table .qty {
        width: 6%;
    }

    .content-table .rate {
        width: 8%;
    }

    .content-table .amount {
        width: 9%;
    }

    .content-table .sd-rate {
        width: 6%;
    }

    .content-table .sd-amount {
        width: 9%;
    }

    .content-table .vat-rate {
        width: 22%;
    }

    .content-table .vat-amount {
        width: 6%;
    }

    .content-table .total {
        width: 6%;
    }

    .content-table tbody tr {
        min-height: 32px;
    }

    .content-table tbody td {
        height: 32px;
    }

    .content-table tbody td.product-name {
        text-align: left;
        padding-left: 5px;
        font-weight: bold;
    }

    .exemption-text {
        text-align: left !important;
        font-size: 7px;
        line-height: 1.3 !important;
    }

    .content-table tfoot th {
        font-weight: bold;
        padding: 5px 2px;
        font-size: 9px;
    }

    /* FOOTER */

    .chalan-footer {
        display: flex;
        justify-content: space-between;
        width: 100%;
        margin-top: 15px;
        min-height: 40mm;
        font-size: 11px;
    }

    .footer-left {
        width: 55%;
        padding: 15px 10px;
        font-weight: bold;
    }

    .footer-right {
        width: 40%;
        line-height: 1.8;
        font-weight: bold;
    }

    .footer-right h3 {
        font-size: 11px;
        margin: 0 0 3px;
        font-weight: bold;
    }

    .footer-right p {
        margin: 0;
    }

    @media print {

        html,
        body {
            width: 100%;
            background: #ffff !important;
        }

        .chalan_wrapper {
            background: #ffff !important;
            min-height: 287mm;
        }

        .content-table tr {
            page-break-inside: avoid;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
    </style>
</head>

<body>

    @php
    $total_vat = 0;
    $total_qty = 0;
    $total_net_amount = 0;
    $total_net_amount_with_vat = 0;

    // Zero VAT / Exempted VAT
    $vat_rate = 0;

    $exemption_text = 'এই চালানের মাধ্যমে সরবরাহকৃত পণ্য এস.আর.ও. নং- ১৬৩-আইন/২০২২/১৭৬-মূসক, তারিখ: ০১ জুন, ২০২২ এর
    টেবিল: ৩ (উৎপাদন পর্যায়ে) অব্যাহতিপ্রাপ্ত।';
    @endphp

    <div class="chalan_wrapper">

        <!-- HEADER -->
        <header class="chalan-header">

            <div class="header-top">

                <div class="copy">প্রথম কপি</div>

                <div class="musok">মূসক-৬.৩</div>

                <h1>গণপ্রজাতন্ত্রী বাংলাদেশ সরকার</h1>
                <h2>জাতীয় রাজস্ব বোর্ড</h2>
                <h2>কর চালানপত্র</h2>

                <h3>
                    [বিধি ৪০ এর উপ-বিধি (১) এর দফা (গ) ও দফা (চ) দ্রষ্টব্য]
                </h3>

            </div>

            <div class="header-middle">

                <div class="label-wrapper">
                    <label class="header-label">নিবন্ধিত ব্যক্তির নামঃ</label>
                    <span class="label-val">Prima Bakery</span>
                </div>

                <div class="label-wrapper">
                    <label class="header-label">নিবন্ধিত ব্যক্তির বিআইএনঃ</label>
                    <span class="label-val">001223862-0202</span>
                </div>

                <div class="label-wrapper">
                    <label class="header-label">চালানপত্র ইস্যুর ঠিকানাঃ</label>
                    <span class="label-val">
                        Bread Pit, Prima Bakery, 103, Al-Helal Club Road,
                        Mendipur, Demra-1360
                    </span>
                </div>

            </div>

            <!-- CUSTOMER INFORMATION -->

            <div class="header-bottom">

                <table class="info-table">

                    <tr>
                        <td>
                            <b>ক্রেতার নামঃ</b>
                            {{ @$data->client->name }}
                        </td>

                        <td class="right-value">
                            <b>চালান পত্র নম্বরঃ 
                                <span style="font-size:2em; padding:10px;">{{ $data->invoice }}</span>
                            </b>
                            <!-- <div class="invoice-number">
                                {{ $data->invoice }}
                            </div> -->
                            
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <b>ক্রেতার বিআইএনঃ {{ @$data->client->bin_no }} </b>
                            
                        </td>

                        <td class="right-value">
                            <b>ইস্যুর তারিখঃ <span style="font-size:2em; padding:10px;">{{ date('d/m/Y', strtotime($data->date)) }}</span></b>
                            <!-- <div class="invoice-date">
                                {{ date('d/m/Y', strtotime($data->date)) }}
                            </div> -->
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <b>ক্রেতার ঠিকানাঃ</b>
                            {{ @$data->client->address }}
                        </td>

                        <td>
                            <b>ইস্যুর সময়ঃ</b>
                            {{ date('h:i:s A', strtotime($data->updated_at)) }}
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <b>সরবরাহের গন্তব্যস্থলঃ</b>
                            {{ @$data->client->address }}
                        </td>

                        <td></td>
                    </tr>

                    <tr>
                        <td>
                            <b>যানবাহনের প্রকৃতি ও নম্বরঃ</b>
                            {{ @$data->deliveryList->delivery->delivery->vehicle->type
                            ?? @$data->deliveryList->delivery->vehicle->type }}
                        </td>

                        <td></td>
                    </tr>

                </table>

            </div>

        </header>

        <!-- PRODUCT TABLE -->

        <div class="chalan-body">

            <table class="content-table">

                <thead>
                    <tr>
                        <th class="serial">
                            ক্রমিক
                        </th>

                        <th class="product">
                            পণ্য বা সেবার বর্ণনা
                            (প্রযোজ্য ক্ষেত্রে ব্র্যান্ড নামসহ)
                        </th>

                        <th class="unit">
                            সরবরাহের একক
                        </th>

                        <th class="qty">
                            পরিমাণ
                        </th>

                        <th class="rate">
                            একক মূল্য
                            (টাকায়)
                        </th>

                        <th class="amount">
                            মোট মূল্য
                            (টাকায়)
                        </th>

                        <th class="sd-rate">
                            সম্পূরক
                            শুল্কের হার
                        </th>

                        <th class="sd-amount">
                            সম্পূরক শুল্কের পরিমাণ
                            (টাকায়)
                        </th>

                        <th class="vat-rate">
                            মূল্য সংযোজন করের হার/
                            সুনির্দিষ্ট কর
                        </th>

                        <th class="vat-amount">
                            মূল্য সংযোজন করের পরিমাণ
                            (টাকায়)
                        </th>

                        <th class="total">
                            সকল প্রকার শুল্ক ও করসহ মূল্য
                        </th>
                    </tr>

                    <tr>
                        <th>(১)</th>
                        <th>(২)</th>
                        <th>(৩)</th>
                        <th>(৪)</th>
                        <th>(৫)</th>
                        <th>(৬)</th>
                        <th>(৭)</th>
                        <th>(৮)</th>
                        <th>(৯)</th>
                        <th>(১০)</th>
                        <th>(১১)</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach ($data->list as $row)

                    @php
                    $net_amount = $row->amount - $row->discount;

                    // Zero VAT
                    $vat = 0;

                    $total_amount = $net_amount + $vat;

                    $total_vat += $vat;
                    $total_qty += $row->qty;
                    $total_net_amount += $net_amount;
                    $total_net_amount_with_vat += $total_amount;
                    @endphp

                    <tr>

                        <td>
                            {{ $loop->iteration }}
                        </td>

                        <td class="product-name">
                            {{ @$row->product->name }}
                        </td>

                        <td>
                            {{ @$row->product->attribute->name }}
                        </td>

                        <td>
                            {{ number_format($row->qty, 2, '.', ',') }}
                        </td>

                        <td>
                            {{ number_format($row->rate, 2, '.', ',') }}
                        </td>

                        <td>
                            {{ number_format($net_amount, 2, '.', ',') }}
                        </td>

                        <td></td>

                        <td></td>

                        <td class="exemption-text">
                            {{ $exemption_text }}
                        </td>

                        <td>
                            {{ number_format($vat, 2, '.', ',') }}
                        </td>

                        <td>
                            {{ number_format($total_amount, 2, '.', ',') }}
                        </td>

                    </tr>

                    @endforeach

                </tbody>

                <tfoot>

                    <tr>

                        <th colspan="5">
                            সর্বমোট
                        </th>

                        <th>
                            {{ number_format($total_net_amount, 2, '.', ',') }}
                        </th>

                        <th></th>

                        <th></th>

                        <th></th>

                        <th>
                            {{ number_format($total_vat, 2, '.', ',') }}
                        </th>

                        <th>
                            {{ number_format($total_net_amount_with_vat, 2, '.', ',') }}
                        </th>

                    </tr>

                </tfoot>

            </table>

        </div>

        <!-- FOOTER -->

        <footer class="chalan-footer">

            <div class="footer-left">

                (১) সকল প্রকার কর ব্যতীত মূল্য।

            </div>

            <div class="footer-right">

                <h3>
                    প্রতিষ্ঠান কর্তৃপক্ষের দায়িত্বপ্রাপ্ত ব্যক্তির
                </h3>

                <p>
                    নামঃ ______________________
                </p>

                <p>
                    পদবীঃ _____________________
                </p>

                <p>
                    স্বাক্ষরঃ ___________________
                </p>

                <p>
                    সীলঃ ______________________
                </p>

            </div>

        </footer>

    </div>

    <script>
    window.onload = function() {
        window.print();
    };
    </script>

</body>

</html>