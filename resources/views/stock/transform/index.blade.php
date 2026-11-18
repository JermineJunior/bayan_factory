@extends('layouts.app')
@section('css')
    <!--- Internal Select2 css-->
    <link href="{{ URL::asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
    {{-- notify css --}}
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
    <style>
        .form-check-input:checked {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }

        .form-check-label {
            font-weight: 500;
            font-size: 16px;
            margin-left: 4px;
        }
    </style>
@endsection

@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto"> ادارة المخازن </h5><span class="text-muted mt-1 tx-13 mr-2 mb-0">/
                    تقرير التحويل بين المخازن</span>
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection
@section('content')
    <!-- row opened -->
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                    <div class="col-sm-6 col-md-4 col-xl-12 mg-t-20">
                        <div class="d-flex justify-content-between gap-2">
                            @can('اضافة فاتورة مبيعات')
                                <a class="btn btn-primary" href="{{ route('stock.transform.create') }}"><i class="fa fa-plus">
                                    </i>&nbsp;&nbsp;إضافة امر تحويل مخزني
                                    </i></a>
                            @endcan

                            <a href="javascript:history.back()" class="btn btn-warning">
                                <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                            </a>
                        </div>
                    </div>

                <div class="card-header pb-0">
                    
                    @if (session()->has('error_created'))
                        <script>
                            window.onload = function() {
                                notif({
                                    msg: " {{ session('error_created') }}",
                                    type: "error"
                                })
                            }
                        </script>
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
                    {{-- <p class="tx-12 tx-gray-500 mb-2">Example of Valex Simple Table. <a href="">Learn more</a></p>  --}}
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table text-md-nowrap" id="example1">
                            <thead>
                                <tr>
                                    <th class="wd-5p border-bottom-0">متسلسل</th>
                                    <th class="wd-10p border-bottom-0">المنتج</th>
                                    <th class="wd-15p border-bottom-0">تاريخ</th>
                                    <th class="wd-5p border-bottom-0">العمليات</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach ($products as $item)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $item->name }}</td>
                                        <td>{{ $item->created_at}}</td>
                                        <td>
                                            @can('تعديل نشاط')
                                                {{-- <a class="modal-effect btn btn-outline-success btn-sm"
                                                    data-effect="effect-super-scaled" data-toggle="modal" href="#editModal"
                                                    data-id="{{ $item->id }}"
                                                    title="تعديل"> <i class="fa fa-edit">
                                                    </i>&nbsp;&nbsp;تعديل </i></a> --}}           
                                                <a class="btn btn-outline-info btn-sm" 
                                                    href="{{route('stock-transform-detail',$item->id)}}"
                                                    title="تفاصيل">تفاصيل</a>  
                                                    
                                                <a class="btn btn-outline-secondary btn-sm"
                                                    href="{{route('stock-transform-print',$item->id)}}" title="طباعة">
                                                    <i class="fa fa-print">طبع</i>
                                                </a>                                                    
                                                    
                                                <a class="modal-effect btn btn-outline-danger btn-sm" data-target="#deleteModal_{{$loop->iteration}}"
                                                    data-toggle="modal" href="#deleteModal_{{$loop->iteration}}"
                                                    title="حذف">
                                                    <i class="fa fa-trash">
                                                    </i></a>                                                     
                                            @endcan
                                        </td>
                                    </tr>

                                    <div class="modal" id="deleteModal_{{$loop->iteration}}">
                                        <div class="modal-dialog modal-dialog-centered" role="document">
                                            <div class="modal-content tx-size-sm">
                                                <div class="modal-body tx-center pd-y-20 pd-x-20">
                                                    <button aria-label="Close" class="close" data-dismiss="modal" type="button"><span
                                                            aria-hidden="true">&times;</span></button> <i
                                                        class="icon icon ion-ios-close-circle-outline tx-100 tx-danger lh-1 mg-t-20 d-inline-block"></i>
                                                    <form action="stock-transform-main-delete" method="post">
                                                        @csrf
                                                        @method('POST')
                                                        <h4 class="tx-danger mg-b-20">هل تريد الحذف بالفعل ؟</h4>
                                                        <input type="hidden" value="{{$item->id}}" name="id" class="form-control">
                                                        <p class="mg-b-20 mg-x-20">في حالة الموافقة لا يمكنك التراجع عن هذا الاجراء !</p>
                                                        <button class="btn ripple btn-danger pd-x-25" type="submit">نعم , حذف</button>
                                                        <button class="btn ripple btn-secondary" data-dismiss="modal" type="button">إلغاء</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>                                    
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
        <!--/div-->
        <!-- row closed -->
    </div>
    </div>
    <!-- Container closed -->
    </div>
    <!-- main-content closed -->
@endsection
@section('js')
    <!-- Internal Select2 js-->
    <script src="{{ URL::asset('assets/plugins/select2/js/select2.min.js') }}"></script>
    <!--Internal  Form-elements js-->
    <script src="{{ URL::asset('assets/js/advanced-form-elements.js') }}"></script>
    <!-- Internal form-elements js -->
    <script src="{{ URL::asset('assets/js/form-elements.js') }}"></script>
    {{-- notify js --}}
    <script src="{{ URL::asset('assets/plugins/notify/js/notifIt.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifit-custom.js') }}"></script>

    <script>
        $('select').select2();
    </script>
@endsection
