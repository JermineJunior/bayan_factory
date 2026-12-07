@php
    $isInactive = $node['level'] === 4 && (int) $node['active'] === 0;
@endphp

<tr class="chart-node {{ $isInactive ? 'chart-inactive' : '' }}"
    data-level="{{ $node['level'] }}"
    data-id="{{ $node['id'] }}"
    data-code="{{ $node['code'] }}"
    data-name="{{ $node['name'] }}"
    data-parent-id="{{ $node['parent_id'] }}"
    data-has-children="{{ $node['has_children'] ? 1 : 0 }}"
    data-active="{{ $node['active'] }}"
    data-locked="{{ $node['locked'] ? 1 : 0 }}">
    <td>
        <div class="chart-node-inner level-{{ $node['level'] }}">
            @if ($node['level'] < 4)
                <button type="button" class="btn btn-link chart-caret p-0 {{ $node['has_children'] ? '' : 'd-none' }}"
                    aria-expanded="false" title="توسيع">
                    <i class="fa fa-chevron-left"></i>
                </button>
            @else
                <span class="chart-caret-spacer"></span>
            @endif

            <span class="badge badge-{{ $node['badge'] }} chart-level-badge"
                title="{{ $node['level_label'] }}">{{ $node['level'] }}</span>
            <span class="chart-code">{{ $node['code'] }}</span>
            <span class="chart-name">
                <span class="chart-name-text">{{ $node['name'] }}</span>
                @if ($node['note'])
                    <small class="text-muted d-block chart-note">{{ $node['note'] }}</small>
                @endif
            </span>
            <span class="badge badge-light chart-child-count {{ $node['children_count'] > 0 ? '' : 'd-none' }}">{{ $node['children_count'] }}</span>
        </div>
    </td>
    <td class="text-center chart-actions">
        @can('اضافة نشاط')
            @if ($node['can_add'])
                <button type="button" class="btn btn-outline-primary btn-sm chart-add" title="إضافة حساب فرعي">
                    <i class="fa fa-plus"></i>
                </button>
            @endif
        @endcan

        @can('تعديل نشاط')
            @if ($node['can_edit'])
                <button type="button" class="btn btn-outline-success btn-sm chart-edit" title="تعديل">
                    <i class="fa fa-edit"></i>
                </button>
            @endif

            @if ($node['can_toggle'])
                <button type="button"
                    class="btn btn-sm chart-toggle {{ $node['active'] ? 'btn-outline-success' : 'btn-outline-secondary' }}"
                    title="{{ $node['active'] ? 'تعطيل الحساب' : 'تنشيط الحساب' }}">
                    <i class="fa {{ $node['active'] ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                </button>
            @endif
        @endcan

        @can('حذف نشاط')
            @if ($node['can_delete'])
                <button type="button" class="btn btn-outline-danger btn-sm chart-delete" title="حذف">
                    <i class="fa fa-trash"></i>
                </button>
            @elseif ($node['delete_reason'])
                <button type="button" class="btn btn-outline-danger btn-sm" disabled
                    title="{{ $node['delete_reason'] }}">
                    <i class="fa fa-trash"></i>
                </button>
            @endif
        @endcan
    </td>
</tr>

@if ($node['level'] < 4)
    <tr class="chart-children-slot" style="display: none;">
        <td colspan="2" class="p-0 border-0">
            <div class="chart-children"></div>
        </td>
    </tr>
@endif
