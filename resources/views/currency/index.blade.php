@extends('layouts.app')

@section('css')
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">إدارة العملات</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ قائمة العملات</span>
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
                        <div class="alert alert-outline-warning" role="alert">
                            <button aria-label="Close" class="close" data-dismiss="alert" type="button">
                                <span aria-hidden="true">&times;</span>
                            </button>
                            @foreach ($errors->all() as $error)
                                <strong>خطأ!</strong> {{ $error }}
                            @endforeach
                        </div>
                    @endif

                    @if (session()->has('success_created'))
                        <script>
                            window.onload = function() {
                                notif({ msg: "تمت إضافة العملة بنجاح", type: "success" })
                            }
                        </script>
                    @endif
                    @if (session()->has('success_updated'))
                        <script>
                            window.onload = function() {
                                notif({ msg: "تم تحديث العملة بنجاح", type: "success" })
                            }
                        </script>
                    @endif
                    @if (session()->has('success_deleted'))
                        <script>
                            window.onload = function() {
                                notif({ msg: "تم حذف العملة بنجاح", type: "success" })
                            }
                        </script>
                    @endif
                    @if (session()->has('error'))
                        <script>
                            window.onload = function() {
                                notif({ msg: "{{ session('error') }}", type: "error" })
                            }
                        </script>
                    @endif

                    <div class="d-flex justify-content-between gap-2 mg-t-20">
                        @can('اضافة عملة')
                            <a class="modal-effect btn btn-primary" data-effect="effect-super-scaled" data-toggle="modal"
                                href="#addModal">
                                <i class="fa fa-plus"></i>&nbsp;&nbsp;إضافة عملة
                            </a>
                        @endcan

                        <a href="javascript:history.back()" class="btn btn-warning">
                            <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table text-md-nowrap text-center">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الكود</th>
                                    <th>الاسم بالعربية</th>
                                    <th>الاسم بالإنجليزية</th>
                                    <th>الرمز</th>
                                    <th>الكسور العشرية</th>
                                    <th>النوع</th>
                                    <th>الحالة</th>
                                    <th>العمليات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($currencies as $currency)
                                    <tr data-id="{{ $currency->id }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td><strong>{{ $currency->code }}</strong></td>
                                        <td>{{ $currency->name_ar }}</td>
                                        <td>{{ $currency->name_en }}</td>
                                        <td>{{ $currency->symbol }}</td>
                                        <td>{{ $currency->decimals }}</td>
                                        <td>
                                            @if ($currency->is_base)
                                                <span class="badge badge-primary">أساسية</span>
                                            @else
                                                <span class="badge badge-light">أجنبية</span>
                                            @endif
                                        </td>
                                        <td>
                                            <button
                                                class="btn btn-sm btn-{{ $currency->is_active ? 'success' : 'danger' }} toggle-status-btn"
                                                data-id="{{ $currency->id }}" @if ($currency->is_base) disabled @endif>
                                                {{ $currency->is_active ? 'نشط' : 'غير نشط' }}
                                            </button>
                                        </td>
                                        <td>
                                            @can('تعديل عملة')
                                                <a class="modal-effect btn btn-outline-success btn-sm" data-effect="effect-super-scaled"
                                                    data-toggle="modal" href="#editModal" data-id="{{ $currency->id }}"
                                                    data-code="{{ $currency->code }}" data-name-en="{{ $currency->name_en }}"
                                                    data-name-ar="{{ $currency->name_ar }}" data-symbol="{{ $currency->symbol }}"
                                                    data-decimals="{{ $currency->decimals }}" data-is-base="{{ $currency->is_base ? 1 : 0 }}"
                                                    data-is-active="{{ $currency->is_active ? 1 : 0 }}" title="تعديل">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                            @endcan
                                            @can('تعديل عملة')
                                                @unless ($currency->is_base)
                                                    <a class="modal-effect btn btn-outline-danger btn-sm" data-target="#deleteModal"
                                                        data-toggle="modal" href="#deleteModal" data-id="{{ $currency->id }}"
                                                        data-name="{{ $currency->name_ar }}" title="حذف">
                                                        <i class="fa fa-trash"></i>
                                                    </a>
                                                @endunless
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-muted">لا توجد بيانات حالياً</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        @can('اضافة عملة')
            <div class="modal" id="addModal">
                <div class="modal-dialog" role="document">
                    <div class="modal-content modal-content-demo">
                        <div class="modal-header">
                            <h6 class="modal-title">إضافة عملة جديدة</h6>
                            <button aria-label="Close" class="close" data-dismiss="modal" type="button">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="addCurrencyForm" action="{{ route('currency.store') }}" method="post">
                            @csrf
                            <div class="modal-body">
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>كود العملة</label>
                                    <input type="text" name="code" class="form-control currency-code" maxlength="10"
                                        autocomplete="off" placeholder="USD">
                                </div>
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>الاسم بالعربية</label>
                                    <input type="text" name="name_ar" class="form-control" autocomplete="off">
                                </div>
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>الاسم بالإنجليزية</label>
                                    <input type="text" name="name_en" class="form-control" autocomplete="off">
                                </div>
                                <div class="form-group">
                                    <label>الرمز</label>
                                    <input type="text" name="symbol" class="form-control" maxlength="10"
                                        autocomplete="off" placeholder="$">
                                </div>
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>عدد الكسور العشرية</label>
                                    <input type="number" name="decimals" class="form-control" value="2" min="0"
                                        max="8" required>
                                </div>
                                <div class="form-group">
                                    <label class="ckbox">
                                        <input type="checkbox" name="is_active" value="1" checked>
                                        <span>نشطة</span>
                                    </label>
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
        @endcan

        @can('تعديل عملة')
            <div class="modal" id="editModal">
                <div class="modal-dialog" role="document">
                    <div class="modal-content modal-content-demo">
                        <div class="modal-header">
                            <h6 class="modal-title">تعديل العملة</h6>
                            <button aria-label="Close" class="close" data-dismiss="modal" type="button">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="editCurrencyForm" action="#" method="post">
                            @csrf
                            @method('PUT')
                            <div class="modal-body">
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>كود العملة</label>
                                    <input type="text" name="code" id="edit_code" class="form-control currency-code"
                                        maxlength="10" autocomplete="off">
                                </div>
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>الاسم بالعربية</label>
                                    <input type="text" name="name_ar" id="edit_name_ar" class="form-control"
                                        autocomplete="off">
                                </div>
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>الاسم بالإنجليزية</label>
                                    <input type="text" name="name_en" id="edit_name_en" class="form-control"
                                        autocomplete="off">
                                </div>
                                <div class="form-group">
                                    <label>الرمز</label>
                                    <input type="text" name="symbol" id="edit_symbol" class="form-control"
                                        maxlength="10" autocomplete="off">
                                </div>
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>عدد الكسور العشرية</label>
                                    <input type="number" name="decimals" id="edit_decimals" class="form-control"
                                        min="0" max="8" required>
                                </div>
                                <div class="form-group">
                                    <label class="ckbox">
                                        <input type="checkbox" name="is_active" id="edit_is_active" value="1">
                                        <span>نشطة</span>
                                    </label>
                                    <small class="text-muted d-block" id="baseCurrencyNote" style="display:none;">لا يمكن
                                        تعطيل العملة الأساسية.</small>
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
        @endcan

        @can('تعديل عملة')
            <div class="modal" id="deleteModal">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content tx-size-sm">
                        <div class="modal-body tx-center pd-y-20 pd-x-20">
                            <button aria-label="Close" class="close" data-dismiss="modal" type="button">
                                <span aria-hidden="true">&times;</span>
                            </button>
                            <i class="icon icon ion-ios-close-circle-outline tx-100 tx-danger lh-1 mg-t-20 d-inline-block"></i>
                            <form action="#" method="post" id="deleteCurrencyForm">
                                @csrf
                                @method('DELETE')
                                <h4 class="tx-danger mg-b-20">هل تريد حذف هذه العملة بالفعل؟</h4>
                                <p class="mg-b-20 mg-x-20" id="deleteCurrencyName"></p>
                                <p class="mg-b-20 mg-x-20">لا يمكن حذف عملة مرتبطة بأسعار صرف أو معاملات. في هذه الحالة
                                    قم بتعطيلها بدلاً من ذلك.</p>
                                <button class="btn ripple btn-danger pd-x-25" type="submit">نعم، حذف العملة</button>
                                <button class="btn ripple btn-secondary" data-dismiss="modal" type="button">إلغاء</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endcan
    </div>
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/notify/js/notifIt.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifit-custom.js') }}"></script>
    <script src="{{ URL::asset('assets/js/modal.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.validate.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/messages_ar.js') }}"></script>

    <script>
        $(document).ready(function() {
            $('.currency-code').on('input', function() {
                $(this).val($(this).val().toUpperCase());
            });

            $('#editModal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                var isBase = Number(button.data('is-base')) === 1;
                var modal = $(this);

                $('#editCurrencyForm').attr('action', '{{ route('currency.update', ':id') }}'.replace(':id', id));
                modal.find('#edit_code').val(button.data('code'));
                modal.find('#edit_name_ar').val(button.data('name-ar'));
                modal.find('#edit_name_en').val(button.data('name-en'));
                modal.find('#edit_symbol').val(button.data('symbol'));
                modal.find('#edit_decimals').val(button.data('decimals'));
                modal.find('#edit_is_active').prop('checked', Number(button.data('is-active')) === 1)
                    .prop('disabled', isBase);
                modal.find('#baseCurrencyNote').toggle(isBase);
            });

            $('#deleteModal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                var modal = $(this);

                $('#deleteCurrencyForm').attr('action', '{{ route('currency.destroy', ':id') }}'.replace(':id', id));
                modal.find('#deleteCurrencyName').text(button.data('name') || '');
            });

            $('.toggle-status-btn').click(function() {
                var button = $(this);
                var currencyId = button.data('id');

                $.ajax({
                    type: 'POST',
                    url: '{{ route('currency.toggleStatus', '') }}/' + currencyId,
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        button.toggleClass('btn-success btn-danger');
                        button.text(response.status == 1 ? 'نشط' : 'غير نشط');
                        notif({
                            msg: 'تم تغيير حالة العملة بنجاح',
                            type: 'success'
                        });
                    },
                    error: function(xhr) {
                        notif({
                            msg: xhr.responseJSON?.message || 'حدث خطأ أثناء تغيير الحالة',
                            type: 'error'
                        });
                    }
                });
            });

            $('#addCurrencyForm, #editCurrencyForm').each(function() {
                $(this).validate({
                    rules: {
                        code: {
                            required: true,
                            maxlength: 10
                        },
                        name_ar: {
                            required: true
                        },
                        name_en: {
                            required: true
                        },
                        decimals: {
                            required: true,
                            number: true,
                            min: 0,
                            max: 8
                        }
                    },
                    messages: {
                        code: {
                            required: 'يرجى إدخال كود العملة.',
                            maxlength: 'كود العملة لا يزيد عن 10 أحرف.'
                        },
                        name_ar: {
                            required: 'يرجى إدخال الاسم بالعربية.'
                        },
                        name_en: {
                            required: 'يرجى إدخال الاسم بالإنجليزية.'
                        },
                        decimals: {
                            required: 'يرجى إدخال عدد الكسور العشرية.',
                            number: 'يجب أن يكون عدد الكسور العشرية رقماً.',
                            min: 'عدد الكسور العشرية لا يقل عن 0.',
                            max: 'عدد الكسور العشرية لا يزيد عن 8.'
                        }
                    },
                    errorElement: 'span',
                    errorClass: 'text-danger',
                    errorPlacement: function(error, element) {
                        if (element.closest('.input-group').length) {
                            error.insertAfter(element.closest('.input-group'));
                        } else {
                            error.insertAfter(element);
                        }
                    }
                });
            });
        });
    </script>
@endsection
