<!-- main-sidebar -->

<div class="app-sidebar__overlay" data-toggle="sidebar"></div>
<aside class="app-sidebar sidebar-scroll">
    <div class="main-sidebar-header active">
        <a class="desktop-logo logo-light active" href="{{ url('/' . ($page = 'home')) }}">
            {{-- <img src="{{ asset('image/logo/' . GeneralSiteSettings('logo')) }}" class="main-logo" alt="logo"> --}}
            <img src="{{ asset('image/logo/' . GeneralSiteSettings('logo')) }}" class="main-logo" alt="logo" />
        </a>
        <a class="desktop-logo logo-dark active" href="{{ url('/' . ($page = 'home')) }}"><img
                src="{{ asset('image/logo/' . GeneralSiteSettings('logo')) }}" class="main-logo dark-theme"
                alt="logo"></a>
        <a class="logo-icon mobile-logo icon-light active" href="{{ url('/' . ($page = 'home')) }}"><img
                src="{{ asset('image/logo/' . GeneralSiteSettings('logo')) }}" class="logo-icon" alt="logo"></a>
        <a class="logo-icon mobile-logo icon-dark active" href="{{ url('/' . ($page = 'home')) }}"><img
                src="{{ asset('image/logo/' . GeneralSiteSettings('logo')) }}" class="logo-icon dark-theme"
                alt="logo"></a>
    </div>
    <div class="main-sidemenu">
        <div class="app-sidebar__user clearfix">
            <div class="dropdown user-pro-body">
                <div class="">
                    <img alt="user-img" class="avatar avatar-xl brround"
                        src="{{ asset('image/logo/' . GeneralSiteSettings('logo')) }}"><span
                        class="avatar-status profile-status bg-green"></span>
                </div>
                <div class="user-info">
                    <h4 class="font-weight-semibold mt-3 mb-0">{{ Auth::user()->name }}</h4>
                    <span class="mb-0 text-muted">{{ Auth::user()->email }}</span>
                </div>
            </div>
        </div>
        <ul class="side-menu">
            <li class="side-item side-item-category"> برنامج نظام المبيعات</li>
            @if (auth()->user()->representative_id != null)
                <li class="slide">
                    <a class="side-menu__item" href="{{ route('preliminaryInvoice.create') }}"><svg
                            xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <polyline points="14 2 14 8 20 8" />
                        </svg>

                        <span class="side-menu__label">فاتورة مبدئية</span>
                    </a>
                </li>
                <li class="slide">
                    <a class="side-menu__item" href="{{ route('report.customer.account') }}"><svg
                            xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M7 21v-2a4 4 0 0 1 3-3.87" />
                            <circle cx="12" cy="7" r="4" />
                        </svg>

                        <span class="side-menu__label">كشف حساب لعملائك</span>
                    </a>
                </li>
                <li class="slide">
                    <a class="side-menu__item" href="{{ route('report.representative.customer.index') }}"><svg
                            xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 3v18h18" />
                            <polyline points="3 13 9 7 14 12 21 5" />
                        </svg>

                        <span class="side-menu__label">كشف مديونيات مديونياتك</span>
                    </a>
                </li>
            @else
                @can('الرئيسية')
                    <li class="slide">
                        <a class="side-menu__item" href="{{ route('welcome') }}"><svg xmlns="http://www.w3.org/2000/svg"
                                class="side-menu__icon" viewBox="0 0 24 24">
                                <path d="M12 3l10 9h-3v8h-6v-6H9v6H3v-8H2z" />
                            </svg>
                            <span class="side-menu__label">الرئيسية</span>
                        </a>
                    </li>
                @endcan
                @canany([
                    'قائمة الشركات',
                    'قائمة الفروع',
                    'قائمة الوحدات',
                    'قائمة البنوك',
                    'قائمة الخزن',
                    'قائمة العملات',
                    'قائمة اسعار الصرف',
                    ])
                    <li class="slide">
                        <a class="side-menu__item" data-toggle="slide" href="#"><svg
                                xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24">
                               
  <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12a7.5 7.5 0 0 0 15 0m-15 0a7.5 7.5 0 1 1 15 0m-15 0H3m16.5 0H21m-1.5 0H12m-8.457 3.077 1.41-.513m14.095-5.13 1.41-.513M5.106 17.785l1.15-.964m11.49-9.642 1.149-.964M7.501 19.795l.75-1.3m7.5-12.99.75-1.3m-6.063 16.658.26-1.477m2.605-14.772.26-1.477m0 17.726-.26-1.477M10.698 4.614l-.26-1.477M16.5 19.794l-.75-1.299M7.5 4.205 12 12m6.894 5.785-1.149-.964M6.256 7.178l-1.15-.964m15.352 8.864-1.41-.513M4.954 9.435l-1.41-.514M12.002 12l-3.75 6.495" />

                            </svg><span class="side-menu__label"> الضبط العام</span><i
                                class="angle fe fe-chevron-down"></i></a>
                        <ul class="slide-menu">
                            {{-- @can('قائمة الشركات') --}}
                                {{-- <li><a class="slide-item" href="{{ route('category.index') }}">قائمة التصنيفات</a></li> --}}
                            {{-- @endcan --}}
                           {{--  @can('قائمة الفروع')
                                <li><a class="slide-item" href="{{ route('branch.index') }}">قائمة الفروع</a></li>
                               
                            @endcan --}}
                            @can('قائمة الوحدات')
                                <li><a class="slide-item" href="{{ route('unit.index') }}">قائمة الوحدات </a></li>
                            @endcan
                            @can('قائمة البنوك')
                                <li><a class="slide-item" href="{{ route('bank.index') }}">قائمة البنوك </a></li>
                            @endcan
                            @can('قائمة الخزن')
                                <li><a class="slide-item" href="{{ route('safe.index') }}">قائمة الخزن </a></li>
                            @endcan
                            @can('قائمة العملات')
                                <li><a class="slide-item" href="{{ route('currency.index') }}">العملات</a></li>
                            @endcan
                            @can('قائمة اسعار الصرف')
                                <li><a class="slide-item" href="{{ route('exchange-rate.index') }}">أسعار الصرف</a></li>
                            @endcan
                        </ul>
                    </li>
                @endcanany

                @canany(['قائمة المنتجات', 'قائمة انواع المنتجات', 'قائمة المواد الخام', 'قائمة وصفات الانتاج', 'قائمة خدمات الانتاج'])
                    <li class="slide">
                        <a class="side-menu__item" data-toggle="slide" href="#"><svg
                                xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                stroke-linejoin="round">
                                <circle cx="12" cy="5" r="2.5" />
                                <circle cx="5" cy="19" r="2.5" />
                                <circle cx="19" cy="19" r="2.5" />
                                <path d="M12 7.5V12M5 16.5V12h14v4.5" />
                            </svg>
                            <span class="side-menu__label">شجرة الانتاج</span><i
                                class="angle fe fe-chevron-down"></i></a>
                        <ul class="slide-menu">
                            @can('قائمة المنتجات')
                                <li><a class="slide-item" href="{{ route('product.index') }}">قائمة المنتجات </a></li>
                            @endcan
                            @can('قائمة انواع المنتجات')
                                <li><a class="slide-item" href="{{ route('product-type.index') }}">أنواع المنتجات </a></li>
                            @endcan
                            @can('قائمة المواد الخام')
                                <li><a class="slide-item" href="{{ route('raw-material.index') }}">المواد الخام </a></li>
                            @endcan
                            @can('قائمة وصفات الانتاج')
                                <li><a class="slide-item" href="{{ route('recipe.index') }}">وصفات الإنتاج</a></li>
                            @endcan
                            @can('قائمة خدمات الانتاج')
                                <li><a class="slide-item" href="{{ route('service.index') }}">خدمات الانتاج</a></li>
                            @endcan
                        </ul>
                    </li>
                @endcanany

                    @canany([
                        'قائمة طلبيات الانتاج',
                        'اضافة طلبية انتاج',
                        'تعديل طلبية انتاج',
                        'حذف طلبية انتاج',
                        'اعتماد طلبية انتاج',
                        'قائمة صرف الخام',
                        'اضافة صرف خام',
                        'تعديل صرف خام',
                        'حذف صرف خام',
                        'قائمة مصروفات الانتاج',
                        'اضافة مصروف انتاج',
                        'تقارير الانتاج',
                        'تقرير تكلفة الانتاج',
                    ])
                        <li class="slide">
                            <a class="side-menu__item" data-toggle="slide" href="#"><svg
                                    xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24">
                                   <path d="M33.47,7.37a1,1,0,0,0-1,.06L23,13.77V8.26a1,1,0,0,0-1.64-.77L13.48,14H10V4.62a1,1,0,0,0-.78-1l-4-.9a1,1,0,0,0-.85.2A1,1,0,0,0,4,3.73V14H3a1,1,0,0,0-1,1V31a1,1,0,0,0,1,1H33a1,1,0,0,0,1-1V8.26A1,1,0,0,0,33.47,7.37ZM6,5l2,.44V14H6ZM32,30H4V16h9.83a1,1,0,0,0,.64-.23L21,10.37v5.28a1,1,0,0,0,1.56.83L32,10.14Z"/>

