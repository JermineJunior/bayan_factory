@extends('layouts.app')

@section('css')
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">أسعار الصرف</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ سجل أسعار الصرف</span>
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
                                notif({ msg: "تمت إضافة سعر الصرف بنجاح", type: "success" })
                            }
                        </script>
                    @endif
                    @if (session()->has('success_updated'))
                        <script>
                            window.onload = function() {
                                notif({ msg: "تم تحديث سعر الصرف بنجاح", type: "success" })
                            }
                        </script>
                    @endif
                    @if (session()->has('success_deleted'))
                        <script>
                            window.onload = function() {
                                notif({ msg: "تم حذف سعر الصرف بنجاح", type: "success" })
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

                    <div class="d-flex justify-content-between gap-2 mg-t-20 flex-wrap">
                        <div class="d-flex gap-2 flex-wrap">
                            @can('اضافة سعر صرف')
                                <a class="modal-effect btn btn-primary ml-2" data-effect="effect-super-scaled" data-toggle="modal"
                                    href="#addModal">
                                    <i class="fa fa-plus"></i>&nbsp;&nbsp;إضافة سعر صرف
                                </a>
                            @endcan

                            @can('تحديث اسعار المنتجات')
                               {{--  <form action="{{ route('exchange-rate.update-product-prices') }}" method="post"
                                    onsubmit="return confirm('سيتم إعادة حساب أسعار المنتجات بسعر الدولار الحالي. هل تريد المتابعة؟')">
                                    @csrf
                                    <button class="btn btn-info" type="submit">
                                        <i class="fa fa-refresh"></i>&nbsp;&nbsp;تحديث أسعار المنتجات بسعر الدولار
                                    </button>
                                </form> --}}
                            @endcan
                        </div>

                        <a href="javascript:history.back()" class="btn btn-warning">
                            <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row row-sm mb-4">
                        @forelse ($summary as $currency)
                            <div class="col-sm-6 col-lg-4 col-xl-3">
                                <div class="card border mb-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1">{{ $currency->name_ar }}</h6>
                                                <span class="text-muted tx-12">{{ $currency->code }}</span>
                                            </div>
                                            <span class="badge badge-light">{{ $currency->symbol }}</span>
                                        </div>
                                        @if ($currency->latestExchangeRate)
                                              <h4 class="text-primary mt-3 mb-1">
                                                {{ \App\Models\ExchangeRate::formatRate($currency->latestExchangeRate->rate) }}
                                            </h4>
                                            <span class="text-muted tx-12">
                                                بتاريخ
                                                {{ $currency->latestExchangeRate->effective_date->format('Y-m-d') }}
                                            </span>
                                        @else
                                            <h6 class="text-danger mt-3 mb-0">لا يوجد سعر صرف</h6>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="alert alert-info mb-0">لا توجد عملات أجنبية نشطة حالياً.</div>
                            </div>
                        @endforelse
                    </div>

                    <form action="{{ route('exchange-rate.index') }}" method="get" class="mb-3">
                        <div class="row row-sm">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>العملة</label>
                                    <select name="currency_id" class="form-control">
                                        <option value="">كل العملات</option>
                                        @foreach ($filterCurrencies as $currency)
                                            <option value="{{ $currency->id }}"
                                                {{ (string) request('currency_id') === (string) $currency->id ? 'selected' : '' }}>
                                                {{ $currency->name_ar }} ({{ $currency->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>من تاريخ</label>
                                    <input type="date" name="from" class="form-control" value="{{ request('from') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>إلى تاريخ</label>
                                    <input type="date" name="to" class="form-control" value="{{ request('to') }}">
                                </div>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <div class="form-group w-100">
                                    <button class="btn btn-secondary btn-block" type="submit">
                                        <i class="fa fa-search"></i>&nbsp;بحث
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table text-md-nowrap text-center">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>العملة</th>
                                    <th>السعر مقابل {{ \App\Models\Currency::base()?->name_ar ?? 'العملة الأساسية' }}</th>
                                    <th>تاريخ السريان</th>
                                    <th>المستخدم</th>
                                    <th>العمليات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($exchangeRates as $exchangeRate)
                                    <tr>
                                        <td>{{ $exchangeRates->firstItem() + $loop->index }}</td>
                                        <td>
                                            <strong>{{ $exchangeRate->currency->name_ar ?? '—' }}</strong>
                                            <span class="text-muted">({{ $exchangeRate->currency->code ?? '' }})</span>
                                        </td>
                                        <td>
                                            <span class="text-success font-weight-bold">
                                                {{ \App\Models\ExchangeRate::formatRate($exchangeRate->rate) }}
                                            </span>
                                        </td>
                                        <td>{{ $exchangeRate->effective_date->format('Y-m-d') }}</td>
                                        <td>{{ $exchangeRate->creator->name ?? '—' }}</td>
                                        <td>
                                            @can('تعديل سعر صرف')
                                                <a class="modal-effect btn btn-outline-success btn-sm" data-effect="effect-super-scaled"
                                                    data-toggle="modal" href="#editModal" data-id="{{ $exchangeRate->id }}"
                                                    data-currency-id="{{ $exchangeRate->currency_id }}"
                                                    data-rate="{{ \App\Models\ExchangeRate::formatRate($exchangeRate->rate, false) }}"
                                                    data-effective-date="{{ $exchangeRate->effective_date->format('Y-m-d') }}"
                                                    title="تعديل">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                            @endcan
                                            @can('حذف سعر صرف')
                                                <a class="modal-effect btn btn-outline-danger btn-sm" data-target="#deleteModal"
                                                    data-toggle="modal" href="#deleteModal" data-id="{{ $exchangeRate->id }}"
                                                    data-currency="{{ $exchangeRate->currency->name_ar ?? '' }}"
                                                    data-date="{{ $exchangeRate->effective_date->format('Y-m-d') }}" title="حذف">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-muted">لا توجد أسعار صرف مسجلة حالياً</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $exchangeRates->links('vendor.pagination.bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>

        @can('اضافة سعر صرف')
            <div class="modal" id="addModal">
                <div class="modal-dialog" role="document">
                    <div class="modal-content modal-content-demo">
                        <div class="modal-header">
                            <h6 class="modal-title">إضافة سعر صرف</h6>
                            <button aria-label="Close" class="close" data-dismiss="modal" type="button">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="addExchangeRateForm" action="{{ route('exchange-rate.store') }}" method="post">
                            @csrf
                            <div class="modal-body">
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>العملة</label>
                                    <select name="currency_id" class="form-control" required>
                                        <option value="">اختر العملة</option>
                                        @foreach ($rateableCurrencies as $currency)
                                            <option value="{{ $currency->id }}">{{ $currency->name_ar }}
                                                ({{ $currency->code }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>السعر</label>
                                    <input type="number" name="rate" class="form-control" step="any"
                                        min="0.00000001" required>
                                </div>
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>تاريخ السريان</label>
                                    <input type="date" name="effective_date" class="form-control"
                                        value="{{ now()->toDateString() }}" required>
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

        @can('تعديل سعر صرف')
            <div class="modal" id="editModal">
                <div class="modal-dialog" role="document">
                    <div class="modal-content modal-content-demo">
                        <div class="modal-header">
                            <h6 class="modal-title">تعديل سعر الصرف</h6>
                            <button aria-label="Close" class="close" data-dismiss="modal" type="button">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="editExchangeRateForm" action="#" method="post">
                            @csrf
                            @method('PUT')
                            <div class="modal-body">
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>العملة</label>
                                    <select name="currency_id" id="edit_currency_id" class="form-control" required>
                                        @foreach ($rateableCurrencies as $currency)
                                            <option value="{{ $currency->id }}">{{ $currency->name_ar }}
                                                ({{ $currency->code }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>السعر</label>
                                    <input type="number" name="rate" id="edit_rate" class="form-control"
                                        step="any" min="0.00000001" required>
                                </div>
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>تاريخ السريان</label>
                                    <input type="date" name="effective_date" id="edit_effective_date"
                                        class="form-control" required>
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

        @can('حذف سعر صرف')
            <div class="modal" id="deleteModal">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content tx-size-sm">
                        <div class="modal-body tx-center pd-y-20 pd-x-20">
                            <button aria-label="Close" class="close" data-dismiss="modal" type="button">
                                <span aria-hidden="true">&times;</span>
                            </button>
                            <i class="icon icon ion-ios-close-circle-outline tx-100 tx-danger lh-1 mg-t-20 d-inline-block"></i>
                            <form action="#" method="post" id="deleteExchangeRateForm">
                                @csrf
                                @method('DELETE')
                                <h4 class="tx-danger mg-b-20">هل تريد حذف سعر الصرف بالفعل؟</h4>
                                <p class="mg-b-20 mg-x-20" id="deleteExchangeRateInfo"></p>
                                <p class="mg-b-20 mg-x-20">المعاملات الحالية تحتفظ بالسعر المخزن عليها، ولن يتأثر سعرها
                                    بحذف سعر الصرف.</p>
                                <button class="btn ripple btn-danger pd-x-25" type="submit">نعم، حذف سعر الصرف</button>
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
            $('#editModal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                var modal = $(this);

                $('#editExchangeRateForm').attr('action', '{{ route('exchange-rate.update', ':id') }}'.replace(':id', id));
                modal.find('#edit_currency_id').val(String(button.data('currency-id')));
                modal.find('#edit_rate').val(button.data('rate'));
                modal.find('#edit_effective_date').val(button.data('effective-date'));
            });

            $('#deleteModal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                var modal = $(this);

                $('#deleteExchangeRateForm').attr('action', '{{ route('exchange-rate.destroy', ':id') }}'.replace(':id', id));
                modal.find('#deleteExchangeRateInfo').text(
                    (button.data('currency') || '') + ' - ' + (button.data('date') || '')
                );
            });

            $.validator.addMethod('maxEightDecimals', function(value, element) {
                return this.optional(element) || /^\d+(\.\d{1,8})?$/.test(value);
            }, 'السعر يجب ألا يزيد عن 8 أرقام عشرية.');

            $('#addExchangeRateForm, #editExchangeRateForm').each(function() {
                $(this).validate({
                    rules: {
                        currency_id: {
                            required: true
                        },
                        rate: {
                            required: true,
                            number: true,
                            min: 0.00000001,
                            maxEightDecimals: true
                        },
                        effective_date: {
                            required: true,
                            date: true
                        }
                    },
                    messages: {
                        currency_id: {
                            required: 'يرجى اختيار العملة.'
                        },
                        rate: {
                            required: 'يرجى إدخال السعر.',
                            number: 'يجب أن يكون السعر رقماً.',
                            min: 'يجب أن يكون السعر أكبر من صفر.'
                        },
                        effective_date: {
                            required: 'يرجى إدخال تاريخ السريان.',
                            date: 'يرجى إدخال تاريخ صالح.'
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
