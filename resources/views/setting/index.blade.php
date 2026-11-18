@extends('layouts.app')

@section('title', 'بيانات المؤسسة')

@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto"> بيانات المؤسسة</h5><span class="text-muted mt-1 tx-13 mr-2 mb-0">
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
                    <form action="{{ route('setting.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <label for="name">اسم المؤسسة</label>
                                    <input type="text" id="name" name="name" class="form-control"
                                        value="{{ $info->name }}" placeholder="اسم المؤسسة">
                                    @error('name')
                                        <span class="text-danger"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <label for="email">البريد الإلكتروني للمؤسسة</label>
                                    <input type="email" id="email" name="email" class="form-control"
                                        value="{{ $info->email }}" placeholder="البريد الإلكتروني">
                                    @error('email')
                                        <span class="text-danger"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <label for="location">عنوان المؤسسة</label>
                                    <input type="text" id="location" name="location" class="form-control"
                                        value="{{ $info->location }}" placeholder="عنوان المؤسسة">
                                    @error('location')
                                        <span class="text-danger"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <label for="phone">رقم التلفون للمؤسسة</label>
                                    <input type="tel" id="phone" name="phone" class="form-control text-right"
                                        value="{{ $info->phone }}" placeholder="رقم التلفون">
                                    @error('phone')
                                        <span class="text-danger"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <label for="note">الملاحظة</label>
                                    <input type="tel" id="note" name="note" class="form-control text-right"
                                        value="{{ $info->note }}" placeholder="الملاحظة">
                                        <small>في حالة كتابة الملاحظة سوف تظهر في شاشة المبيعات عند الطباعة </small>
                                    @error('note')
                                        <span class="text-danger"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="mb-3">
                                    <label for="logo" class="form-label">صورة المؤسسة</label>
                                    <input type="file" id="logo" name="logo" class="form-control"
                                        accept="image/*" onchange="previewImage(event)">
                                    @error('logo')
                                        <span class="text-danger"><strong>{{ $message }}</strong></span>
                                    @enderror
                                    <div class="mt-2">
                                        <img id="preview" src="{{ asset('image/logo/' . $info->logo) }}"
                                            class="img-thumbnail" width="150" alt="شعار المؤسسة">
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 text-center">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="fas fa-save"></i> حفظ البيانات
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    </div>
    </div>
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/notify/js/notifIt.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifit-custom.js') }}"></script>
    <script>
        function previewImage(event) {
            var reader = new FileReader();
            reader.onload = function() {
                var output = document.getElementById('preview');
                output.src = reader.result;
            };
            reader.readAsDataURL(event.target.files[0]);
        }
    </script>
@endsection
