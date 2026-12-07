@extends('layouts.app')
@section('css')
    <link href="{{ URL::asset('assets/plugins/datatable/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/jquery.dataTables.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.dataTables.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">ادارة العملاء</h5><span class="text-muted mt-1 tx-13 mr-2 mb-0">/
                    انواع العملاء</span>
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
                            <button aria-label="Close" class="close" data-dismiss="alert" type="button"><span aria-hidden="true">&times;</span></button>
                            @foreach ($errors->all() as $error)
                                <strong>خطأ!</strong> {{ $error }}
                            @endforeach
                        </div>
                    @endif
                    @if (session()->has('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    @if (session()->has('success_created'))
                        <script>window.onload = function() { notif({ msg: "تم حفظ البيانات بنجاح", type: "success" }) }</script>
                    @endif
                    @if (session()->has('success_updated'))
                        <script>window.onload = function() { notif({ msg: "تم تحديث البيانات بنجاح", type: "success" }) }</script>
                    @endif
                    @if (session()->has('success_deleted'))
                        <script>window.onload = function() { notif({ msg: "تم حذف البيانات بنجاح", type: "success" }) }</script>
                    @endif

                    <div class="col-sm-6 col-md-4 col-xl-12 mg-t-20">
                        <div class="d-flex justify-content-between gap-2">
                            @can('اضافة نوع عميل')
                                <a class="modal-effect btn btn-primary" data-effect="effect-super-scaled" data-toggle="modal" href="#addModal"><i class="fa fa-plus"></i>&nbsp;&nbsp;إضافة نوع عميل</a>
                            @endcan
                            <a href="{{ route('customer.index') }}" class="btn btn-warning"><i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table text-md-nowrap" id="example1">
                            <thead>
                                <tr>
                                    <th class="wd-5p border-bottom-0">#</th>
                                    <th class="wd-40p border-bottom-0">الاسم</th>
                                    <th class="wd-15p border-bottom-0">عدد العملاء</th>
                                    <th class="wd-10p">الحالة</th>
                                    <th class="wd-15p border-bottom-0">العمليات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($customerTypes as $customerType)
                                    <tr data-id="{{ $customerType->id }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $customerType->name }}</td>
                                        <td>{{ $customerType->customers_count }}</td>
                                        <td>
                                            <button class="btn btn-sm btn-{{ $customerType->status ? 'success' : 'danger' }} toggle-status-btn" data-id="{{ $customerType->id }}">
                                                {{ $customerType->status == 1 ? 'نشط' : 'غير نشط' }}
                                            </button>
                                        </td>
                                        <td>
                                            @can('تعديل نوع عميل')
                                                <a class="modal-effect btn btn-outline-success btn-sm" data-effect="effect-super-scaled" data-toggle="modal" href="#editModal"
                                                    data-id="{{ $customerType->id }}" data-name="{{ $customerType->name }}" title="تعديل"><i class="fa fa-edit"></i></a>
                                            @endcan
                                            @can('حذف نوع عميل')
                                                <a class="modal-effect btn btn-outline-danger btn-sm" data-toggle="modal" href="#deleteModal"
                                                    data-id="{{ $customerType->id }}" data-name="{{ $customerType->name }}" title="حذف"><i class="fa fa-trash"></i></a>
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
    </div>

    <div class="modal" id="addModal">
        <div class="modal-dialog" role="document">
            <div class="modal-content modal-content-demo">
                <div class="modal-header">
                    <h6 class="modal-title">إضافة نوع عميل</h6>
                    <button aria-label="Close" class="close" data-dismiss="modal" type="button"><span aria-hidden="true">&times;</span></button>
                </div>
                <form action="{{ route('customer-type.store') }}" method="post">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <span class="tx-danger">*</span><label>اسم نوع العميل</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" autocomplete="off" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn ripple btn-primary" type="submit">إضافة</button>
                        <button class="btn ripple btn-secondary" data-dismiss="modal" type="button">إغلاق</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal" id="editModal">
        <div class="modal-dialog" role="document">
            <div class="modal-content modal-content-demo">
                <div class="modal-header">
                    <h6 class="modal-title">تعديل نوع عميل</h6>
                    <button aria-label="Close" class="close" data-dismiss="modal" type="button"><span aria-hidden="true">&times;</span></button>
                </div>
                <form action="#" method="post" id="edit_customer_type">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="form-group">
                            <span class="tx-danger">*</span><label>اسم نوع العميل</label>
                            <input type="text" name="name" id="name_ed" class="form-control" autocomplete="off" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn ripple btn-primary" type="submit">تحديث البيانات</button>
                        <button class="btn ripple btn-secondary" data-dismiss="modal" type="button">إغلاق</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal" id="deleteModal">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content tx-size-sm">
                <div class="modal-body tx-center pd-y-20 pd-x-20">
                    <button aria-label="Close" class="close" data-dismiss="modal" type="button"><span aria-hidden="true">&times;</span></button>
                    <i class="icon icon ion-ios-close-circle-outline tx-100 tx-danger lh-1 mg-t-20 d-inline-block"></i>
                    <form action="#" method="post" id="delete_customer_type">
                        @csrf
                        @method('DELETE')
                        <h4 class="tx-danger mg-b-20">هل تريد حذف هذا السجل بالفعل ؟</h4>
                        <p class="mg-b-20 mg-x-20">في حالة الموافقة لا يمكنك التراجع عن هذا الاجراء !</p>
                        <button class="btn ripple btn-danger pd-x-25" type="submit">نعم , حذف السجل</button>
                        <button class="btn ripple btn-secondary" data-dismiss="modal" type="button">إلغاء</button>
                    </form>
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
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.responsive.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/responsive.bootstrap4.js') }}"></script>
    <script src="{{ URL::asset('assets/js/table-data.js') }}"></script>
    <script src="{{ URL::asset('assets/js/modal.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifIt.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifit-custom.js') }}"></script>
    <script>
        $('#editModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget);
            var id = button.data('id');
            var name = button.data('name');
            var modal = $(this);
            modal.find('.modal-body #name_ed').val(name);
            modal.find('#edit_customer_type').attr('action', 'customer-type/' + id);
        });

        $('#deleteModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget);
            var id = button.data('id');
            var modal = $(this);
            modal.find('#delete_customer_type').attr('action', 'customer-type/' + id);
        });

        $(document).on('click', '.toggle-status-btn', function() {
            let button = $(this);
            let id = button.data('id');
            $.ajax({
                url: "{{ url('admin/customer-type/toggleStatus') }}/" + id,
                type: "POST",
                data: { _token: '{{ csrf_token() }}' },
                success: function(response) {
                    if (response.status) {
                        button.removeClass('btn-danger').addClass('btn-success').text('نشط');
                    } else {
                        button.removeClass('btn-success').addClass('btn-danger').text('غير نشط');
                    }
                    notif({ msg: "تم تحديث حالة نوع العميل بنجاح", type: "success" });
                },
                error: function() {
                    notif({ msg: "حدث خطأ أثناء تحديث الحالة", type: "error" });
                }
            });
        });
    </script>
@endsection
