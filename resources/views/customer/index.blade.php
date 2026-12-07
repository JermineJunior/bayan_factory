@extends('layouts.app')
@section('css')
    <!-- Internal Data table css -->
    <link href="{{ URL::asset('assets/plugins/datatable/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/buttons.bootstrap4.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/jquery.dataTables.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.dataTables.min.css') }}" rel="stylesheet">
    <!--Internal   Notify -->
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
    <style>
        .mini-add-form { display: none; margin-top: 6px; }
        .mini-add-form .form-control { height: 32px; }
    </style>
@endsection

@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto"> ادارة العملاء</h5><span class="text-muted mt-1 tx-13 mr-2 mb-0">/
                    قائمة العملاء</span>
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
                <div class="card-header pb-0">
                    @if ($errors->any())
                        <div class="alert alert-outline-warning" role="alert">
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
                    @if (session()->has('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="col-sm-6 col-md-4 col-xl-12 mg-t-20">
                        <div class="d-flex justify-content-between gap-2">
                            @can('اضافة عميل')
                                <a class="btn btn-primary" href="{{ route('customer.create') }}">
                                    <i class="fa fa-plus"></i>&nbsp;&nbsp;إضافة عميل
                                </a>
                            @endcan

                            <a href="javascript:history.back()" class="btn btn-warning">
                                <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('customer.index') }}" class="row mb-3">
                        <div class="col-md-3">
                            <label>نوع العميل</label>
                            <select name="customer_type_id" class="form-control">
                                <option value="">الكل</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}" {{ request('customer_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>المنطقة</label>
                            <select name="area_id" class="form-control">
                                <option value="">الكل</option>
                                @foreach ($areas as $area)
                                    <option value="{{ $area->id }}" {{ request('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>المندوب</label>
                            <select name="representative_id" class="form-control">
                                <option value="">الكل</option>
                                @foreach ($representatives as $rep)
                                    <option value="{{ $rep->id }}" {{ request('representative_id') == $rep->id ? 'selected' : '' }}>{{ $rep->tree4_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary ml-2">بحث</button>
                            <a href="{{ route('customer.index') }}" class="btn btn-secondary">إلغاء التصفية</a>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table text-md-nowrap" id="example1">
                            <thead>
                                <tr>
                                    <th class="wd-5p border-bottom-0">#</th>
                                    <th class="wd-15p border-bottom-0">كود الحساب</th>
                                    <th class="wd-20p border-bottom-0">الاسم</th>
                                    <th class="wd-10p border-bottom-0">النوع</th>
                                    <th class="wd-15p border-bottom-0">المندوب</th>
                                    <th class="wd-10p border-bottom-0">المنطقة</th>
                                    <th class="wd-10p border-bottom-0">المديونية</th>
                                    <th class="wd-10p">الحالة</th>
                                    <th class="wd-10p border-bottom-0">العمليات </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($customers as $customer)
                                    <tr data-id="{{ $customer->id }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $customer->tree4->tree4_code ?? '-' }}</td>
                                        <td>{{ $customer->name }}</td>
                                        <td>{{ $customer->customerType->name ?? '-' }}</td>
                                        <td>{{ $customer->representative->tree4_name ?? '-' }}</td>
                                        <td>{{ $customer->area->name ?? '-' }}</td>
                                        <td data-order="{{ $customer->debt }}">
                                            @if ($customer->debt > 0)
                                                <span class="text-danger">{{ number_format($customer->debt, 2) }} مدين</span>
                                            @elseif ($customer->debt < 0)
                                                <span class="text-success">{{ number_format(abs($customer->debt), 2) }} دائن</span>
                                            @else
                                                <span>0.00</span>
                                            @endif
                                        </td>
                                        <td>
                                            <button
                                                class="btn btn-sm btn-{{ $customer->status ? 'success' : 'danger' }} toggle-status-btn"
                                                data-id="{{ $customer->id }}">
                                                {{ $customer->status == 1 ? 'نشط' : 'غير نشط' }}
                                            </button>
                                        </td>
                                        <td>
                                            @can('تعديل العميل')
                                                <a class="modal-effect btn btn-outline-success btn-sm"
                                                    data-effect="effect-super-scaled" data-toggle="modal" href="#editModal"
                                                    data-id="{{ $customer->id }}" data-name="{{ $customer->name }}"
                                                    data-phone="{{ $customer->phone }}" data-email="{{ $customer->email }}"
                                                    data-address="{{ $customer->address }}" data-customer="{{ $customer->tree4_id }}"
                                                    data-representative-id="{{ $customer->representative_id }}"
                                                    data-area-id="{{ $customer->area_id }}"
                                                    data-customer-type-id="{{ $customer->customer_type_id }}"
                                                    title="تعديل">
                                                    <i class="fa fa-edit">
                                                    </i></a>
                                            @endcan
                                            @can('حذف العميل')
                                                <a class="modal-effect btn btn-outline-danger btn-sm" data-target="#deleteModal"
                                                    data-toggle="modal" href="#deleteModal" data-id="{{ $customer->id }}"
                                                    title="حذف">
                                                    <i class="fa fa-trash">
                                                    </i></a>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                @php $totalDebt = $customers->sum('debt'); @endphp
                                <tr>
                                    <th colspan="6" class="text-left">الإجمالي</th>
                                    <th>
                                        @if ($totalDebt > 0)
                                            <span class="text-danger">{{ number_format($totalDebt, 2) }} مدين</span>
                                        @elseif ($totalDebt < 0)
                                            <span class="text-success">{{ number_format(abs($totalDebt), 2) }} دائن</span>
                                        @else
                                            <span>0.00</span>
                                        @endif
                                    </th>
                                    <th colspan="2"></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!--/div-->

        <div class="modal" id="editModal">
            <div class="modal-dialog" role="document">
                <div class="modal-content modal-content-demo">
                    <div class="modal-header">
                        <h6 class="modal-title">تعديل عميل </h6><button aria-label="Close" class="close"
                            data-dismiss="modal" type="button"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <form action="#" method="post" id="edit_customer">
                        @csrf
                        @method('PUT')
                        <div class="modal-body">
                            <input type="hidden" id="id" value="">
                            <input type="hidden" id="customer_id" value="">
                            <div class="form-group">
                                <span class="tx-danger">*</span><label>اسم العميل</label>
                                <input id="name_ed" type="text" name="name" class="form-control"
                                    autocomplete="off">
                            </div>
                            <div class="form-group">
                                <label>نوع العميل</label>
                                <div class="d-flex">
                                    <select name="customer_type_id" id="customer_type_id_ed" class="form-control select2 customer-type-select" style="width:100%">
                                        <option value="">-- اختر --</option>
                                        @foreach ($types as $type)
                                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                    @can('اضافة نوع عميل')
                                        <button type="button" class="btn btn-sm btn-outline-primary mr-1 toggle-mini-add" data-target="#miniTypeAddEd">+</button>
                                    @endcan
                                </div>
                                @can('اضافة نوع عميل')
                                    <div class="mini-add-form" id="miniTypeAddEd">
                                        <div class="d-flex">
                                            <input type="text" class="form-control mini-add-name" placeholder="اسم نوع العميل">
                                            <button type="button" class="btn btn-sm btn-primary mr-1 mini-add-save"
                                                data-url="{{ route('customer-type.quick.store') }}" data-select=".customer-type-select">حفظ</button>
                                        </div>
                                        <small class="text-danger mini-add-error"></small>
                                    </div>
                                @endcan
                            </div>
                            <div class="form-group">
                                <label>المنطقة</label>
                                <div class="d-flex">
                                    <select name="area_id" id="area_id_ed" class="form-control select2 area-select" style="width:100%">
                                        <option value="">-- اختر --</option>
                                        @foreach ($areas as $area)
                                            <option value="{{ $area->id }}">{{ $area->name }}</option>
                                        @endforeach
                                    </select>
                                    @can('اضافة منطقة')
                                        <button type="button" class="btn btn-sm btn-outline-primary mr-1 toggle-mini-add" data-target="#miniAreaAddEd">+</button>
                                    @endcan
                                </div>
                                @can('اضافة منطقة')
                                    <div class="mini-add-form" id="miniAreaAddEd">
                                        <div class="d-flex">
                                            <input type="text" class="form-control mini-add-name" placeholder="اسم المنطقة">
                                            <button type="button" class="btn btn-sm btn-primary mr-1 mini-add-save"
                                                data-url="{{ route('area.quick.store') }}" data-select=".area-select">حفظ</button>
                                        </div>
                                        <small class="text-danger mini-add-error"></small>
                                    </div>
                                @endcan
                            </div>
                            <div class="form-group">
                                <label>المندوب</label>
                                <select name="representative_id" id="representative_id_ed" class="form-control select2" style="width:100%">
                                    <option value="">-- اختر --</option>
                                    @foreach ($representatives as $rep)
                                        <option value="{{ $rep->id }}">{{ $rep->tree4_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>البريد الالكتروني للعميل</label>
                                <input id="email_ed" type="email" name="email" class="form-control"
                                    autocomplete="off">
                            </div>
                            <div class="form-group">
                                <label>رقم هاتف العميل</label>
                                <input id="phone_ed" type="number" name="phone" class="form-control"
                                    autocomplete="off">
                            </div>
                            <div class="form-group">
                                <label>عنوان العميل</label>
                                <input id="address_ed" type="text" name="address" class="form-control"
                                    autocomplete="off">
                            </div>
                            <div class="modal-footer">
                                <button class="btn ripple btn-primary" type="submit">تحديث البيانات </button>
                                <button class="btn ripple btn-secondary" data-dismiss="modal"
                                    type="button">إغلاق</button>
                            </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
    </div>
    <!-- row closed -->
    </div>
    {{-- // modal delete alert    --}}
    <div class="modal" id="deleteModal">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content tx-size-sm">
                <div class="modal-body tx-center pd-y-20 pd-x-20">
                    <button aria-label="Close" class="close" data-dismiss="modal" type="button"><span
                            aria-hidden="true">&times;</span></button> <i
                        class="icon icon ion-ios-close-circle-outline tx-100 tx-danger lh-1 mg-t-20 d-inline-block"></i>
                    <form action="customers/destroy" method="post" id="delete_customer">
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
    <!-- Container closed -->
    </div>
    <!-- main-content closed -->
@endsection
@section('js')
    <!-- Internal Data tables -->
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
    <script src="{{ URL::asset('assets/plugins/select2/js/select2.min.js') }}"></script>

    <script>
        $(document).ready(function() {
            $('#editModal .select2').select2({
                dropdownParent: $('#editModal'),
                width: '100%'
            });
        });

        $(document).on('click', '.toggle-mini-add', function() {
            var target = $($(this).data('target'));
            target.toggle();
            target.find('.mini-add-error').text('');
        });

        $(document).on('click', '.mini-add-save', function() {
            var btn = $(this);
            var wrap = btn.closest('.mini-add-form');
            var name = wrap.find('.mini-add-name').val();
            var url = btn.data('url');
            var selectSelector = btn.data('select');
            wrap.find('.mini-add-error').text('');
            $.ajax({
                url: url,
                type: 'POST',
                data: { _token: '{{ csrf_token() }}', name: name },
                success: function(res) {
                    $(selectSelector).each(function() {
                        if ($(this).find('option[value="' + res.id + '"]').length === 0) {
                            $(this).append(new Option(res.name, res.id, false, false));
                        }
                    });
                    $(selectSelector).val(res.id).trigger('change');
                    wrap.find('.mini-add-name').val('');
                    wrap.hide();
                    notif({ msg: "تمت الإضافة بنجاح", type: "success" });
                },
                error: function(xhr) {
                    var msg = 'حدث خطأ أثناء الحفظ';
                    if (xhr.responseJSON && xhr.responseJSON.errors && xhr.responseJSON.errors.name) {
                        msg = xhr.responseJSON.errors.name[0];
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    wrap.find('.mini-add-error').text(msg);
                }
            });
        });

        $('#editModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget);
            var id = button.data('id');
            var name = button.data('name');
            var email = button.data('email');
            var phone = button.data('phone');
            var address = button.data('address');
            var customer_id = button.data('customer');
            var representative_id = button.data('representative-id') || '';
            var area_id = button.data('area-id') || '';
            var customer_type_id = button.data('customer-type-id') || '';

            var modal = $(this);
            modal.find('.modal-body #id').val(id);
            modal.find('.modal-body #name_ed').val(name);
            modal.find('.modal-body #email_ed').val(email);
            modal.find('.modal-body #phone_ed').val(phone);
            modal.find('.modal-body #address_ed').val(address);
            modal.find('.modal-body #customer_id').val(customer_id);
            modal.find('.modal-body #representative_id_ed').val(representative_id).trigger('change');
            modal.find('.modal-body #area_id_ed').val(area_id).trigger('change');
            modal.find('.modal-body #customer_type_id_ed').val(customer_type_id).trigger('change');
            modal.find('#edit_customer').attr('action', 'customer/' + id);
        });

        $('#deleteModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget)
            var id = button.data('id')
            var modal = $(this)
            modal.find('#delete_customer').attr('action', 'customer/' + id);
        })
    </script>

    <script>
        $(document).ready(function() {
            $('form#edit_customer').on('submit', function(e) {
                e.preventDefault();
                let isValid = true;
                var name = $('#name_ed').val();
                var email = $('#email_ed').val();
                var phone = $('#phone_ed').val();
                var id = $('#id').val();
                var customer_id = $('#customer_id').val();

                $.ajax({
                    url: '{{ route('customer.checkName') }}',
                    method: 'GET',
                    async: false,
                    data: { name: name, id: customer_id },
                    success: function(response) {
                        if (!response.isUnique) {
                            isValid = false;
                            notif({ msg: "اسم العميل موجود بالفعل", type: "error" });
                        }
                    }
                });

                if (email) {
                    $.ajax({
                        url: '{{ route('customer.checkEmail') }}',
                        method: 'GET',
                        async: false,
                        data: { email: email, id: id },
                        success: function(response) {
                            if (!response.isUnique) {
                                isValid = false;
                                notif({ msg: "البريد الإلكتروني مسجل مسبقًا", type: "error" });
                            }
                        }
                    });
                }

                if (phone) {
                    $.ajax({
                        url: '{{ route('customer.checkPhone') }}',
                        method: 'GET',
                        async: false,
                        data: { phone: phone, id: id },
                        success: function(response) {
                            if (!response.isUnique) {
                                isValid = false;
                                notif({ msg: "رقم الهاتف موجود بالفعل", type: "error" });
                            }
                        }
                    });
                }

                if (isValid) {
                    this.submit();
                }
            });
        });
    </script>

    <script>
        $(document).on('click', '.toggle-status-btn', function() {
            let button = $(this);
            let id = button.data('id');

            $.ajax({
                url: "{{ url('admin/customer/toggleStatus') }}/" + id,
                type: "POST",
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.status) {
                        button.removeClass('btn-danger').addClass('btn-success').text('نشط');
                    } else {
                        button.removeClass('btn-success').addClass('btn-danger').text('غير نشط');
                    }
                    notif({
                        msg: "تم تحديث حالة العميل بنجاح",
                        type: "success"
                    });
                },
                error: function() {
                    notif({
                        msg: "حدث خطأ أثناء تحديث الحالة",
                        type: "error"
                    });
                }
            });
        });
    </script>
@endsection
