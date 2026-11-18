@foreach ($products as $product)
    <tr>
        <th>{{ $loop->iteration }}</th>
        <th>{{ $product->name }}</th>
        @if ($type == 1)
            <th>{{ $product->units()->first()->pivot->price . 'لل' . $product->units()->first()->name }}
        @else
            <th>{{ $product->units()->first()->pivot->price_purchase . 'لل' . $product->units()->first()->name }}
        @endif
        </th>
        <th><a href="#" class="btn btn-primary btn-add-invoice" data-id="{{ $product->id }}"><i
                    class="fa fa-plus"></i></a>
        </th>
    </tr>
@endforeach
