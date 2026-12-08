@extends('layouts.app')

@section('css')
    <style>
        @media print {
            #print_Button {
                display: none !important;
            }
        }
    </style>
@endsection

@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto"> ادارة المصروفات</h5><span class="text-muted mt-1 tx-13 mr-2 mb-0">/
                    ايصال مالي</span>
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection

@section('content')
    <!-- row opened -->
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card" id="print">
                <div class="card-body" >
                    <h2 style="text-align: center; margin-bottom: 30px;">إيصال صرف</h2>

                    <div class="table-responsive">

                        <table style="width: 100%; border-collapse: collapse; font-size: 18px;">
                            <tr>
                                <td><strong>رقم الإيصال:</strong></td>
                                <td>#{{ $expense->id }}</td>
                            </tr>
                            <tr>
                                <td><strong>التاريخ:</strong></td>
                                <td>{{ ($expense->date ?? $expense->created_at)->format('Y/m/d') }}</td>
                            </tr>
                            <tr>
                                <td><strong>اسم الحساب:</strong></td>
                                <td>{{ $expense->madin->tree4_name }}</td>
                            </tr>
                            @if ($expense->cach_id != '')
                                <tr>
                                    <td><strong>اسم الخزنة:</strong></td>
                                    <td>{{ $expense->cach->tree4_name }}</td>
                                </tr>
                            @endif
                            @if ($expense->bank_id != '')
                                <tr>
                                    <td><strong>اسم البنك:</strong></td>
                                    <td>{{ $expense->bankName->tree4_name }}</td>
                                </tr>
                            @endif

                            <tr>
                                <td><strong>المبلغ:</strong></td>
                                <td>
                                    {{ number_format($expense->cach_name + $expense->bank_name, 2) }} جنيه
                                    @if ((int) $expense->currency_id !== (int) $expense->base_currency_id)
                                        <br>
                                        <small>
                                            {{ number_format(($expense->cash_original ?? 0) + ($expense->bank_original ?? 0), 2) }}
                                            {{ $expense->currency->code ?? '' }} ×
                                            {{ \App\Models\ExchangeRate::formatRate($expense->exchange_rate) }} =
                                            {{ number_format($expense->cach_name + $expense->bank_name, 2) }} SDG
                                        </small>
                                    @endif
                                    @if ($expense->usd_rate !== null && (int) $expense->currency_id !== (int) (\App\Models\Currency::reference()?->id))
                                        <br>
                                        <small class="text-muted">
                                            سعر الدولار بتاريخ العملية: {{ \App\Models\ExchangeRate::formatRate($expense->usd_rate) }}
                                        </small>
                                    @endif
                                </td>
                            </tr>
                            
                            <tr>
                                <td><strong>البيان:</strong></td>
                                <td>{{ $expense->note ?? '-' }}</td>
                            </tr>
                        </table>

                        <hr style="margin: 40px 0;">

                        <div class="d-flex justify-content-between">
                            <p><strong>التوقيع:</strong> ____________________________</p>
                            <button class="btn btn-primary float-left mt-3 mr-2" id="print_Button" onclick="printDiv()">
                                <i class="mdi mdi-printer ml-1"></i> طبـاعة </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
    </div>
@endsection

@section('js')
    <script>
        function printDiv() {
            var printContents = document.getElementById('print').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            location.reload();
        }
    </script>
@endsection
