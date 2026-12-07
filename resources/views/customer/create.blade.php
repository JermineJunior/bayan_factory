@extends('layouts.app')
@section('css')
    <link href="{{ URL::asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet">
    <style>
        .mini-add-form { display: none; margin-top: 6px; }
        .mini-add-form .form-control { height: 32px; }
    </style>
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto"> ادارة العملاء</h5><span class="text-muted mt-1 tx-13 mr-2 mb-0">/
                    إضافة عميل</span>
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
                                <span aria-hidden="true">&times;</span>
                            </button>
                            @foreach ($errors->all() as $error)
                                <strong>خطأ!</strong> {{ $error }}
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="card-body">
                    <form id="addCustomer" action="{{ route('customer.store') }}" method="post">
                        @csrf
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label for="name">إسم العميل</label>
                                    <input type="text" name="name" id="name" class="form-control"
                                        value="{{ old('name') }}" autocomplete="off">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>المندوب</label>
                                    <select name="representative_id" id="representative_id"
                                        class="form-control select2" style="width:100%">
                                        <option value="">-- اختر --</option>
                                        @foreach ($representatives as $rep)
                                            <option value="{{ $rep->id }}"
                                                {{ old('representative_id') == $rep->id ? 'selected' : '' }}>
                                                {{ $rep->tree4_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>نوع العميل</label>
                                    <div class="d-flex">
                                        <select name="customer_type_id" id="customer_type_id"
                                            class="form-control select2 customer-type-select" style="width:100%">
                                            <option value="">-- اختر --</option>
                                            @foreach ($types as $type)
                                                <option value="{{ $type->id }}"
                                                    {{ old('customer_type_id') == $type->id ? 'selected' : '' }}>
                                                    {{ $type->name }}</option>
                                            @endforeach
                                        </select>
                                        @can('اضافة نوع عميل')
                                            <button type="button"
                                                class="btn btn-sm btn-outline-primary mr-1 toggle-mini-add"
                                                data-target="#miniTypeAdd">+</button>
                                        @endcan
                                    </div>
                                    @can('اضافة نوع عميل')
                                        <div class="mini-add-form" id="miniTypeAdd">
                                            <div class="d-flex">
                                                <input type="text" class="form-control mini-add-name"
                                                    placeholder="اسم نوع العميل">
                                                <button type="button" class="btn btn-sm btn-primary mr-1 mini-add-save"
                                                    data-url="{{ route('customer-type.quick.store') }}"
                                                    data-select=".customer-type-select">حفظ</button>
                                            </div>
                                            <small class="text-danger mini-add-error"></small>
                                        </div>
                                    @endcan
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>المنطقة</label>
                                    <div class="d-flex">
                                        <select name="area_id" id="area_id"
                                            class="form-control select2 area-select" style="width:100%">
                                            <option value="">-- اختر --</option>
                                            @foreach ($areas as $area)
                                                <option value="{{ $area->id }}"
                                                    {{ old('area_id') == $area->id ? 'selected' : '' }}>
                                                    {{ $area->name }}</option>
                                            @endforeach
                                        </select>
                                        @can('اضافة منطقة')
                                            <button type="button"
                                                class="btn btn-sm btn-outline-primary mr-1 toggle-mini-add"
                                                data-target="#miniAreaAdd">+</button>
                                        @endcan
                                    </div>
                                    @can('اضافة منطقة')
                                        <div class="mini-add-form" id="miniAreaAdd">
                                            <div class="d-flex">
                                                <input type="text" class="form-control mini-add-name"
                                                    placeholder="اسم المنطقة">
                                                <button type="button" class="btn btn-sm btn-primary mr-1 mini-add-save"
                                                    data-url="{{ route('area.quick.store') }}"
                                                    data-select=".area-select">حفظ</button>
                                            </div>
                                            <small class="text-danger mini-add-error"></small>
                                        </div>
                                    @endcan
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">البريد الالكتروني للعميل</label>
                                    <input type="email" name="email" id="email" class="form-control"
                                        value="{{ old('email') }}" autocomplete="off">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="phone">رقم هاتف العميل</label>
                                    <input type="number" name="phone" id="phone" class="form-control"
                                        value="{{ old('phone') }}" autocomplete="off">
                                </div>
                            </div>

                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="address">عنوان العميل</label>
                                    <input type="text" name="address" id="address" class="form-control"
                                        value="{{ old('address') }}" autocomplete="off">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button class="btn btn-primary" type="submit">إضافة</button>
                            <a href="{{ route('customer.index') }}" class="btn btn-secondary mr-2">رجوع</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/select2/js/select2.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifIt.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifit-custom.js') }}"></script>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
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

        $('#addCustomer').on('submit', function(e) {
            e.preventDefault();
            let isValid = true;
            var name = $('#name').val();
            var email = $('#email').val();
            var phone = $('#phone').val();

            $.ajax({
                url: '{{ route('customer.checkName') }}',
                method: 'GET',
                async: false,
                data: { name: name },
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
                    data: { email: email },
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
                    data: { phone: phone },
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
    </script>
@endsection
