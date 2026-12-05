@extends('layouts.app')
@section('css')
    <link href="{{ URL::asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto"> مصروفات قيد التنفيذ</h5><span
                    class="text-muted mt-1 tx-13 mr-2 mb-0">/
                    {{ $expense ? 'تعديل مصروف' : 'إضافة مصروف' }}</span>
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
                            {{ $expense ? 'تعديل مصروف' : 'إضافة مصروف جديد' }} :</h5>

                        <a href="{{ route('expense-for-entage') }}" class="btn btn-warning">
                            <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <form id="entagExpenseForm"
                        action="{{ $expense ? route('expense-for-entage-update', $expense->id) : route('expense-for-entage-store') }}"
                        method="POST" class="form-horizontal form-label-left">
                        @csrf
                        @if ($expense)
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
                                                {{ (string) old('currency_id', $expense->currency_id ?? $baseCurrency?->id) === (string) $currency->id ? 'selected' : '' }}>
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
                                        value="{{ old('exchange_rate', \App\Models\ExchangeRate::formatRate($expense?->exchange_rate, false)) }}" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <span class="tx-danger">*</span><label for="madin">اسم الحساب</label>
                            <select name="madin" id="madin" class="form-control" required style="width: 100%">
                                <option value="">اختر الحساب</option>
                                @foreach ($madins as $madin)
                                    <option value="{{ $madin->id }}"
                                        {{ (string) old('madin', $expense->madin_id ?? '') === (string) $madin->id ? 'selected' : '' }}>
                                        {{ $madin->tree4_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <span class="tx-danger">*</span><label for="entag_ERF_id">طلبات قيد التنفيذ</label>
                            <select name="entag_ERF_id" id="entag_ERF_id" class="form-control" required
                                style="width: 100%">
                                @foreach ($purchase_invoices as $item)
                                    <option value="{{ $item->id }}"
                                        {{ (string) old('entag_ERF_id', $expense->entag_ERF_id ?? '') === (string) $item->id ? 'selected' : '' }}>
                                        رقم الطلبيه {{ $item->invoice_number }} التاريخ {{ $item->invoice_date }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group row align-items-center">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>المبلغ نقدا</label>
                                    <input type="text" name="dain_name[0]"
                                        value="{{ old('dain_name.0', $expense->cash_original ?? '') }}"
                                        class="form-control cach_price dain_name" placeholder="المبلغ نقدا">
                                </div>
                            </div>

                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>الخزنة</label>
                                    <select name="dain_id[0]" class="form-control cach_id" style="width:100%">
                                        <option value="">-- اختر الخزنة --</option>
                                        @foreach ($safes as $safe)
                                            <option value="{{ $safe->id }}"
                                                {{ (string) old('dain_id.0', $expense->cach_id ?? '') === (string) $safe->id ? 'selected' : '' }}>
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
                                    <input type="text" name="dain_name[1]"
                                        value="{{ old('dain_name.1', $expense->bank_original ?? '') }}"
                                        class="form-control bank_price dain_name" placeholder="المبلغ بالبنك">
                                </div>
                            </div>

                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>البنك</label>
                                    <select name="dain_id[1]" class="form-control select2 bank_id" style="width: 100%;">
                                        <option value="">-- اختر البنك --</option>
                                        @foreach ($banks as $bank)
                                            <option value="{{ $bank->id }}"
                                                {{ (string) old('dain_id.1', $expense->bank_id ?? '') === (string) $bank->id ? 'selected' : '' }}>
                                                {{ $bank->tree4_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <span class="tx-danger">*</span><label for="note">البيان</label>
                            <textarea name="note" id="note" class="form-control" required>{{ old('note', $expense->note ?? '') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-center">
                            <button type="submit" class="btn btn-primary">
                                {{ $expense ? 'تحديث البيانات' : 'إضافة' }}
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
            $('#entagExpenseForm select').select2();

            $('#entagExpenseForm').validate({
                rules: {
                    madin: {
                        required: true
                    },
                    entag_ERF_id: {
                        required: true
                    },
                    note: {
                        required: true
                    },
                    'dain_id[0]': {
                        required: {
                            depends: function() {
                                const $f = $(this.form);
                                const cashAmt = $f.find('input[name="dain_name[0]"]').val().trim();
                                const bankAmt = $f.find('input[name="dain_name[1]"]').val().trim();
                                const bankId = $f.find('select[name="dain_id[1]"]').val();
                                return cashAmt !== '' || (cashAmt === '' && bankAmt === '' && bankId === '');
                            }
                        }
                    },
                    'dain_name[0]': {
                        required: {
                            depends: function() {
                                return $(this.form).find('select[name="dain_id[0]"]').val() !== '';
                            }
                        }
                    },
                    'dain_id[1]': {
                        required: {
                            depends: function() {
                                return $(this.form).find('input[name="dain_name[1]"]').val().trim() !== '';
                            }
                        }
                    },
                    'dain_name[1]': {
                        required: {
                            depends: function() {
                                return $(this.form).find('select[name="dain_id[1]"]').val() !== '';
                            }
                        }
                    }
                },
                messages: {
                    madin: {
                        required: 'يرجى إدخال اسم الحساب'
                    },
                    entag_ERF_id: {
                        required: 'يرجى اختيار طلب قيد التنفيذ'
                    },
                    note: {
                        required: 'يرجى إدخال البيان'
                    },
                    'dain_id[0]': {
                        required: 'يرجى اختيار الخزنة'
                    },
                    'dain_name[0]': {
                        required: 'يرجى إدخال المبلغ نقداً'
                    },
                    'dain_id[1]': {
                        required: 'يرجى اختيار البنك'
                    },
                    'dain_name[1]': {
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

            document.getElementById('entagExpenseForm').addEventListener('submit', function() {
                document.querySelectorAll('#entagExpenseForm input[name^="dain_name"]').forEach(function(input) {
                    input.value = input.value.replace(/,/g, '');
                });
            });

            document.querySelectorAll('#entagExpenseForm .dain_name').forEach(function(input) {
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

            initCurrencyRate('#entagExpenseForm', '{{ route('exchange-rate.lookup') }}', {
                initialCurrencyId: @json($expense?->currency_id),
                initialRate: @json(\App\Models\ExchangeRate::formatRate($expense?->exchange_rate, false))
            });
        });
    </script>
@endsection
