@extends('layouts.app')

@section('title', 'دليل الحسابات')

@section('css')
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
    <style>
        .chart-search-wrap {
            position: relative;
        }

        .chart-search-results {
            position: absolute;
            z-index: 1050;
            right: 0;
            left: 0;
            top: 100%;
            display: none;
            max-height: 320px;
            overflow-y: auto;
            background: #fff;
            border: 1px solid #e1e5ef;
            border-radius: .35rem;
            box-shadow: 0 8px 24px rgba(31, 45, 61, .12);
        }

        .chart-search-item {
            display: block;
            width: 100%;
            padding: .55rem .75rem;
            text-align: right;
            background: transparent;
            border: 0;
            border-bottom: 1px solid #f1f3f7;
        }

        .chart-search-item:last-child {
            border-bottom: 0;
        }

        .chart-search-item:hover {
            background: #f5f7fb;
        }

        .chart-search-code {
            display: inline-block;
            min-width: 90px;
            font-weight: 700;
            color: #4b5b7a;
            direction: ltr;
        }

        .chart-search-name {
            color: #2f3b52;
        }

        .chart-tree-table {
            min-width: 560px;
            margin-bottom: 0;
        }

        .chart-tree-table > tbody > tr > td {
            vertical-align: middle;
        }

        .chart-node-inner {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: .35rem;
        }

        .chart-node-inner.level-2 {
            padding-right: 1.5rem;
        }

        .chart-node-inner.level-3 {
            padding-right: 3rem;
        }

        .chart-node-inner.level-4 {
            padding-right: 4.5rem;
        }

        .chart-caret {
            width: 1.25rem;
            color: #667eea;
            line-height: 1;
        }

        .chart-caret i {
            transition: transform .15s ease;
        }

        .chart-expanded > td .chart-caret i {
            transform: rotate(-90deg);
        }

        .chart-caret-spacer {
            display: inline-block;
            width: 1.25rem;
        }

        .chart-level-badge {
            min-width: 1.5rem;
            font-size: .72rem;
        }

        .chart-code {
            min-width: 80px;
            font-weight: 700;
            color: #44506a;
            direction: ltr;
        }

        .chart-name {
            color: #2f3b52;
        }

        .chart-child-count {
            font-size: .7rem;
        }

        .chart-actions {
            white-space: nowrap;
        }

        .chart-actions .btn {
            margin: 0 .1rem;
        }

        .chart-inactive > td:not(.chart-actions) {
            opacity: .55;
        }

        .chart-highlight > td {
            background-color: #fff3cd !important;
            transition: background-color .3s ease;
        }

        .chart-children-slot > td {
            background: #fbfcfe;
        }

        .chart-children .chart-tree-table {
            margin-bottom: 0;
        }

        .chart-form-card .card-body {
            min-height: 340px;
        }

        #chartFormEmpty {
            min-height: 220px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .chart-note {
            font-size: .72rem;
        }

        @media (min-width: 992px) {
            .chart-form-card {
                position: sticky;
                top: 1rem;
            }
        }
    </style>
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
    <div class="row row-sm chart-page">
        <div class="col-lg-8 mb-3">
            <div class="card h-100">
                <div class="card-header pb-0">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                        <h5 class="content-title mb-0">دليل الحسابات</h5>
                        <div class="d-flex flex-wrap gap-2">
                            @can('اضافة نشاط')
                                <button type="button" class="btn btn-primary btn-sm" id="chartAddRoot">
                                    <i class="fa fa-plus"></i> إضافة حساب رئيسي
                                </button>
                            @endcan
                            <button type="button" class="btn btn-outline-primary btn-sm" id="chartExpandAll">
                                توسيع الكل
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="chartCollapseAll">
                                طي الكل
                            </button>
                        </div>
                    </div>
                    <div class="chart-search-wrap mb-3">
                        <input type="text" class="form-control" id="chartSearch"
                            placeholder="ابحث بالاسم أو الكود..." autocomplete="off">
                        <div class="chart-search-results" id="chartSearchResults"></div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table text-md-nowrap chart-tree-table">
                            <thead>
                                <tr>
                                    <th class="border-bottom-0">الحساب</th>
                                    <th class="border-bottom-0 text-center">العمليات</th>
                                </tr>
                            </thead>
                            <tbody id="chartTreeBody">
                                @foreach ($nodes as $node)
                                    @include('chart.partials.row', ['node' => $node])
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="card chart-form-card">
                <div class="card-header pb-0">
                    <h5 class="content-title mb-0">بيانات الحساب</h5>
                </div>
                <div class="card-body">
                    <div id="chartFormEmpty" class="text-muted">
                        اختر عقدة من الشجرة
                    </div>

                    <form id="chartForm" class="d-none" autocomplete="off">
                        @csrf
                        <input type="hidden" id="chartLevel" name="level">
                        <input type="hidden" id="chartNodeId" name="node_id">
                        <input type="hidden" id="chartParentId" name="parent_id">

                        <div class="mb-3">
                            <h5 class="mb-1" id="chartFormMode"></h5>
                            <div class="text-muted tx-13" id="chartFormLevel"></div>
                        </div>

                        <div class="form-group">
                            <label for="chartCode">الكود</label>
                            <input type="text" class="form-control" id="chartCode" readonly>
                        </div>

                        <div class="form-group">
                            <label for="chartName">اسم الحساب <span class="tx-danger">*</span></label>
                            <input type="text" class="form-control" id="chartName" name="name" maxlength="255">
                            <div class="text-danger tx-12 mt-1" id="chartNameError"></div>
                        </div>

                        <div class="form-group" id="chartStatusWrap" style="display: none;">
                            <label class="d-block mb-1">الحالة</label>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="chartStatus">
                                <label class="custom-control-label" for="chartStatus"
                                    id="chartStatusLabel">نشط</label>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">حفظ</button>
                            <button type="button" class="btn btn-secondary" id="chartCancel">إلغاء</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div id="chartChildrenTemplate" class="d-none">
        <table class="table text-md-nowrap chart-tree-table">
            <tbody></tbody>
        </table>
    </div>
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.validate.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifIt.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifit-custom.js') }}"></script>
    <script>
        $(function() {
            const CSRF = @json(csrf_token());
            const LEVELS = @json($levels);
            const CHILDREN_URL = @json(route('chart.children'));
            const SEARCH_URL = @json(route('chart.search'));
            const STORE_URL = @json(route('chart.store'));
            const BASE_URL = @json(url('admin/chart'));
            const STORAGE_KEY = 'chart-expanded-nodes';

            const form = $('#chartForm');
            const emptyState = $('#chartFormEmpty');
            const nameInput = $('#chartName');
            const nameError = $('#chartNameError');
            const statusSwitch = $('#chartStatus');
            const statusLabel = $('#chartStatusLabel');

            const validator = form.validate({
                rules: {
                    name: {
                        required: true,
                        maxlength: 255
                    }
                },
                messages: {
                    name: {
                        required: @json(config('chart_of_accounts.messages.name_required')),
                        maxlength: @json(config('chart_of_accounts.messages.name_max'))
                    }
                },
                errorPlacement: function(error, element) {
                    if (element.attr('name') === 'name') {
                        nameError.text(error.text());
                        element.addClass('is-invalid');
                    }
                },
                success: function(label, element) {
                    if (element.name === 'name') {
                        nameError.text('');
                        $(element).removeClass('is-invalid');
                    }
                }
            });

            function rowKey(level, id) {
                return level + ':' + id;
            }

            function levelOf(row) {
                return Number(row.attr('data-level'));
            }

            function idOf(row) {
                return Number(row.attr('data-id'));
            }

            function findRow(level, id) {
                return $('.chart-node[data-level="' + level + '"][data-id="' + id + '"]').first();
            }

            function childSlot(row) {
                return row.next('.chart-children-slot');
            }

            function setHasChildren(row, hasChildren) {
                row.attr('data-has-children', hasChildren ? 1 : 0);
                row.find('.chart-caret').toggleClass('d-none', !hasChildren);
            }

            function makeChildTable(html) {
                const table = $('#chartChildrenTemplate').find('table').first().clone();
                table.find('tbody').html(html);

                return table;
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

            function saveExpanded() {
                try {
                    const keys = [];

                    $('.chart-node.chart-expanded').each(function() {
                        const row = $(this);
                        keys.push(rowKey(levelOf(row), idOf(row)));
                    });

                    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(keys));
                } catch (error) {}
            }

            function readExpanded() {
                try {
                    return JSON.parse(sessionStorage.getItem(STORAGE_KEY) || '[]');
                } catch (error) {
                    return [];
                }
            }

            function loadChildren(row, offset) {
                offset = offset || 0;

                const level = levelOf(row);
                const id = idOf(row);
                const slot = childSlot(row);
                const container = slot.find('.chart-children');

                return $.ajax({
                    url: CHILDREN_URL,
                    method: 'GET',
                    data: {
                        level: level,
                        parent: id,
                        offset: offset
                    }
                }).then(function(html) {
                    if (offset === 0) {
                        container.html(makeChildTable(html));
                        container.data('loaded', true);
                    } else {
                        const tbody = container.find('table > tbody').first();
                        tbody.find('.chart-load-more-row').remove();
                        tbody.append(html);
                    }

                    slot.show();
                    row.addClass('chart-expanded').attr('aria-expanded', 'true');
                    row.find('.chart-caret').attr('aria-expanded', 'true');
                    setHasChildren(row, true);
                    saveExpanded();

                    return true;
                }, function(xhr) {
                    notifyError(extractError(xhr, 'تعذر تحميل الحسابات'));

                    return false;
                });
            }

            function expandRow(row) {
                const level = levelOf(row);

                if (level >= 4 || Number(row.attr('data-has-children')) !== 1) {
                    return Promise.resolve(false);
                }

                if (row.hasClass('chart-expanded')) {
                    return Promise.resolve(true);
                }

                const slot = childSlot(row);

                if (slot.find('.chart-children').data('loaded')) {
                    slot.show();
                    row.addClass('chart-expanded').attr('aria-expanded', 'true');
                    row.find('.chart-caret').attr('aria-expanded', 'true');
                    saveExpanded();

                    return Promise.resolve(true);
                }

                return loadChildren(row, 0);
            }

            function collapseRow(row) {
                row.removeClass('chart-expanded').attr('aria-expanded', 'false');
                row.find('.chart-caret').attr('aria-expanded', 'false');
                childSlot(row).slideUp();
                saveExpanded();
            }

            function restoreKeys(keys) {
                const sorted = keys.slice().sort(function(a, b) {
                    return parseInt(a, 10) - parseInt(b, 10);
                });

                return sorted.reduce(function(chain, key) {
                    return chain.then(function() {
                        const parts = key.split(':');
                        const row = findRow(Number(parts[0]), Number(parts[1]));

                        if (!row.length) {
                            return null;
                        }

                        return expandRow(row);
                    });
                }, Promise.resolve());
            }

            async function restoreExpanded() {
                const keys = readExpanded().filter(Boolean);

                if (!keys.length) {
                    return;
                }

                await restoreKeys(keys);
            }

            function expandedChildKeys(row) {
                const keys = [];

                childSlot(row).find('.chart-node.chart-expanded').each(function() {
                    const child = $(this);
                    keys.push(rowKey(levelOf(child), idOf(child)));
                });

                return keys;
            }

            function refreshChildren(row) {
                if (!row.length) {
                    return Promise.resolve();
                }

                setHasChildren(row, true);

                const keys = expandedChildKeys(row);

                return loadChildren(row, 0).then(function() {
                    return restoreKeys(keys);
                });
            }

            function updateChildCount(row, delta) {
                if (!row.length) {
                    return;
                }

                const badge = row.find('.chart-child-count').first();
                const value = Math.max(0, (Number(badge.text()) || 0) + delta);

                badge.text(value).toggleClass('d-none', value === 0);
                setHasChildren(row, value > 0);

                if (value === 0) {
                    collapseRow(row);
                }
            }

            function updateRowName(row, name) {
                row.attr('data-name', name);
                row.find('.chart-name-text').first().text(name);
            }

            function updateRowStatus(row, status) {
                if (!row.length) {
                    return;
                }

                row.attr('data-active', status);
                row.toggleClass('chart-inactive', status === 0);

                const button = row.find('.chart-toggle');
                button.removeClass('btn-outline-success btn-outline-secondary')
                    .addClass(status ? 'btn-outline-success' : 'btn-outline-secondary')
                    .attr('title', status ? 'تعطيل الحساب' : 'تنشيط الحساب');
                button.find('i').removeClass('fa-toggle-on fa-toggle-off')
                    .addClass(status ? 'fa-toggle-on' : 'fa-toggle-off');

                const editingId = Number($('#chartNodeId').val());
                const editingLevel = Number($('#chartLevel').val());

                if (form.data('mode') === 'edit' && editingLevel === 4 && editingId === idOf(row)) {
                    statusSwitch.prop('checked', status === 1);
                    statusLabel.text(status ? 'نشط' : 'غير نشط');
                }
            }

            function showForm() {
                emptyState.addClass('d-none');
                form.removeClass('d-none');
            }

            function resetForm() {
                form.addClass('d-none').removeData('mode');
                form[0].reset();
                validator.resetForm();
                emptyState.removeClass('d-none');
                nameInput.removeClass('is-invalid');
                nameError.text('');
                $('#chartCode').val('').attr('placeholder', '');
                $('#chartStatusWrap').hide();
                statusLabel.text('نشط');
            }

            function showAddRoot() {
                validator.resetForm();
                showForm();
                form.data('mode', 'add');
                $('#chartLevel').val(1);
                $('#chartNodeId').val('');
                $('#chartParentId').val('');
                $('#chartFormMode').text('إضافة حساب رئيسي جديد');
                $('#chartFormLevel').text(LEVELS[1].label);
                $('#chartCode').val('').attr('placeholder', 'يتم إنشاؤه تلقائياً');
                nameInput.val('').removeClass('is-invalid').trigger('focus');
                nameError.text('');
                $('#chartStatusWrap').hide();
                statusSwitch.prop('checked', false);
            }

            function showAdd(row) {
                const parentLevel = levelOf(row);

                if (parentLevel >= 4) {
                    return;
                }

                const parentId = idOf(row);
                const level = parentLevel + 1;

                validator.resetForm();
                showForm();
                form.data('mode', 'add');
                $('#chartLevel').val(level);
                $('#chartNodeId').val('');
                $('#chartParentId').val(parentId);
                $('#chartFormMode').text('إضافة تحت: ' + row.attr('data-code') + ' - ' + row.attr('data-name'));
                $('#chartFormLevel').text(LEVELS[level].label);
                $('#chartCode').val('').attr('placeholder', 'يتم إنشاؤه تلقائياً');
                nameInput.val('').removeClass('is-invalid').trigger('focus');
                nameError.text('');
                $('#chartStatusWrap').hide();
                statusSwitch.prop('checked', false);
            }

            function showEdit(row) {
                const level = levelOf(row);

                validator.resetForm();
                showForm();
                form.data('mode', 'edit');
                $('#chartLevel').val(level);
                $('#chartNodeId').val(idOf(row));
                $('#chartParentId').val('');
                $('#chartFormMode').text('تعديل: ' + row.attr('data-code') + ' - ' + row.attr('data-name'));
                $('#chartFormLevel').text(LEVELS[level].label);
                $('#chartCode').val(row.attr('data-code')).attr('placeholder', '');
                nameInput.val(row.attr('data-name')).removeClass('is-invalid').trigger('focus');
                nameError.text('');
                $('#chartStatusWrap').toggle(level === 4);

                const active = Number(row.attr('data-active')) === 1;
                statusSwitch.prop('checked', active);
                statusLabel.text(active ? 'نشط' : 'غير نشط');
            }

            $(document).on('click', '.chart-caret', function(event) {
                event.preventDefault();
                event.stopPropagation();

                const row = $(this).closest('tr.chart-node');

                if (row.hasClass('chart-expanded')) {
                    collapseRow(row);
                } else {
                    expandRow(row);
                }
            });

            $(document).on('click', '.chart-add', function() {
                showAdd($(this).closest('tr.chart-node'));
            });

            $(document).on('click', '.chart-edit', function() {
                showEdit($(this).closest('tr.chart-node'));
            });

            $(document).on('click', '.chart-load-more', function() {
                const button = $(this);
                const owner = findRow(Number(button.attr('data-level')), Number(button.attr('data-parent')));

                if (!owner.length) {
                    return;
                }

                button.prop('disabled', true).text('جار التحميل...');
                loadChildren(owner, Number(button.attr('data-offset')));
            });

            $(document).on('click', '.chart-toggle', function() {
                const row = $(this).closest('tr.chart-node');
                const button = row.find('.chart-toggle');

                button.prop('disabled', true);

                $.ajax({
                    url: BASE_URL + '/tree4/' + idOf(row) + '/toggle-status',
                    method: 'POST',
                    data: {
                        _token: CSRF
                    }
                }).then(function(response) {
                    updateRowStatus(row, Number(response.status));
                    notifySuccess(response.message);
                    button.prop('disabled', false);
                }, function(xhr) {
                    notifyError(extractError(xhr, 'تعذر تحديث حالة الحساب'));
                    button.prop('disabled', false);
                });
            });

            $(document).on('click', '.chart-delete', function() {
                const row = $(this).closest('tr.chart-node');
                const level = levelOf(row);
                const id = idOf(row);
                const parentId = Number(row.attr('data-parent-id'));
                const parentRow = level > 1 ? findRow(level - 1, parentId) : $();
                const button = row.find('.chart-delete');

                if (!confirm('هل تريد حذف هذا الحساب؟')) {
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

                    if (form.data('mode') === 'edit' && Number($('#chartNodeId').val()) === id && Number($(
                            '#chartLevel').val()) === level) {
                        resetForm();
                    }

                    if (level === 1) {
                        window.location.reload();
                        return;
                    }

                    row.next('.chart-children-slot').remove();
                    row.remove();
                    updateChildCount(parentRow, -1);
                }, function(xhr) {
                    notifyError(extractError(xhr, 'تعذر حذف الحساب'));
                    button.prop('disabled', false);
                });
            });

            $('#chartAddRoot').on('click', function() {
                showAddRoot();
            });

            $('#chartCancel').on('click', function() {
                resetForm();
            });

            $('#chartStatus').on('change', function() {
                const input = this;
                const checked = input.checked;

                if (form.data('mode') !== 'edit') {
                    return;
                }

                const level = Number($('#chartLevel').val());
                const id = Number($('#chartNodeId').val());

                if (level !== 4 || !id) {
                    return;
                }

                const row = findRow(4, id);

                $.ajax({
                    url: BASE_URL + '/tree4/' + id + '/toggle-status',
                    method: 'POST',
                    data: {
                        _token: CSRF
                    }
                }).then(function(response) {
                    updateRowStatus(row, Number(response.status));
                    notifySuccess(response.message);
                }, function(xhr) {
                    input.checked = !checked;
                    notifyError(extractError(xhr, 'تعذر تحديث حالة الحساب'));
                });
            });

            form.on('submit', function(event) {
                event.preventDefault();

                if (!form.valid()) {
                    return;
                }

                const mode = form.data('mode');
                const name = nameInput.val().trim();
                const submitButton = form.find('button[type="submit"]');

                if (!mode) {
                    return;
                }

                submitButton.prop('disabled', true).text('جار الحفظ...');

                if (mode === 'add') {
                    const level = Number($('#chartLevel').val());
                    const parentId = Number($('#chartParentId').val());
                    const parentRow = level > 1 ? findRow(level - 1, parentId) : $();
                    const data = {
                        _token: CSRF,
                        level: level,
                        name: name
                    };

                    if (level > 1) {
                        data.parent_id = parentId;
                    }

                    $.ajax({
                        url: STORE_URL,
                        method: 'POST',
                        data: data
                    }).then(function(response) {
                        notifySuccess(response.message);

                        if (level === 1) {
                            window.location.reload();
                            return;
                        }

                        updateChildCount(parentRow, 1);
                        refreshChildren(parentRow);
                        resetForm();
                    }, function(xhr) {
                        const errors = xhr.responseJSON && xhr.responseJSON.errors;

                        if (errors && errors.name) {
                            nameInput.addClass('is-invalid');
                            nameError.text(errors.name[0]);
                        } else {
                            notifyError(extractError(xhr, 'تعذر حفظ البيانات'));
                        }
                    }).always(function() {
                        submitButton.prop('disabled', false).text('حفظ');
                    });
                } else {
                    const level = Number($('#chartLevel').val());
                    const id = Number($('#chartNodeId').val());
                    const row = findRow(level, id);

                    $.ajax({
                        url: BASE_URL + '/' + level + '/' + id,
                        method: 'POST',
                        data: {
                            _token: CSRF,
                            _method: 'PUT',
                            name: name
                        }
                    }).then(function(response) {
                        updateRowName(row, response.name);
                        notifySuccess(response.message);
                        resetForm();
                    }, function(xhr) {
                        const errors = xhr.responseJSON && xhr.responseJSON.errors;

                        if (errors && errors.name) {
                            nameInput.addClass('is-invalid');
                            nameError.text(errors.name[0]);
                        } else {
                            notifyError(extractError(xhr, 'تعذر تحديث البيانات'));
                        }
                    }).always(function() {
                        submitButton.prop('disabled', false).text('حفظ');
                    });
                }
            });

            $('#chartCollapseAll').on('click', function() {
                $('.chart-node').removeClass('chart-expanded').attr('aria-expanded', 'false');
                $('.chart-node .chart-caret').attr('aria-expanded', 'false');
                $('.chart-children-slot').slideUp();
                saveExpanded();
            });

            $('#chartExpandAll').on('click', async function() {
                const button = $(this);

                button.prop('disabled', true);

                try {
                    for (const level of [1, 2, 3]) {
                        const rows = $('.chart-node[data-level="' + level + '"][data-has-children="1"]').toArray();

                        for (const element of rows) {
                            if (!document.body.contains(element)) {
                                continue;
                            }

                            await expandRow($(element));
                        }
                    }
                } finally {
                    button.prop('disabled', false);
                }
            });

            let searchTimer = null;
            let searchRequest = null;

            function hideSearchResults() {
                $('#chartSearchResults').empty().hide();
            }

            function renderSearchResults(results) {
                const box = $('#chartSearchResults').empty();

                if (!results.length) {
                    box.append($('<div>', {
                        class: 'p-2 text-muted',
                        text: 'لا توجد نتائج'
                    })).show();

                    return;
                }

                const fragment = document.createDocumentFragment();

                results.forEach(function(item) {
                    const button = $('<button>', {
                        type: 'button',
                        class: 'chart-search-item'
                    }).attr('data-level', item.level)
                        .attr('data-id', item.id)
                        .append($('<span>', {
                            class: 'chart-search-code',
                            text: item.code
                        }))
                        .append($('<span>', {
                            class: 'chart-search-name',
                            text: item.name
                        }));

                    button.data('searchResult', item);
                    fragment.appendChild(button[0]);
                });

                box.append(fragment).show();
            }

            function performSearch(query) {
                if (searchRequest) {
                    searchRequest.abort();
                }

                searchRequest = $.getJSON(SEARCH_URL, {
                    q: query
                }).done(function(response) {
                    renderSearchResults(response.data || []);
                }).fail(function(xhr) {
                    if (xhr.statusText !== 'abort') {
                        hideSearchResults();
                    }
                });
            }

            $('#chartSearch').on('input', function() {
                const query = $(this).val().trim();

                clearTimeout(searchTimer);

                if (!query) {
                    hideSearchResults();

                    return;
                }

                searchTimer = setTimeout(function() {
                    performSearch(query);
                }, 300);
            });

            $(document).on('click', '.chart-search-item', async function() {
                const item = $(this).data('searchResult');

                hideSearchResults();

                if (!item) {
                    return;
                }

                for (const ancestor of item.ancestors) {
                    const ancestorRow = findRow(Number(ancestor.level), Number(ancestor.id));

                    if (!ancestorRow.length) {
                        notifyError('تعذر الوصول إلى الحساب داخل الشجرة');

                        return;
                    }

                    await expandRow(ancestorRow);
                }

                const target = findRow(Number(item.level), Number(item.id));

                if (!target.length) {
                    notifyError('تعذر العثور على الحساب داخل الشجرة');

                    return;
                }

                $('html, body').animate({
                    scrollTop: Math.max(0, target.offset().top - 120)
                }, 200);

                clearTimeout(target.data('highlightTimer'));
                target.addClass('chart-highlight').data('highlightTimer', setTimeout(function() {
                    target.removeClass('chart-highlight');
                }, 3000));
            });

            $(document).on('click', function(event) {
                if (!$(event.target).closest('.chart-search-wrap').length) {
                    hideSearchResults();
                }
            });

            setTimeout(restoreExpanded, 150);
        });
    </script>
@endsection
