@extends('layouts.app')

@section('title', 'دليل الحسابات')

@section('css')
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h4 class="content-title mb-0 my-auto"> أنشطة الحسابات </h4><span
                    class="text-muted mt-1 tx-13 mr-2 mb-0">/ دليل الحسابات</span>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <style>
        :root {
            --chart-primary: #0162e8;
            --chart-primary-text: #ffffff;
            --chart-bg: #ecf0fa;
            --chart-card: #ffffff;
            --chart-border: #deebfd;
            --chart-muted: #667085;
            --chart-selected-bg: var(--chart-primary);
            --chart-selected-text: var(--chart-primary-text);
            --chart-hover: #f8faff;
        }

        .chart-page {
            background: var(--chart-bg);
            border-radius: 5px;
            padding: 1rem;
        }

        .chart-row {
            align-items: stretch;
        }

        .chart-sidebar-col,
        .chart-main-col {
            display: flex;
        }

        .chart-sidebar-card,
        .chart-main-card {
            width: 100%;
            margin-bottom: 0;
            overflow: hidden;
        }

        .chart-main-card {
            display: flex;
            flex-direction: column;
        }

        .chart-sidebar-card {
            display: flex;
            flex-direction: column;
            height: 100%;
            max-height: calc(100vh - 100px);
        }

        .chart-sidebar-card > .card-header,
        .chart-main-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            height: 60px;
            min-height: 60px;
            padding: 0 1.25rem;
            margin: 0;
            background: var(--chart-card);
            border-bottom: 1px solid var(--chart-border);
        }

        .chart-sidebar-card > .card-header h5,
        .chart-main-header h4 {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: inherit;
        }

        .chart-sidebar-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
        }

        .chart-sidebar-level1,
        .chart-sidebar-level2 {
            display: flex;
            flex-direction: column;
            gap: 2px;
            padding: .5rem;
        }

        .chart-sidebar-divider {
            height: 1px;
            margin: .15rem .75rem;
            background: var(--chart-border);
        }

        .chart-sidebar-root {
            position: relative;
        }

        .chart-sidebar-node {
            display: flex;
            align-items: center;
            gap: .5rem;
            width: 100%;
            height: 38px;
            padding: 0 .6rem;
            border: 0;
            border-radius: 4px;
            background: var(--chart-card);
            color: inherit;
            text-align: right;
            line-height: 1.4;
        }

        .chart-sidebar-root-btn {
            background: var(--chart-bg);
            font-weight: 700;
        }

        .chart-sidebar-leaf {
            font-weight: 500;
        }

        .chart-sidebar-node:hover {
            background: var(--chart-hover);
        }

        .chart-sidebar-node.active,
        .chart-sidebar-node.active:hover {
            background: var(--chart-selected-bg);
            color: var(--chart-selected-text);
        }

        .chart-sidebar-node.active .chart-sidebar-code,
        .chart-sidebar-node.active .chart-sidebar-badge {
            color: var(--chart-selected-text);
            border-color: var(--chart-selected-text);
        }

        .chart-sidebar-code {
            flex: 0 0 3.75rem;
            direction: ltr;
            font-size: .76rem;
            font-weight: 700;
            color: var(--chart-muted);
        }

        .chart-sidebar-name {
            flex: 1 1 auto;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .chart-sidebar-badge {
            flex: 0 0 2.25rem;
            padding: .05rem 0;
            border: 1px solid var(--chart-border);
            border-radius: 999px;
            background: transparent;
            color: var(--chart-muted);
            font-size: .68rem;
            font-weight: 700;
            text-align: center;
            transition: opacity .15s ease;
        }

        .chart-sidebar-root:hover .chart-sidebar-badge {
            opacity: 0;
        }

        .chart-sidebar-actions {
            position: absolute;
            left: .5rem;
            top: 50%;
            display: flex;
            align-items: center;
            gap: .1rem;
            opacity: 0;
            pointer-events: none;
            transform: translateY(-50%);
            transition: opacity .15s ease;
        }

        .chart-sidebar-root:hover .chart-sidebar-actions {
            opacity: 1;
            pointer-events: auto;
        }

        .chart-sidebar-edit,
        .chart-sidebar-delete {
            padding: .25rem .4rem;
            border: 0;
            border-radius: 4px;
            background: transparent;
            color: var(--chart-muted);
        }

        .chart-sidebar-edit:hover,
        .chart-sidebar-delete:hover {
            background: var(--chart-hover);
            color: var(--chart-primary);
        }

        .chart-sidebar-add-root {
            border-top: 1px solid var(--chart-border);
            padding: .75rem;
        }

        .chart-main-header {
            flex: 0 0 auto;
        }

        .chart-main-header > div {
            min-width: 0;
        }

        .chart-main-header h4 {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .chart-breadcrumb {
            display: flex;
            align-items: center;
            gap: .25rem;
            margin-bottom: .1rem;
            overflow: hidden;
            font-size: .72rem;
            line-height: 1.2;
            white-space: nowrap;
        }

        .chart-breadcrumb button {
            padding: 0;
            border: 0;
            background: transparent;
            color: var(--chart-muted);
            font-size: .72rem;
        }

        .chart-breadcrumb button:hover {
            color: var(--chart-primary);
            text-decoration: underline;
        }

        .chart-breadcrumb .chart-breadcrumb-sep {
            color: var(--chart-muted);
        }

        .chart-breadcrumb .chart-breadcrumb-current {
            overflow: hidden;
            color: inherit;
            font-weight: 700;
            text-overflow: ellipsis;
        }

        .chart-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .75rem;
            padding: .75rem 1.25rem;
            background: var(--chart-card);
            border-bottom: 1px solid var(--chart-border);
        }

        .chart-toolbar-search {
            position: relative;
            flex: 1 1 240px;
            min-width: 200px;
        }

        .chart-toolbar-search i {
            position: absolute;
            right: .75rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--chart-muted);
        }

        .chart-toolbar-search input {
            padding-right: 2.1rem;
            border-color: var(--chart-border);
            background: var(--chart-card);
        }

        .chart-inactive-toggle {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            margin: 0;
            font-size: .82rem;
            color: var(--chart-muted);
            white-space: nowrap;
        }

        .chart-toolbar-stats {
            display: flex;
            flex-wrap: wrap;
            gap: .9rem;
            font-size: .8rem;
            color: var(--chart-muted);
            white-space: nowrap;
        }

        .chart-toolbar-stats strong {
            color: inherit;
        }

        .chart-table {
            width: 100%;
            margin-bottom: 0;
            table-layout: fixed;
        }

        .chart-table thead th,
        .chart-table tbody td {
            padding: 9px 1.25rem;
            vertical-align: middle;
            border-color: var(--chart-border);
        }

        .chart-table thead th {
            background: var(--chart-hover);
            color: var(--chart-muted);
            border-top: 0;
            border-bottom: 1px solid var(--chart-border);
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .3px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .chart-table th:nth-child(1),
        .chart-table td:nth-child(1) {
            width: 7rem;
            text-align: right;
        }

        .chart-table th:nth-child(2),
        .chart-table td:nth-child(2) {
            text-align: right;
        }

        .chart-table th:nth-child(3),
        .chart-table td:nth-child(3) {
            width: 8rem;
            text-align: right;
        }

        .chart-table th:nth-child(4),
        .chart-table td:nth-child(4) {
            width: 11rem;
            text-align: right;
        }

        .chart-table th:nth-child(5),
        .chart-table td:nth-child(5) {
            width: 9rem;
            text-align: left;
        }

        .chart-table th:nth-child(6),
        .chart-table td:nth-child(6) {
            width: 8rem;
            text-align: center;
        }

        .chart-contact-col {
            color: var(--chart-muted);
        }

        .chart-row.chart-folder {
            cursor: pointer;
        }

        .chart-row.chart-folder:hover {
            background: var(--chart-hover);
        }

        .chart-row-inactive {
            color: var(--chart-muted);
        }

        .chart-row-inactive .chart-row-name {
            text-decoration: line-through;
        }

        .chart-code {
            direction: ltr;
            color: var(--chart-muted);
            font-size: .8rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .chart-folder-icon {
            color: var(--chart-primary);
            margin-left: .4rem;
        }

        .chart-row-name {
            font-weight: 600;
        }

        .chart-system-pill {
            display: inline-block;
            margin-right: .4rem;
            padding: .05rem .4rem;
            border: 1px solid var(--chart-border);
            border-radius: 999px;
            background: var(--chart-hover);
            color: var(--chart-muted);
            font-size: .66rem;
            font-weight: 700;
            vertical-align: middle;
        }

        .chart-child-badge {
            display: inline-block;
            margin-right: .4rem;
            color: var(--chart-muted);
            font-size: .7rem;
        }

        .chart-balance {
            direction: ltr;
            font-variant-numeric: tabular-nums;
            font-weight: 700;
            white-space: nowrap;
        }

        .chart-actions {
            white-space: nowrap;
            text-align: center;
        }

        .chart-actions .btn {
            padding: .2rem .45rem;
            margin: 0 .1rem;
        }

        .chart-empty {
            padding: 3rem 1rem;
            text-align: center;
            color: var(--chart-muted);
        }

        .chart-empty i {
            display: block;
            margin-bottom: .75rem;
            font-size: 2.2rem;
            color: var(--chart-muted);
            opacity: .5;
        }

        .chart-load-more-wrap {
            padding: 1rem;
            text-align: center;
            border-top: 1px solid var(--chart-border);
            background: var(--chart-card);
        }

        .chart-form-note {
            border-radius: .4rem;
            font-size: .82rem;
        }

        @media (min-width: 992px) {
            .chart-sidebar-card {
                position: sticky;
                top: 84px;
            }
        }

        @media (max-width: 991.98px) {
            .chart-page {
                padding: .5rem;
            }

            .chart-sidebar-card {
                position: static;
                height: auto;
                max-height: none;
            }

            .chart-sidebar-body {
                overflow: visible;
            }
        }
    </style>
    <div class="chart-page">
        <div class="row chart-row">
            <aside class="col-lg-3 chart-sidebar-col mb-3 mb-lg-0">
                <div class="card chart-sidebar-card">
                    <div class="card-header">
                        <h5 class="mb-0">دليل شجرة الحسابات</h5>
                    </div>
                    <div id="chartSidebarBody" class="chart-sidebar-body">
                        <div class="d-lg-none p-3 border-bottom">
                            <label for="chartMobileSelect" class="mb-1 text-muted tx-12">اختر الحساب</label>
                            <select id="chartMobileSelect" class="form-control">
                                @foreach ($sidebar as $root)
                                    <option value="1:{{ $root['id'] }}">{{ $root['code'] }} — {{ $root['name'] }}
                                    </option>
                                @endforeach
                                @foreach ($level2 as $child)
                                    <option value="2:{{ $child['id'] }}">&nbsp;&nbsp;{{ $child['code'] }} —
                                        {{ $child['name'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="d-none d-lg-block">
                            <div class="chart-sidebar-level1">
                                @foreach ($sidebar as $root)
                                    <div class="chart-sidebar-root">
                                        <button type="button" class="chart-sidebar-node chart-sidebar-root-btn"
                                            data-level="1" data-id="{{ $root['id'] }}" data-code="{{ $root['code'] }}"
                                            data-name="{{ $root['name'] }}">
                                            <span class="chart-sidebar-code">{{ $root['code'] }}</span>
                                            <span class="chart-sidebar-name">{{ $root['name'] }}</span>
                                            <span class="chart-sidebar-badge">{{ $root['children_count'] }}</span>
                                        </button>
                                        <div class="chart-sidebar-actions">
                                            @if ($permissions['edit'])
                                                <button type="button" class="chart-sidebar-edit" title="تعديل الحساب"
                                                    data-level="1" data-id="{{ $root['id'] }}"
                                                    data-code="{{ $root['code'] }}" data-name="{{ $root['name'] }}">
                                                    <i class="fa fa-pencil-alt"></i>
                                                </button>
                                            @endif
                                            @if ($permissions['delete'] && $root['code'] > 5 && $root['children_count'] === 0)
                                                <button type="button" class="chart-sidebar-delete" title="حذف الحساب"
                                                    data-level="1" data-id="{{ $root['id'] }}"
                                                    data-code="{{ $root['code'] }}" data-name="{{ $root['name'] }}">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="chart-sidebar-divider"></div>

                            <div class="chart-sidebar-level2">
                                @foreach ($level2 as $child)
                                    <button type="button" class="chart-sidebar-node chart-sidebar-leaf"
                                        data-level="2" data-id="{{ $child['id'] }}"
                                        data-parent-id="{{ $child['parent_id'] }}" data-code="{{ $child['code'] }}"
                                        data-name="{{ $child['name'] }}">
                                        <span class="chart-sidebar-code">{{ $child['code'] }}</span>
                                        <span class="chart-sidebar-name">{{ $child['name'] }}</span>
                                        <span class="chart-sidebar-badge">{{ $child['children_count'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @if ($permissions['add'])
                        <div class="chart-sidebar-add-root">
                            <button type="button" class="btn btn-outline-primary btn-sm btn-block" id="chartAddRoot">
                                <i class="fa fa-plus"></i> إضافة حساب رئيسي
                            </button>
                        </div>
                    @endif
                </div>
            </aside>

            <main class="col-lg-9 chart-main-col">
                <div class="card chart-main-card">
                    <div class="chart-main-header">
                        <div class="flex-grow-1">
                            <nav id="chartPanelBreadcrumb" class="chart-breadcrumb"></nav>
                            <h4 id="chartPanelTitle" class="mb-0">دليل الحسابات</h4>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm d-none" id="chartPanelAdd">
                            <i class="fa fa-plus"></i> إضافة حساب فرعي
                        </button>
                    </div>

                    <div class="chart-toolbar">
                        <div class="chart-toolbar-search">
                            <i class="fa fa-search"></i>
                            <input type="text" class="form-control form-control-sm" id="chartPanelSearch"
                                placeholder="ابحث بالاسم أو الكود..." autocomplete="off">
                        </div>
                        <label class="chart-inactive-toggle">
                            <input type="checkbox" id="chartInactiveToggle"> عرض الموقوفة
                        </label>
                        <div class="chart-toolbar-stats">
                            <span>الحسابات: <strong id="chartTotalCount">0</strong></span>
                            <span>إجمالي الرصيد: <strong id="chartTotalBalance">0.00</strong></span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table chart-table text-md-nowrap">
                            <thead>
                                <tr>
                                    <th>الكود</th>
                                    <th>اسم الحساب</th>
                                    <th class="chart-contact-col chart-phone-col" style="display: none;">الهاتف</th>
                                    <th class="chart-contact-col chart-address-col" style="display: none;">العنوان</th>
                                    <th class="chart-balance">الرصيد</th>
                                    <th class="chart-actions">العمليات</th>
                                </tr>
                            </thead>
                            <tbody id="chartRows"></tbody>
                        </table>
                    </div>

                    <div id="chartEmpty" class="chart-empty d-none">
                        <i class="fa fa-folder-open"></i>
                        <div class="mb-2">لا توجد حسابات في هذا المستوى بعد.</div>
                        <button type="button" class="btn btn-primary btn-sm d-none" id="chartEmptyAdd">
                            <i class="fa fa-plus"></i> إضافة أول حساب
                        </button>
                    </div>

                    <div id="chartLoadMoreWrap" class="chart-load-more-wrap d-none">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="chartLoadMore">
                            تحميل المزيد
                        </button>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <div class="modal fade" id="chartModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form id="chartForm" autocomplete="off">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="chartModalTitle">بيانات الحساب</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="إغلاق">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="chartFormLevel">
                        <input type="hidden" id="chartFormParent">
                        <input type="hidden" id="chartFormId">

                        <div id="chartFormNote" class="alert alert-warning chart-form-note d-none"></div>

                        <div class="form-group">
                            <label>الكود</label>
                            <input type="text" class="form-control" id="chartFormCode" readonly
                                placeholder="يتم إنشاؤه تلقائياً">
                        </div>

                        <div class="form-group mb-1">
                            <label for="chartFormName">اسم الحساب <span class="tx-danger">*</span></label>
                            <input type="text" class="form-control" id="chartFormName" name="name" maxlength="255">
                            <div class="tx-danger tx-12 mt-1" id="chartFormNameError"></div>
                        </div>

                        <div class="form-group mt-2 d-none" id="chartFormStatusWrap">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="chartFormStatus">
                                <label class="custom-control-label" for="chartFormStatus"
                                    id="chartFormStatusLabel">نشط</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary btn-sm" id="chartFormSave">حفظ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/notify/js/notifIt.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifit-custom.js') }}"></script>
    <script>
        $(function() {
            const CSRF = @json(csrf_token());
            const INDEX_URL = @json(route('chart.index'));
            const CHILDREN_URL = @json(route('chart.children'));
            const NEXT_CODE_URL = @json(route('chart.nextCode'));
            const STORE_URL = @json(route('chart.store'));
            const BASE_URL = @json(url('admin/chart'));
            const LEVELS = @json($levels);
            const MSG = @json(config('chart_of_accounts.messages'));
            const INITIAL = @json($initial);

            const state = {
                level: null,
                id: null,
                childLevel: null,
                offset: 0,
                total: 0,
                pageBalance: 0,
                hasMore: false,
                loading: false,
                request: null,
                query: '',
                inactive: false
            };

            const tbody = $('#chartRows');
            const emptyBox = $('#chartEmpty');
            const loadMoreWrap = $('#chartLoadMoreWrap');
            const loadMoreButton = $('#chartLoadMore');
            const panelAdd = $('#chartPanelAdd');
            const emptyAdd = $('#chartEmptyAdd');
            const modal = $('#chartModal');
            const form = $('#chartForm');
            const nameInput = $('#chartFormName');
            const nameError = $('#chartFormNameError');
            const codeInput = $('#chartFormCode');

            function numberFormat(value) {
                const number = Number(value) || 0;

                return number.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function textOrDash(value) {
                return value === null || value === undefined || value === '' ? '—' : value;
            }

            function notifySuccess(message) {
                if (typeof notif === 'function') {
                    notif({
                        msg: message,
                        type: 'success'
                    });
                }
            }

            function notifyError(message) {
                if (typeof notif === 'function') {
                    notif({
                        msg: message,
                        type: 'error'
                    });
                } else {
                    alert(message);
                }
            }

            function extractError(xhr, fallback) {
                if (xhr && xhr.responseJSON) {
                    if (xhr.responseJSON.errors) {
                        const first = Object.values(xhr.responseJSON.errors)[0];

                        if (first && first.length) {
                            return first[0];
                        }
                    }

                    if (xhr.responseJSON.message) {
                        return xhr.responseJSON.message;
                    }
                }

                return fallback;
            }

            function updateUrl(level, id, push) {
                const url = new URL(window.location.href);

                url.searchParams.set('level', level);
                url.searchParams.set('id', id);

                if (push) {
                    window.history.pushState({
                        level: level,
                        id: id
                    }, '', url);
                } else {
                    window.history.replaceState({
                        level: level,
                        id: id
                    }, '', url);
                }
            }

            function highlightSidebar(level, id) {
                $('.chart-sidebar-node').removeClass('active');

                if (level === 1) {
                    $('.chart-sidebar-root-btn[data-id="' + id + '"]').addClass('active');
                } else {
                    $('.chart-sidebar-leaf[data-id="' + id + '"]').addClass('active');
                }

                const value = level + ':' + id;

                if ($('#chartMobileSelect option[value="' + value + '"]').length) {
                    $('#chartMobileSelect').val(value);
                }
            }

            function renderBreadcrumb(items) {
                const box = $('#chartPanelBreadcrumb').empty();

                items.forEach(function(item, index) {
                    if (index > 0) {
                        box.append($('<span>', {
                            class: 'chart-breadcrumb-sep',
                            text: '‹'
                        }));
                    }

                    const isLast = index === items.length - 1;
                    const hasCode = item.code !== null && item.code !== undefined && item.code !== '';
                    const label = hasCode ? item.code + ' — ' + item.name : item.name;

                    if (isLast) {
                        box.append($('<span>', {
                            class: 'chart-breadcrumb-current',
                            text: label
                        }));
                    } else {
                        box.append($('<button>', {
                            type: 'button',
                            text: label
                        }).attr('data-level', item.level).attr('data-id', item.id));
                    }
                });
            }

            function toggleContactColumns(show) {
                $('.chart-contact-col').toggle(show);
            }

            function buildActions(row) {
                const actions = $('<td>', {
                    class: 'chart-actions'
                });

                if (row.can_edit) {
                    actions.append($('<button>', {
                        type: 'button',
                        class: 'btn btn-sm btn-outline-primary chart-row-edit',
                        title: row.editable ? 'تعديل الحساب' : 'الحساب محمي'
                    }).append($('<i>', {
                        class: 'fa fa-pencil-alt'
                    })));
                }

                if (row.level === 4 && row.statement_url) {
                    actions.append($('<a>', {
                        href: row.statement_url,
                        target: '_blank',
                        rel: 'noopener',
                        class: 'btn btn-sm btn-outline-primary',
                        title: 'كشف الحساب'
                    }).append($('<i>', {
                        class: 'fa fa-file-alt'
                    })));
                }

                if (row.can_delete) {
                    actions.append($('<button>', {
                        type: 'button',
                        class: 'btn btn-sm btn-outline-danger chart-row-delete',
                        title: 'حذف الحساب'
                    }).append($('<i>', {
                        class: 'fa fa-trash'
                    })));
                }

                return actions;
            }

            function buildRow(row) {
                const tr = $('<tr>', {
                    class: 'chart-row' + (row.is_folder ? ' chart-folder' : '') +
                        (row.level === 4 && row.status === 0 ? ' chart-row-inactive' : '')
                });

                tr.attr('data-level', row.level)
                    .attr('data-id', row.id)
                    .attr('data-code', row.code)
                    .attr('data-name', row.name)
                    .data('row', row);

                tr.append($('<td>').append($('<span>', {
                    class: 'chart-code',
                    text: textOrDash(row.code)
                })));

                const nameCell = $('<td>');

                if (row.is_folder) {
                    nameCell.append($('<i>', {
                        class: 'fa fa-folder chart-folder-icon'
                    }));
                }

                nameCell.append($('<span>', {
                    class: 'chart-row-name',
                    text: row.name
                }));

                if (row.is_folder && row.children_count > 0) {
                    nameCell.append($('<span>', {
                        class: 'chart-child-badge',
                        text: '(' + row.children_count + ')'
                    }));
                }

                if (row.is_system) {
                    nameCell.append($('<span>', {
                        class: 'chart-system-pill',
                        text: 'نظام'
                    }));
                }

                if (row.level === 4) {
                    nameCell.append($('<span>', {
                        class: 'badge ' + (row.status === 1 ? 'badge-success' : 'badge-secondary'),
                        text: row.status === 1 ? 'نشط' : 'موقوف'
                    }));
                }

                tr.append(nameCell);

                tr.append($('<td>', {
                    class: 'chart-contact-col chart-phone-col',
                    style: 'display: none;',
                    text: textOrDash(row.phone)
                }));

                tr.append($('<td>', {
                    class: 'chart-contact-col chart-address-col',
                    style: 'display: none;',
                    text: textOrDash(row.address)
                }));

                tr.append($('<td>', {
                    class: 'chart-balance',
                    text: numberFormat(row.balance)
                }));

                tr.append(buildActions(row));

                return tr;
            }

            function showLoadingRow() {
                tbody.html($('<tr>').append($('<td>', {
                    colspan: 6,
                    class: 'text-center text-muted py-4',
                    text: 'جار التحميل...'
                })));
            }

            function updateSummary() {
                $('#chartTotalCount').text(state.total);
                $('#chartTotalBalance').text(numberFormat(state.pageBalance));
            }

            function renderPanel(payload, append) {
                if (!append) {
                    tbody.empty();

                    state.childLevel = payload.child_level;
                    state.offset = 0;
                    state.total = payload.total;
                    state.pageBalance = 0;
                }

                state.pageBalance += Number(payload.page_balance) || 0;
                state.offset = payload.next_offset;
                state.hasMore = payload.has_more;
                state.total = payload.total;

                (payload.rows || []).forEach(function(row) {
                    tbody.append(buildRow(row));
                });

                toggleContactColumns(!!payload.show_contact);

                renderBreadcrumb(payload.breadcrumb || []);

                const account = payload.account;

                const accountLabel = account.code !== null && account.code !== undefined && account.code !== '' ?
                    account.code + ' — ' + account.name : account.name;
                $('#chartPanelTitle').text(accountLabel);

                const canAdd = !!account.can_add && payload.child_level <= 4;

                panelAdd.toggleClass('d-none', !canAdd).prop('disabled', false).data('level', payload
                    .child_level).data('parent', account.id);

                emptyBox.toggleClass('d-none', state.total !== 0);
                emptyAdd.toggleClass('d-none', !canAdd).data('level', payload.child_level).data('parent',
                    account.id);

                loadMoreWrap.toggleClass('d-none', !state.hasMore);

                updateSummary();
                highlightSidebar(state.level, state.id);
            }

            function loadPanel(level, id, options) {
                options = options || {};

                if (state.request) {
                    state.request.abort();
                    state.request = null;
                }

                state.level = Number(level);
                state.id = Number(id);
                state.query = '';
                state.inactive = $('#chartInactiveToggle').is(':checked');
                $('#chartPanelSearch').val('');

                if (options.push) {
                    updateUrl(state.level, state.id, true);
                }

                showLoadingRow();
                emptyBox.addClass('d-none');
                loadMoreWrap.addClass('d-none');
                panelAdd.addClass('d-none');

                state.request = $.ajax({
                    url: CHILDREN_URL,
                    method: 'GET',
                    data: {
                        level: state.level,
                        id: state.id,
                        inactive: state.inactive ? 1 : 0
                    }
                }).then(function(payload) {
                    state.request = null;
                    renderPanel(payload, false);

                    if (!options.push) {
                        updateUrl(state.level, state.id, false);
                    }
                }, function(xhr) {
                    state.request = null;

                    if (xhr.statusText === 'abort') {
                        return;
                    }

                    tbody.empty().append($('<tr>').append($('<td>', {
                        colspan: 6,
                        class: 'text-center text-danger py-4',
                        text: extractError(xhr, 'تعذر تحميل الحسابات')
                    })));
                });
            }

            function reloadCurrentPanel() {
                if (state.level === null) {
                    return Promise.resolve();
                }

                return loadPanel(state.level, state.id, {
                    push: false
                });
            }

            function appendPage() {
                if (!state.hasMore || state.loading) {
                    return;
                }

                state.loading = true;
                loadMoreButton.prop('disabled', true).text('جار التحميل...');

                $.ajax({
                    url: CHILDREN_URL,
                    method: 'GET',
                    data: {
                        level: state.level,
                        id: state.id,
                        offset: state.offset,
                        q: state.query,
                        inactive: state.inactive ? 1 : 0
                    }
                }).then(function(payload) {
                    renderPanel(payload, true);
                }, function(xhr) {
                    notifyError(extractError(xhr, 'تعذر تحميل المزيد من الحسابات'));
                }).always(function() {
                    state.loading = false;
                    loadMoreButton.prop('disabled', false).text('تحميل المزيد');
                });
            }

            function searchPanel() {
                state.query = $('#chartPanelSearch').val().trim();
                state.inactive = $('#chartInactiveToggle').is(':checked');

                if (state.level === null) {
                    return;
                }

                if (state.request) {
                    state.request.abort();
                    state.request = null;
                }

                showLoadingRow();
                emptyBox.addClass('d-none');
                loadMoreWrap.addClass('d-none');

                state.request = $.ajax({
                    url: CHILDREN_URL,
                    method: 'GET',
                    data: {
                        level: state.level,
                        id: state.id,
                        q: state.query,
                        inactive: state.inactive ? 1 : 0
                    }
                }).then(function(payload) {
                    state.request = null;
                    renderPanel(payload, false);
                }, function(xhr) {
                    state.request = null;

                    if (xhr.statusText === 'abort') {
                        return;
                    }

                    notifyError(extractError(xhr, 'تعذر البحث في الحسابات'));
                });
            }

            function refreshSidebar() {
                return $.ajax({
                    url: INDEX_URL,
                    method: 'GET'
                }).then(function(html) {
                    const wrapper = $('<div>').html(html);
                    const fresh = wrapper.find('#chartSidebarBody');

                    if (fresh.length) {
                        $('#chartSidebarBody').html(fresh.html());
                    }

                    if (state.level !== null) {
                        highlightSidebar(state.level, state.id);
                    }
                });
            }

            let searchTimer = null;

            $('#chartPanelSearch').on('input', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(searchPanel, 350);
            });

            $('#chartInactiveToggle').on('change', searchPanel);

            $(document).on('click', '.chart-row.chart-folder', function(event) {
                if ($(event.target).closest('button, a').length) {
                    return;
                }

                const row = $(this).data('row');

                if (row) {
                    loadPanel(row.level, row.id, {
                        push: true
                    });
                }
            });

            $(document).on('click', '.chart-breadcrumb button', function() {
                loadPanel($(this).attr('data-level'), $(this).attr('data-id'), {
                    push: true
                });
            });

            $(document).on('click', '.chart-sidebar-node', function() {
                loadPanel($(this).attr('data-level'), $(this).attr('data-id'), {
                    push: true
                });
            });

            $(document).on('change', '#chartMobileSelect', function() {
                const parts = String($(this).val()).split(':');

                if (parts.length === 2) {
                    loadPanel(parts[0], parts[1], {
                        push: true
                    });
                }
            });

            $('#chartLoadMore').on('click', appendPage);

            function resetModal() {
                form[0].reset();
                form.removeData('mode');
                nameInput.removeClass('is-invalid').val('');
                nameError.text('');
                codeInput.val('');
                $('#chartFormId').val('');
                $('#chartFormParent').val('');
                $('#chartFormNote').addClass('d-none').text('');
                $('#chartFormStatusWrap').addClass('d-none');
                $('#chartFormStatus').prop('checked', true);
                $('#chartFormStatusLabel').text('نشط');
                $('#chartFormSave').show().prop('disabled', false).text('حفظ');
                nameInput.prop('readonly', false);
            }

            function openAddModal(level, parentId, parentLabel) {
                resetModal();
                form.data('mode', 'add');
                modal.data('mode', 'add');
                $('#chartModalTitle').text(level === 1 ? 'إضافة حساب رئيسي' : 'إضافة حساب فرعي');
                $('#chartFormLevel').val(level);
                $('#chartFormParent').val(parentId || '');
                $('#chartFormStatusWrap').toggleClass('d-none', Number(level) !== 4);

                if (parentLabel) {
                    $('#chartFormNote').removeClass('d-none alert-warning').addClass('alert-light')
                        .text('سيتم إضافة الحساب تحت: ' + parentLabel);
                }

                codeInput.val('').attr('placeholder', 'جار إنشاء الكود...');

                modal.modal('show');

                $.getJSON(NEXT_CODE_URL, {
                    level: level,
                    parent_id: parentId || ''
                }).done(function(response) {
                    codeInput.val(response.code);
                }).fail(function(xhr) {
                    codeInput.val('').attr('placeholder', 'يتم إنشاؤه تلقائياً');
                    notifyError(extractError(xhr, 'تعذر إنشاء كود الحساب'));
                });

                setTimeout(function() {
                    nameInput.trigger('focus');
                }, 300);
            }

            function openEditModal(data) {
                resetModal();
                form.data('mode', 'edit');
                modal.data('mode', 'edit');
                $('#chartModalTitle').text('تعديل الحساب');
                $('#chartFormLevel').val(data.level);
                $('#chartFormId').val(data.id);
                codeInput.val(data.code);
                nameInput.val(data.name);
                nameError.text('');

                const editable = data.editable === undefined ? true : !!data.editable;

                if (!editable) {
                    nameInput.prop('readonly', true);
                    $('#chartFormSave').hide();
                    $('#chartFormNote').removeClass('d-none alert-light').addClass('alert-warning')
                        .text('هذا الحساب محمي؛ يمكن عرض بياناته فقط.');
                }

                if (Number(data.level) === 4) {
                    $('#chartFormStatusWrap').removeClass('d-none');
                    const active = Number(data.status) === 1;
                    $('#chartFormStatus').prop('checked', active);
                    $('#chartFormStatusLabel').text(active ? 'نشط' : 'غير نشط');
                }

                modal.modal('show');

                setTimeout(function() {
                    nameInput.trigger('focus');
                }, 300);
            }

            $(document).on('click', '.chart-sidebar-edit', function(event) {
                event.stopPropagation();

                openEditModal({
                    level: Number($(this).attr('data-level')),
                    id: Number($(this).attr('data-id')),
                    code: $(this).attr('data-code'),
                    name: $(this).attr('data-name'),
                    editable: true
                });
            });

            $(document).on('click', '.chart-sidebar-delete', function(event) {
                event.stopPropagation();

                const button = $(this);
                const level = Number(button.attr('data-level'));
                const id = Number(button.attr('data-id'));
                const code = button.attr('data-code');
                const name = button.attr('data-name');

                if (!confirm('هل تريد حذف الحساب: ' + code + ' — ' + name + '؟')) {
                    return;
                }

                button.prop('disabled', true);

                $.ajax({
                    url: BASE_URL + '/' + level + '/' + id,
                    method: 'POST',
                    data: {
                        _token: CSRF,
                        _method: 'DELETE'
                    }
                }).then(function(response) {
                    notifySuccess(response.message);
                    window.location.reload();
                }, function(xhr) {
                    notifyError(extractError(xhr, 'تعذر حذف الحساب'));
                    button.prop('disabled', false);
                });
            });

            $(document).on('click', '.chart-row-edit', function(event) {
                event.stopPropagation();

                const row = $(this).closest('tr').data('row');

                if (row) {
                    openEditModal(row);
                }
            });

            $(document).on('click', '.chart-row-delete', function(event) {
                event.stopPropagation();

                const row = $(this).closest('tr').data('row');

                if (!row) {
                    return;
                }

                if (!confirm('هل تريد حذف الحساب: ' + row.code + ' — ' + row.name + '؟')) {
                    return;
                }

                $(this).prop('disabled', true);

                $.ajax({
                    url: BASE_URL + '/' + row.level + '/' + row.id,
                    method: 'POST',
                    data: {
                        _token: CSRF,
                        _method: 'DELETE'
                    }
                }).then(function(response) {
                    notifySuccess(response.message);

                    if (row.level === 1) {
                        window.location.reload();
                        return;
                    }

                    refreshSidebar();
                    reloadCurrentPanel();
                }, function(xhr) {
                    notifyError(extractError(xhr, 'تعذر حذف الحساب'));
                }).always(function() {
                    $('.chart-row-delete').prop('disabled', false);
                });
            });

            $('#chartAddRoot').on('click', function() {
                openAddModal(1, null, null);
            });

            function openAddForCurrent() {
                if (state.level === null) {
                    return;
                }

                const level = state.childLevel;
                const title = $('#chartPanelTitle').text();

                openAddModal(level, state.id, title);
            }

            $('#chartPanelAdd').on('click', openAddForCurrent);
            $('#chartEmptyAdd').on('click', openAddForCurrent);

            form.on('submit', function(event) {
                event.preventDefault();

                const mode = form.data('mode');
                const level = Number($('#chartFormLevel').val());
                const name = nameInput.val().trim();
                const saveButton = $('#chartFormSave');

                nameError.text('');
                nameInput.removeClass('is-invalid');

                if (!name) {
                    nameInput.addClass('is-invalid');
                    nameError.text(MSG.name_required);

                    return;
                }

                if (mode === 'edit' && nameInput.prop('readonly')) {
                    return;
                }

                const payload = {
                    _token: CSRF,
                    name: name
                };

                if (level === 4) {
                    payload.status = $('#chartFormStatus').is(':checked') ? 1 : 0;
                }

                let request;

                saveButton.prop('disabled', true).text('جار الحفظ...');

                if (mode === 'add') {
                    payload.level = level;

                    if (level > 1) {
                        payload.parent_id = $('#chartFormParent').val();
                    }

                    request = $.ajax({
                        url: STORE_URL,
                        method: 'POST',
                        data: payload
                    });
                } else {
                    payload._method = 'PUT';

                    request = $.ajax({
                        url: BASE_URL + '/' + level + '/' + $('#chartFormId').val(),
                        method: 'POST',
                        data: payload
                    });
                }

                request.then(function(response) {
                    notifySuccess(response.message);
                    modal.modal('hide');

                    if (mode === 'add' && level === 1) {
                        window.location.reload();
                        return;
                    }

                    refreshSidebar();
                    reloadCurrentPanel();
                }, function(xhr) {
                    const errors = xhr.responseJSON && xhr.responseJSON.errors;

                    if (errors && errors.name) {
                        nameInput.addClass('is-invalid');
                        nameError.text(errors.name[0]);
                    } else {
                        notifyError(extractError(xhr, 'تعذر حفظ البيانات'));
                    }
                }).always(function() {
                    saveButton.prop('disabled', false).text('حفظ');
                });
            });

            window.addEventListener('popstate', function() {
                const params = new URLSearchParams(window.location.search);
                const level = Number(params.get('level'));
                const id = Number(params.get('id'));

                if (level > 0 && id > 0) {
                    loadPanel(level, id, {
                        push: false
                    });
                }
            });

            if (INITIAL && INITIAL.level && INITIAL.id) {
                loadPanel(INITIAL.level, INITIAL.id, {
                    push: false
                });
            } else {
                tbody.empty().append($('<tr>').append($('<td>', {
                    colspan: 6,
                    class: 'text-center text-muted py-4',
                    text: 'لا توجد حسابات بعد. ابدأ بإضافة حساب رئيسي.'
                })));
            }
        });
    </script>
@endsection
