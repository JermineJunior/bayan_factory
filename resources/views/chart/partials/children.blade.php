@foreach ($nodes as $node)
    @include('chart.partials.row', ['node' => $node])
@endforeach

@if ($hasMore)
    <tr class="chart-load-more-row">
        <td colspan="2" class="text-center py-2">
            <button type="button" class="btn btn-outline-primary btn-sm chart-load-more"
                data-level="{{ $level }}" data-parent="{{ $parentId }}"
                data-offset="{{ $offset + count($nodes) }}">
                تحميل المزيد
            </button>
        </td>
    </tr>
@endif
