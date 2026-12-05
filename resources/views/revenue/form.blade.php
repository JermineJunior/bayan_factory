@extends('layouts.app')
@section('css')
    <link href="{{ URL::asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto"> ادارة الايرادات</h5><span class="text-muted mt-1 tx-13 mr-2 mb-0">/
                    {{ $revenue ? 'تعديل ايراد' : 'إضافة ايراد' }}</span>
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

                    <div class="d-flex justify-content-between gap-2">
                        <h5 class="content-title mb-0 my-auto">
                            {{ $revenue ? 'تعديل ايراد' : 'إضافة ايراد جديد' }} :</h5>

                        <a href="{{ route('revenue.index') }}" class="btn btn-warning">
                            <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <form id="revenueForm"
                        action="{{ $revenue ? route('revenue.update', $revenue->id) : route('revenue.store') }}"
                        method="POST" class="form-horizontal form-label-left">
                        @csrf
                        @if ($revenue)
                            @method('PUT')
                        @endif

                        <div class="row">
                            <div class="col-xl-4">
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label>التاريخ</label>
                                    <input type="date" name="date" class="form-control entry-date"
                                        value="{{ old('date', $entryDate) }}" required>
                                </div>
                            </div>
                            <div class="col-xl-4">
                                <div class="form-group">
                                    <label>العملة</label>
                                    <select name="currency_id" class="form-control currency-select" required>
                                        @foreach ($currencies as $currency)
                                            <option value="{{ $currency->id }}"
                                                {{ (string) old('currency_id', $revenue->currency_id ?? $baseCurrency?->id) === (string) $currency->id ? 'selected' : '' }}>
                                                {{ $currency->name_ar }} ({{ $currency->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-xl-4">
                                <div class="form-group">
                                    <label>سعر الصرف</label>
                                    <input type="text" class="form-control rate-input"
                                        value="{{ old('exchange_rate', \App\Models\ExchangeRate::formatRate($revenue?->exchange_rate, false)) }}" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <span class="tx-danger">*</span><label for="dain">اسم الحساب</label>
                            <select name="dain" id="dain" class="form-control" required style="width: 100%">
                                <option value="">اختر الحساب</option>
                                @foreach ($dains as $dain)
                                    <option value="{{ $dain->id }}"
                                        {{ (string) old('dain', $revenue->dain_id ?? '') === (string) $dain->id ? 'selected' : '' }}>
                                        {{ $dain->tree4_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group row align-items-center">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>المبلغ نقدا</label>
                                    <input type="text" name="madin_name[0]"
                                        value="{{ old('madin_name.0', $revenue->cash_original ?? '') }}"
                                        class="form-control cach_price madin_name" placeholder="المبلغ نقدا">
                                </div>
                            </div>

                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>الخزنة</label>
                                    <select name="madin_id[0]" class="form-control cach_id" style="width:100%">
                                        <option value="">-- اختر الخزنة --</option>
                                        @foreach ($safes as $safe)
                                            <option value="{{ $safe->id }}"
                                                {{ (string) old('madin_id.0', $revenue->cach_id ?? '') === (string) $safe->id ? 'selected' : '' }}>
                                                {{ $safe->tree4_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group row align-items-center">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>المبلغ بالبنك</label>
                                    <input type="text" name="madin_name[1]"
                                        value="{{ old('madin_name.1', $revenue->bank_original ?? '') }}"
                                        class="form-control bank_price madin_name" placeholder="المبلغ بالبنك">
                                </div>
                            </div>

                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>البنك</label>
                                    <select name="madin_id[1]" class="form-control select2 bank_id" style="width: 100%;">
                                        <option value="">-- اختر البنك --</option>
                                        @foreach ($banks as $bank)
                                            <option value="{{ $bank->id }}"
                                                {{ (string) old('madin_id.1', $revenue->bank_id ?? '') === (string) $bank->id ? 'selected' : '' }}>
                                                {{ $bank->tree4_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="process_no">رقم العملية</label>
                            <input type="number" name="process_no" id="process_no" class="form-control" min="0"
                                value="{{ old('process_no') }}" placeholder="رقم العملية للاشعار">
                        </div>

                        <div class="form-group">
                            <label for="note">البيان</label>
                            <textarea name="note" id="note" class="form-control">{{ old('note', $revenue->note ?? '') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-center">
                            <button type="submit" class="btn btn-primary">
                                {{ $revenue ? 'تحديث البيانات' : 'إضافة' }}
                            </button>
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
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.form.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.validate.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/additional-methods.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/messages_ar.js') }}"></script>
    <script src="{{ URL::asset('js/currency-rate.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            $('#revenueForm select').select2();

            $('#revenueForm').validate({
                rules: {
                    dain: {
                        required: true
                    },
                    'madin_id[0]': {
                        required: {
                            depends: function() {
                                const $f = $(this.form);
                                const cashAmt = $f.find('input[name="madin_name[0]"]').val().trim();
                                const bankAmt = $f.find('input[name="madin_name[1]"]').val().trim();
                                const bankId = $f.find('select[name="madin_id[1]"]').val();
                                return cashAmt !== '' || (cashAmt === '' && bankAmt === '' && bankId === '');
                            }
                        }
                    },
                    'madin_name[0]': {
                        required: {
                            depends: function() {
                                return $(this.form).find('select[name="madin_id[0]"]').val() !== '';
                            }
                        }
                    },
                    'madin_id[1]': {
                        required: {
                            depends: function() {
                                return $(this.form).find('input[name="madin_name[1]"]').val().trim() !== '';
                            }
                        }
                    },
                    'madin_name[1]': {
                        required: {
                            depends: function() {
                                return $(this.form).find('select[name="madin_id[1]"]').val() !== '';
                            }
                        }
                    }
                },
                messages: {
                    dain: {
                        required: 'يرجى إدخال اسم الحساب'
                    },
                    'madin_id[0]': {
                        required: 'يرجى اختيار الخزنة'
                    },
                    'madin_name[0]': {
                        required: 'يرجى إدخال المبلغ نقداً'
                    },
                    'madin_id[1]': {
                        required: 'يرجى اختيار البنك'
                    },
                    'madin_name[1]': {
                        required: 'يرجى إدخال المبلغ بالبنك'
                    }
                },
                errorPlacement: function(error, element) {
                    if (element.hasClass('select2-hidden-accessible')) {
                        error.insertAfter(element.next('.select2'));
                    } else {
                        error.insertAfter(element);
                    }
                },
                errorElement: 'span',
                errorClass: 'text-danger',
                highlight: function(element) {
                    $(element).closest('.form-group').addClass('has-error');
                },
                unhighlight: function(element) {
                    $(element).closest('.form-group').removeClass('has-error');
                }
            });

            document.getElementById('revenueForm').addEventListener('submit', function() {
                document.querySelectorAll('#revenueForm input[name^="madin_name"]').forEach(function(input) {
                    input.value = input.value.replace(/,/g, '');
                });
            });

            document.querySelectorAll('#revenueForm .madin_name').forEach(function(input) {
                input.addEventListener('input', function() {
                    const oldPos = this.selectionStart;
                    const oldVal = this.value;
                    let cleaned = oldVal.replace(/[^0-9.]/g, '');
                    const firstDot = cleaned.indexOf('.');
                    if (firstDot !== -1) {
                        cleaned = cleaned.slice(0, firstDot + 1) + cleaned.slice(firstDot + 1).replace(/\./g, '');
                    }
                    const parts = cleaned.split('.');
                    const intWithCommas = (parts[0] || '').replace(/^0+(?!$)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                    this.value = firstDot === -1 ? intWithCommas : intWithCommas + '.' + (parts[1] || '');
                    const diff = this.value.length - oldVal.length;
                    this.setSelectionRange(oldPos + diff, oldPos + diff);
                });
            });

            initCurrencyRate('#revenueForm', '{{ route('exchange-rate.lookup') }}', {
                initialCurrencyId: @json($revenue?->currency_id),
                initialRate: @json(\App\Models\ExchangeRate::formatRate($revenue?->exchange_rate, false))
            });
        });
    </script>
@endsection
