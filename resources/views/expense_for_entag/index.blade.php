@extends('layouts.app')
@section('css')
    <link href="{{ URL::asset('assets/plugins/datatable/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/buttons.bootstrap4.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/jquery.dataTables.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.dataTables.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto"> مصروفات قيد التنفيذ</h5><span
                    class="text-muted mt-1 tx-13 mr-2 mb-0">/ القائمة</span>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header pb-0">
                    @if ($errors->any())
                        <div class="alert alert-outline-danger" role="alert">
                            <button aria-label="Close" class="close" data-dismiss="alert" type="button">
                                <span aria-hidden="true">&times;</span></button>
                            @foreach ($errors->all() as $error)
                                <strong>خطأ!</strong> {{ $error }}
                            @endforeach
                        </div>
                    @endif
                    @if (session()->has('success_created'))
                        <script>
                            window.onload = function() {
                                notif({
                                    msg: " تم حفط البيانات بنجاح",
                                    type: "success"
                                })
                            }
                        </script>
                    @endif
                    @if (session()->has('success_updated'))
                        <script>
                            window.onload = function() {
                                notif({
                                    msg: " تم تحديث البيانات بنجاح",
                                    type: "success"
                                })
                            }
                        </script>
                    @endif
                    @if (session()->has('success_deleted'))
                        <script>
                            window.onload = function() {
                                notif({
                                    msg: " تم حذف البيانات بنجاح",
                                    type: "success"
                                })
                            }
                        </script>
                    @endif

                    <div class="col-sm-6 col-md-4 col-xl-12 mg-t-20">
                        <div class="d-flex justify-content-between gap-2">
                            @can('اضافة مصروف')
                                <a href="{{ route('expense-for-entage-create') }}" class="btn btn-primary">
                                    <i class="fa fa-plus"></i>&nbsp;&nbsp;إضافة مصروف
                                </a>
                            @endcan

                            <a href="javascript:history.back()" class="btn btn-warning">
                                <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table text-md-nowrap" id="example1">
                            <thead>
                                <tr>
                                    <th style="text-align:center">رقم الطلبية</th>
                                    <th style="text-align:center">رقم الإيصال</th>
                                    <th class="wd-15p border-bottom-0">تاريخ الطلبية</th>
                                    <th class="wd-15p border-bottom-0">لصالح</th>
                                    <th>المبلغ</th>
                                    <th>حالة الطلبية</th>
                                    <th>ملاحظات</th>
                                    <th>العمليات </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($expenses as $expense)
                                    <tr data-id="{{ $expense->id }}">
                                        <td style="text-align:center">{{ $expense->purchaseInvoice->invoice_number }}</td>
                                        <td style="text-align:center">{{ $expense->id }}</td>
                                        <td>{{ $expense->purchaseInvoice->invoice_date }}</td>
                                        <td>{{ $expense->madin->tree4_name }}</td>
                                        <td style="text-align: center; width:7%">
                                            {{ number_format($expense->cach_name + $expense->bank_name, 2) }}
                                            @if ((int) $expense->currency_id !== (int) $expense->base_currency_id)
                                                <br>
                                                <small class="text-muted">
                                                    {{ number_format(($expense->cash_original ?? 0) + ($expense->bank_original ?? 0), 2) }}
                                                    {{ $expense->currency->code ?? '' }} ×
                                                    {{ \App\Models\ExchangeRate::formatRate($expense->exchange_rate) }} =
                                                    {{ number_format($expense->cach_name + $expense->bank_name, 2) }} SDG
                                                </small>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($expense->purchaseInvoice->entag_status_purchase == 0)
                                                قيد التنفيذ...
                                            @else
                                                تم إعتماد الطلب
                                            @endif
                                        </td>
                                        <td>{{ $expense->note }}</td>
                                        <td>
                                            @can('تعديل مصروف')
                                                <a href="{{ route('expense-for-entage-edit', $expense->id) }}"
                                                    class="btn btn-outline-success btn-sm" title="تعديل">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                            @endcan
                                            @can('حذف مصروف')
                                                <a class="btn btn-outline-danger btn-sm" data-target="#deleteModal"
                                                    data-toggle="modal" href="#deleteModal" data-id="{{ $expense->id }}"
                                                    title="حذف">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal" id="deleteModal">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content tx-size-sm">
                    <div class="modal-body tx-center pd-y-20 pd-x-20">
                        <button aria-label="Close" class="close" data-dismiss="modal" type="button"><span
                                aria-hidden="true">&times;</span></button> <i
                            class="icon icon ion-ios-close-circle-outline tx-100 tx-danger lh-1 mg-t-20 d-inline-block"></i>
                        <form action="#" method="post" id="delete_expense">
                            @csrf
                            @method('DELETE')
                            <h4 class="tx-danger mg-b-20">هل تريد حذف هذا السجل بالفعل ؟</h4>
                            <input type="hidden" id="name" readonly name="name" class="form-control">
                            <p class="mg-b-20 mg-x-20">في حالة الموافقة لا يمكنك التراجع عن هذا الاجراء !</p>
                            <button class="btn ripple btn-danger pd-x-25" type="submit">نعم , حذف السجل</button>
                            <button class="btn ripple btn-secondary" data-dismiss="modal" type="button">إلغاء</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/datatable/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.dataTables.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/responsive.dataTables.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/jquery.dataTables.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.bootstrap4.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/buttons.bootstrap4.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/jszip.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/pdfmake.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/vfs_fonts.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/buttons.html5.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/buttons.print.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/buttons.colVis.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ URL::asset('assets/js/table-data.js') }}"></script>
    <script src="{{ URL::asset('assets/js/modal.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifIt.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifit-custom.js') }}"></script>
    <script>
        $(document).ready(function() {
            $('#deleteModal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                $('#delete_expense').attr('action', '{{ route('expense.destroy', ':id') }}'.replace(':id', id));
            });
        });
    </script>
@endsection
