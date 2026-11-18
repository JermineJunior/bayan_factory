@extends('layouts.app')

@section('css')
    <!-- Internal Data table css -->
    <link href="{{ URL::asset('assets/plugins/datatable/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
@endsection

@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">إدارة العملة</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ سعر الدولار اليوم</span>
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection

@section('content')
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">سعر الدولار مقابل الجنيه</h5>

                    <div>
                        <a class="modal-effect btn btn-primary" data-effect="effect-super-scaled" data-toggle="modal"
                            href="#editModal">
                            <i class="fa fa-edit"></i>&nbsp; تعديل السعر
                        </a>
                        <a href="javascript:history.back()" class="btn btn-warning">
                            <i class="fa fa-arrow-right"></i>&nbsp;رجوع
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    @if (session('success'))
                        <script>
                            window.onload = function() {
                                notif({
                                    msg: "{{ session('success') }}",
                                    type: "success"
                                })
                            }
                        </script>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-bordered text-center">
                            <thead class="thead-light">
                                <tr>
                                    <th>العملة</th>
                                    <th>القيمة مقابل الجنيه</th>
                                    <th>آخر تحديث</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($currency)
                                    <tr>
                                        <td><strong>الدولار($)</strong></td>
                                        <td><span
                                                class="text-success font-weight-bold">{{ number_format($currency->price_usd, 2) }}</span>
                                            جنيه </td>
                                        <td>{{ $currency->updated_at->format('Y-m-d h:i A') }}</td>
                                    </tr>
                                @else
                                    <tr>
                                        <td colspan="3" class="text-muted">لا توجد بيانات حالياً</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
    </div>

    <!-- تعديل العملة -->
    <div class="modal" id="editModal">
        <div class="modal-dialog" role="document">
            <div class="modal-content modal-content-demo">
                <div class="modal-header">
                    <h6 class="modal-title">تعديل سعر الدولار</h6>
                    <button aria-label="Close" class="close" data-dismiss="modal" type="button">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('currency.update', $currency->id ?? 1) }}" method="post" id="editCurrencyForm">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="form-group">
                            <label>سعر الدولار مقابل الجنيه</label>
                            <input type="number" name="price_usd" value="{{ $currency->price_usd ?? '' }}" step="0.01"
                                class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn ripple btn-primary" type="submit">حفظ التغييرات</button>
                        <button class="btn ripple btn-secondary" data-dismiss="modal" type="button">إغلاق</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <!--Internal  Notify js -->
    <script src="{{ URL::asset('assets/plugins/notify/js/notifIt.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifit-custom.js') }}"></script>

    {{-- Validation --}}
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.validate.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/messages_ar.js') }}"></script>

    <script>
        $('#editCurrencyForm').validate({
            rules: {
                rate: {
                    required: true,
                    number: true,
                    min: 0
                }
            },
            messages: {
                rate: {
                    required: "يرجى إدخال سعر جنية مصري.",
                    number: "الرجاء إدخال رقم صالح.",
                    min: "القيمة يجب أن تكون موجبة."
                }
            },
            errorElement: "span",
            errorClass: "text-danger",
            highlight: function(element) {
                $(element).addClass('is-invalid');
            },
            unhighlight: function(element) {
                $(element).removeClass('is-invalid');
            }
        });
    </script>
@endsection