<rect x="6" y="17.99" width="8" height="2"/>

<rect x="6" y="21.99" width="8" height="2"/>

<rect x="6" y="25.99" width="8" height="2"/>

<rect x="19" y="18.99" width="2" height="3"/>

<rect x="19" y="24.99" width="2" height="3"/>

<rect x="23" y="18.99" width="2" height="3"/>

<rect x="23" y="24.99" width="2" height="3"/>

<rect x="27" y="18.99" width="2" height="3"/>

<rect x="27" y="24.99" width="2" height="3"/>

</g>
                                </svg><span class="side-menu__label">قسم الإنتاج </span><i
                                    class="angle fe fe-chevron-down"></i></a>
                            <ul class="slide-menu">
                                @can('قائمة طلبيات الانتاج')
                                    <li><a class="slide-item" href="{{ route('entag-purchase-invoice') }}">طلبية أنتاج</a></li>
                                @endcan
                               
                                @can('قائمة صرف الخام')
                                    <li><a class="slide-item" href="{{ route('sarf-kham-invoice') }}">صرف خام</a></li>
                                @endcan
                            
                                @can('قائمة مصروفات الانتاج')
                                    <li><a class="slide-item" href="{{ route('expense-for-entage') }}">مصروفات مالية للإنتاج</a></li>
                                @endcan
                                @can('اعتماد طلبية انتاج')
                                    <li><a class="slide-item" href="{{ route('eatmad-talab') }}">إعتماد طلبية</a></li>
                                @endcan
                                @canany(['تقارير الانتاج', 'تقرير تكلفة الانتاج'])
                                    <li><a class="slide-item" href="{{ route('entag-purchase-report') }}">تقارير الإنتاج</a></li>
                                @endcanany
                            </ul>
                        </li>
                    @endcanany



                @canany(['قائمة المخازن', 'التحويل بين المخازن', 'الارصدة الافتتاحية للمنتجات'])
                    <li class="slide">
                        <a class="side-menu__item" data-toggle="slide" href="#"><svg
                                xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24"
                                width="24" height="24" fill="currentColor">
                                <path
                                    d="M3 3h18v2H3V3zm0 4h6v6H3V7zm2 2v2h2V9H5zm8-2h8v6h-8V7zm2 2v2h4V9h-4zM3 15h6v6H3v-6zm2 2v2h2v-2H5zm8-2h8v6h-8v-6zm2 2v2h4v-2h-4z" />
                            </svg>
                            <span class="side-menu__label">ادارة المخازن والمخزون</span><i
                                class="angle fe fe-chevron-down"></i></a>
                        <ul class="slide-menu">
                            @can('قائمة المخازن')
                                <li><a class="slide-item" href="{{ route('stock.index') }}">قائمة المخازن</a></li>
                            @endcan
                            @can('التحويل بين المخازن')
                                <li><a class="slide-item" href="{{ route('stock-transform-index') }}">التحويل بين
                                        المخازن</a></li>
                                        
                                {{-- <li><a class="slide-item" href="{{ route('permission-withdraw-stock') }}">
                                    إذن صرف من المخزن
                                    </a></li>         --}}
                            @endcan
                            @can('الارصدة الافتتاحية للمنتجات')
                                <li><a class="slide-item" href="{{ route('product.opening') }}">الارصدة الافتتاحية
                                        للمنتجات</a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcanany
                @canany(['قائمة الموردين', 'قائمة العملاء', 'قائمة المناديب', 'قائمة المناطق', 'قائمة انواع العملاء'])
                    <li class="slide">
                        <a class="side-menu__item" data-toggle="slide" href="{{ url('/' . ($page = '#')) }}"><svg
                                xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24">
                                <path
                                    d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-3.31 0-6 2.69-6 6v2h12v-2c0-3.31-2.69-6-6-6zm-6 4v1h12v-1c0-2.21-1.79-4-4-4s-4 1.79-4 4z" />
                            </svg>
                            <span class="side-menu__label">الموردين-العملاء-المناديب</span><i
                                class="angle fe fe-chevron-down"></i></a>
                        <ul class="slide-menu">
                            @can('قائمة الموردين')
                                <li><a class="slide-item" href="{{ route('supplier.index') }}">قائمة الموردين </a>
                                </li>
                            @endcan
                            @can('قائمة العملاء')
                                <li><a class="slide-item" href="{{ route('customer.index') }}">قائمة العملاء </a>
                                </li>
                            @endcan
                            @can('قائمة المناطق')
                                <li><a class="slide-item" href="{{ route('area.index') }}">المناطق </a>
                                </li>
                            @endcan
                            @can('قائمة انواع العملاء')
                                <li><a class="slide-item" href="{{ route('customer-type.index') }}">انواع العملاء </a>
                                </li>
                            @endcan
                            @can('قائمة المناديب')
                                <li><a class="slide-item" href="{{ route('representative.index') }}">قائمة المناديب </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcanany
                @canany([
                    'فاتورة المبيعات',
                    'فاتورة المشتريات',
                    'فاتورة مردودات مبيعات',
                    'فاتورة مردودات مشتريات',
                    'فاتورة
                    مبدئية',
                    ])
                    <li class="side-item side-item-category" style="font-weight: bold;"> ادارة الفواتير </li>
                @endcanany
                @canany([
                    'فاتورة المبيعات',
                    'فاتورة المشتريات',
                    'فاتورة مردودات مبيعات',
                    'فاتورة مردودات مشتريات',
                    'فاتورة
                    مبدئية',
                    ])
                    <li class="slide">
                        <a class="side-menu__item" data-toggle="slide" href="{{ url('/' . ($page = '#')) }}"><svg
                                xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24">
                                <path
                                    d="M6 2c-.55 0-1 .45-1 1v18c0 .55.45 1 1 1h12c.55 0 1-.45 1-1V3c0-.55-.45-1-1-1H6zM7 4h10v16H7V4zm2 2h6v2H9V6zm0 4h6v2H9v-2zm0 4h6v2H9v-2z" />
                            </svg>
                            <span class="side-menu__label"> الفواتير</span><i class="angle fe fe-chevron-down"></i></a>
                        <ul class="slide-menu">
                            @can('فاتورة المبيعات')
                                <li><a class="slide-item" href="{{ route('sale_invoice.index') }}"> مبيعات</a></li>
                            @endcan
                            @can('فاتورة المشتريات')
                                <li><a class="slide-item" href="{{ route('purchase_invoice.index') }}"> مشتريات </a></li>
                            @endcan
                            @can('فاتورة مردودات مبيعات')
                                <li><a class="slide-item" href="{{ route('sale_invoice_return.index') }}"> مردودات المبيعات
                                    </a></li>
                            @endcan
                            @can('فاتورة مردودات مشتريات')
                                <li><a class="slide-item" href="{{ route('purchase_invoice_return.index') }}"> مردودات
                                        المشتريات </a></li>
                            @endcan
                            @can('فاتورة مبدئية')
                                <li><a class="slide-item" href="{{ route('preliminaryInvoice.index') }}"> فاتورة مبدئية </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcanany
                @php
                    $reportPermissions = collect(config('reports_menu'))->pluck('items')->flatten(1)->pluck('can')->unique()->all();
                @endphp
                @if (auth()->user()->canAny($reportPermissions))
                    <li class="slide">
                        <a class="side-menu__item" href="{{ route('reports.index') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24"
                                width="24" height="24" fill="currentColor">
                                <path d="M3 17h2v-6H3v6zm4 0h2V7H7v10zm4 0h2v-4h-2v4zm4 0h2V4h-2v13zm4 0h2v-8h-2v8z" />
                            </svg>
                            <span class="side-menu__label">التقارير</span>
                        </a>
                    </li>
                @endif




                @canany([
                    'الايردادات',
                    'قيود مالية اخرى',
                    'المصروفات',
                    'القيود المركبة',
                    'قائمة القيود',
                    'تقرير كشف حساب',
                    'تقرير دفتر اليومية',
                    'تقرير القيود',
                    'الدفاتر المحاسبية',
                    'ميزان المراجعة',
                    'المستوى الاول',
                    'المستوى الثاني',
                    'المستوى
                    الثالث',
                    'المستوى الرابع',
                    'ادارة الارصدة الافتتاحية',
                    ])
                    <li class="side-item side-item-category" style="font-weight: bold;"> الشجرة المحاسبية </li>

                @endcanany
                @canany(['الايردادات', 'قيود مالية اخرى', 'المصروفات', 'القيود المركبة', 'قائمة القيود'])

                    <li class="slide">
                        <a class="side-menu__item" data-toggle="slide" href="{{ url('/' . ($page = '#')) }}"><svg
                                xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24">
                                <path
                                    d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm-1-13h2v6h-2zm0 8h2v2h-2z" />
                            </svg>
                            <span class="side-menu__label">إدارة المالية</span><i
                                class="angle fe fe-chevron-down"></i></a>
                        <ul class="slide-menu">
                            @can('الايردادات')
                                <li><a class="slide-item" href="{{ route('revenue.index') }}"> الايردادات</a></li>
                            @endcan
                            @can('المصروفات')
                                <li><a class="slide-item" href="{{ route('expense.index') }}"> المصروفات</a></li>
                            @endcan
                            @can('قيود مالية اخرى')
                                <li><a class="slide-item" href="{{ route('daily.create') }}">قيود مالية اخرى</a></li>
                            @endcan
                            @can('القيود المركبة')
                                <li><a class="slide-item" href="{{ route('compound.create') }}">القيود المركبة </a></li>
                            @endcan
                            @can('قائمة القيود')
                                <li><a class="slide-item" href="{{ route('daily.index') }}"> قائمة القيود </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcanany

                @canany(['المستوى الاول', 'المستوى الثاني', 'المستوى الثالث', 'المستوى الرابع', 'ادارة الارصدة
                    الافتتاحية'])
                    <li class="slide">
                        <a class="side-menu__item" data-toggle="slide" href="{{ url('/' . ($page = '#')) }}"><svg
                                xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24">
                                <path
                                    d="M3 13h8V3H3v10zm2-8h4v6H5V5zm8 16h8V11h-8v10zm2-8h4v6h-4v-6zM13 3v6h8V3h-8zm6 4h-4V5h4v2zM3 21h8v-6H3v6zm2-4h4v2H5v-2z" />
                            </svg>

                            <span class="side-menu__label">الدليل المحاسبي(فتح الحسابات)</span><i
                                class="angle fe fe-chevron-down"></i></a>
                        <ul class="slide-menu">
                            @can('المستوى الاول')
                                <li><a class="slide-item" href="{{ route('tree1.index') }}">المستوى الاول </a></li>
                            @endcan
                            @can('المستوى الثاني')
                                <li><a class="slide-item" href="{{ route('tree2.index') }}">المستوى الثاني </a></li>
                            @endcan
                            @can('المستوى الثالث')
                                <li><a class="slide-item" href="{{ route('tree3.index') }}">المستوى الثالث </a></li>
                            @endcan
                            @can('المستوى الرابع')
                                <li><a class="slide-item" href="{{ route('tree4.index') }}">المستوى الرابع </a></li>
                            @endcan
                            @can('ادارة الارصدة الافتتاحية')
                                <li><a class="slide-item" href="{{ route('opening.index') }}"> إدارة الأرصدة
                                        الأفتتاحية
                                    </a></li>
                            @endcan
                        </ul>
                    </li>
                @endcanany
                @canany(['قائمة المستخدمين', 'المستخدمين المؤرشفين', 'صلاحيات المستخدمين'])
                    <li class="slide">
                        <a class="side-menu__item" data-toggle="slide" href="{{ url('/' . ($page = '#')) }}"><svg
                                xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24">
                                <path d="M0 0h24v24H0V0z" fill="none" />
                                <path d="M15 11V4H4v8.17l.59-.58.58-.59H6z" opacity=".3" />
                                <path
                                    d="M21 6h-2v9H6v2c0 .55.45 1 1 1h11l4 4V7c0-.55-.45-1-1-1zm-5 7c.55 0 1-.45 1-1V3c0-.55-.45-1-1-1H3c-.55 0-1 .45-1 1v14l4-4h10zM4.59 11.59l-.59.58V4h11v7H5.17l-.58.59z" />
                            </svg><span class="side-menu__label">المستخدمين والصلاحيات</span><i
                                class="angle fe fe-chevron-down"></i></a>
                        <ul class="slide-menu">
                            @can('قائمة المستخدمين')
                                <li><a class="slide-item" href="{{ route('user.index') }}">قائمة المستخدمين</a></li>
                            @endcan
                            @can('المستخدمين المؤرشفين')
                                <li><a class="slide-item" href="{{ route('user.trashed_users') }}"> المستخدمين المؤرشفين</a>
                                </li>
                            @endcan
                            @can('صلاحيات المستخدمين')
                                <li><a class="slide-item" href="{{ route('role.index') }}">صلاحيات المستخدمين </a></li>
                            @endcan
                        </ul>
                    </li>
                @endcanany

                @can('اعدادات النظام')
                    <li class="side-item side-item-category">الإعدادات</li>
                @endcan
                @can('اعدادات النظام')
                    <li class="slide">
                        <a class="side-menu__item" data-toggle="slide" href="{{ url('/' . ($page = '#')) }}"><svg
                                xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" viewBox="0 0 24 24">
                                <path d="M0 0h24v24H0V0z" fill="none" />
                                <path d="M5 5h15v3H5zm12 5h3v9h-3zm-7 0h5v9h-5zm-5 0h3v9H5z" opacity=".3" />
                                <path
                                    d="M20 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h15c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM8 19H5v-9h3v9zm7 0h-5v-9h5v9zm5 0h-3v-9h3v9zm0-11H5V5h15v3z" />
                            </svg><span class="side-menu__label"> إعدادات النظام </span><i
                                class="angle fe fe-chevron-down"></i></a>
                        <ul class="slide-menu">
                            @can('اعدادات النظام')
                                <li><a class="slide-item" href="{{ route('setting.index') }}">الإعدادات العامة </a></li>
                            @endcan
                        </ul>
                    </li>
                @endcan
            @endif
        </ul>
    </div>
</aside>
<!-- main-sidebar -->
