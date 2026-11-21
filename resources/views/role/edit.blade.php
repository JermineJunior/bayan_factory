@extends('layouts.app')
@section('css')
    <!--Internal  Font Awesome -->
    <link href="{{ URL::asset('assets/plugins/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    <!--Internal  treeview -->
    <style>
        .permission-group {
            margin-bottom: 25px;
        }

        .permission-group-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding-bottom: 8px;
            margin-bottom: 12px;
            border-bottom: 1px solid #d8dde3;
        }

        .permission-group-header h5 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
        }

        .permission-group-toggle {
            display: flex;
            align-items: center;
            gap: 6px;
            margin: 0;
            color: #555;
            font-size: 13px;
            white-space: nowrap;
            cursor: pointer;
        }

        .permission-container {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
        }

        .permission-label {
            display: flex;
            align-items: center;
            min-height: 44px;
            font-size: 14px;
            gap: 10px;
            padding: 8px;
            background: #fff;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            overflow-wrap: anywhere;
        }

        .custom-checkbox {
            transform: scale(1.2);
        }

        @media (max-width: 1199.98px) {
            .permission-container {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 991.98px) {
            .permission-container {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 575.98px) {
            .permission-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endsection
@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h4 class="content-title mb-0 my-auto">الصلاحيات</h4>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ تعديل نوع مستخدم</span>
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection
@section('content')
    @if (count($errors) > 0)
        <div class="alert alert-danger">
            <button aria-label="Close" class="close" data-dismiss="alert" type="button">
                <span aria-hidden="true">&times;</span>
            </button>
            <strong>خطأ!</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <form id="roleForm" action="{{ route('role.update', $role->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="row">
            <div class="col-md-12">
                <div class="card mg-b-20">
                    <div class="card-header pb-0">
                        <div class="col-sm-1 col-md-12">
                            <div class="float-left">
                                <a href="javascript:history.back()" class="btn btn-warning">
                                    <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="main-content-label mg-b-5">
                            <div class="col-md-7">
                                <div class="form-group">
                                    <label><span class="tx-danger">*</span> اسم الصلاحية</label>
                                    <input type="text" class="form-control" name="name" required
                                        value="{{ $role->name }}">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <h5 class="mb-0">الأذونات</h5>
                        </div>

                        <div id="permission-error" class="text-danger"></div>

                        @foreach ($groupedPermissions as $groupTitle => $groupPermissions)
                            <div class="permission-group">
                                <div class="permission-group-header">
                                    <h5>{{ $groupTitle }}</h5>
                                    <label class="permission-group-toggle">
                                        <input type="checkbox" class="group-toggle">
                                        <span>تحديد الكل</span>
                                    </label>
                                </div>
                                <div class="permission-container">
                                    @foreach ($groupPermissions as $permission)
                                        <label class="permission-label">
                                            <input type="checkbox" @checked($role->permissions->contains('name', $permission->name))
                                                class="custom-checkbox permission-checkbox" name="permission[]"
                                                value="{{ $permission->name }}">
                                            <span>{{ $permission->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        <div class="col-md-12 text-center mt-3">
                            <button type="submit" class="btn btn-main-primary">تأكيد</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
@section('js')
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Internal Treeview js -->
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.form.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.validate.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/additional-methods.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/messages_ar.js') }}"></script>
    <script>
        $(document).ready(function() {
            function syncGroupToggle($group) {
                var $checkboxes = $group.find('.permission-checkbox');
                var $toggle = $group.find('.group-toggle');
                var checkedCount = $checkboxes.filter(':checked').length;
                var total = $checkboxes.length;

                $toggle.prop('checked', total > 0 && checkedCount === total);
                $toggle.prop('indeterminate', checkedCount > 0 && checkedCount < total);
            }

            $('.permission-group').each(function() {
                syncGroupToggle($(this));
            });

            $('.group-toggle').on('change', function() {
                var $group = $(this).closest('.permission-group');
                $group.find('.permission-checkbox').prop('checked', this.checked);
                $(this).prop('indeterminate', false);
            });

            $('.permission-checkbox').on('change', function() {
                syncGroupToggle($(this).closest('.permission-group'));
            });

            $('#roleForm').validate({
                rules: {
                    name: {
                        required: true
                    },
                    'permission[]': {
                        required: function() {
                            return $('input[name="permission[]"]:checked').length === 0;
                        }
                    }
                },
                messages: {
                    name: {
                        required: "ادخل اسم الصلاحية من فضلك"
                    },
                    'permission[]': {
                        required: "ادخل صلاحية واحدة على الاقل."
                    }
                },
                errorPlacement: function(error, element) {
                    if (element.attr("name") == "permission[]") {
                        error.appendTo("#permission-error");
                    } else {
                        error.insertAfter(element);
                    }
                },
                errorElement: "span",
                errorClass: "text-danger",
                highlight: function(element) {
                    $(element).closest('.form-group').addClass('has-error');
                },
                unhighlight: function(element) {
                    $(element).closest('.form-group').removeClass('has-error');
                }
            });
        });
    </script>
@endsection
