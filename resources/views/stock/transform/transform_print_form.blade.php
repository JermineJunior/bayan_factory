@extends('layouts.app')

@section('css')
    <style>
        .card {
            border: none !important;
        }

        .invoice {
            width: 80%;
            margin: 20px auto;
            padding: 20px;
            background-color: #fff;
        }

        .invoice-header {
            padding: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 7px solid #042d7a;
        }

        .invoice-header img {
            width: 100px;
        }

        .invoice-header h1 {
            margin: 0;
            font-size: 24px;
        }

        .invoice-details {
            display: flex;
            justify-content: space-between;
            text-align: right;
            direction: rtl;
            margin-top: 15px;
            padding: 10px;
            background-color: #f9f9f9;
            border-radius: 8px;
            font-size: 16px;
        }

        .invoice-details div {
            flex: 1;
            padding: 0 10px;
        }

        .table-container {
            position: relative;
        }

        .table-container::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('{{ asset('image/logo/17307014763895.png') }}');
            background-repeat: no-repeat;
            background-position: center;
            background-size: contain;
            opacity: 0.06;
            z-index: 1;
        }

        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            background-color: transparent;
            position: relative;
            z-index: 2;
        }

        .invoice-table th,
        .invoice-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
        }

        .invoice-table tfoot {
            background: #f9f9f9;
        }

        .invoice-table tfoot th,
        .invoice-table tfoot td {
            border: none;
            padding: 8px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }

        .invoice-footer {
            margin-top: 25px;
            padding: 15px;
            background-color: #f0f9ff;
            border-top: 3px solid #042d7a;
            border-radius: 8px;
            font-size: 15px;
            color: #042d7a;
            text-align: center;
            direction: rtl;
            line-height: 1.8;
            font-weight: 500;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }


        @media print {
            @page{
                size: 148 mm;
            }            
            #print_Button {
                display: none !important;
            }

            .invoice-footer {
                page-break-inside: avoid;
            }
        }
    </style>
@endsection

@section('content')
    <div class="row row-sm">
        <div class="col-md-12 col-xl-12">
            <div class=" main-content-body-invoice" id="print">
                <div class="card card-invoice">
                    <div class="card-body">
                        <div class="col-xl-12">
                            <div class="card">
                                <div class="card-body">
                                    <div class="invoice">
                                        <div class="invoice-header">
                                            @if (GeneralSiteSettings('logo'))
                                                <img src="{{ asset('image/logo/' . GeneralSiteSettings('logo')) }}"
                                                    alt="Logo">
                                            @endif
                                            <div class="text-center">
                                                <h1>{{ GeneralSiteSettings('name') }}</h1>
                                                <h6>{{ $branch->address ?? '' }}</h6>
                                                <h6>{{ GeneralSiteSettings('phone') }}</h6>
                                            </div>
                                            @if (GeneralSiteSettings('logo'))
                                                <img src="{{ asset('image/logo/' . GeneralSiteSettings('logo')) }}"
                                                    alt="Logo">
                                            @endif
                                        </div>

                                        <div class="invoice-details">
                                            <div>
                                                {{-- <p><strong>رقم الفاتورة:</strong> {{ $sale_invoice->invoice_number }}</p> --}}
                                                {{-- <p><strong>:</strong></p> --}}
                                            </div>
                                            <div>
                                                {{-- <p><strong>المنتج :</strong>
                                                    {{ $product->name}}
                                                </p> --}}
                                                {{-- <p><strong>الي المخزن:</strong> {{ $stock_to }}
                                                </p> --}}
                                            </div>
                                            <div>
                                                <p><strong>نوع الفاتورة:</strong>
                                                    امر تحويل مخزني
                                            </div>                                             
                                            {{-- <div>
                                                <p><strong>اسم المندوب:</strong>
                                                    {{ $sale_invoice->representative->tree4_name ?? '---' }}</p>
                                            </div> --}}
                                        </div>

                                        <div class="table-container">
                                            <table class="invoice-table">
                                                <thead>
                                                    <tr>
                                                        <th class="w-30p">المنتج</th>
                                                        <th>مخزن الصرف</th>
                                                        <th >مخزن الإستلام</th>
                                                        <th>الكمية</th>
                                                        <th>تاريخ</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($transform_data as $item)
                                                        <tr>
                                                            {{-- <td>{{ $loop->iteration }}</td> --}}
                                                            <td class="wd-30p">{{ $item['name'] }}</td>
                                                            <td class="wd-30p">{{ $item['stock_from'] }}</td>
                                                            <td class="wd-30p">{{ $item['stock_to'] }}</td>
                                                            <td class="wd-15p">{{ number_format($item['quantity'], 2) }}</td>
                                                            <td class="wd-30p">{{ $item['created_at']}}
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>

                                    </div>
                                </div><!-- bd -->
                            </div><!-- bd -->
                        </div>
                        <hr class="mg-b-40">
                        <button class="btn btn-primary float-left mt-3 mr-2" id="print_Button" onclick="printDiv()">
                            <i class="mdi mdi-printer ml-1"></i> طبـاعة
                        </button>
                    </div>
                </div>
            </div>
        </div><!-- COL-END -->
    </div>
@endsection

@section('js')
    <script>

// $(document).ready(function(){
//     printDiv();
// }) 
        function printDiv() {
            var printContents = document.getElementById('print').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            window.location.href = '{{ route('sale_invoice.create') }}';
        }
    </script>
@endsection
