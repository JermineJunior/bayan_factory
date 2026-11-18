@foreach ($products as $product)
    <tr>
        <th style="width: 7%;">{{ $loop->iteration }}</th>
        <th>{{ $product->name }}</th>
        {{-- <th>{{ $product->convertQuantity($product->stocks()->first()->pivot->quantity) }}
        </th> --}}
        {{-- <th>{{ $product->convertQuantity($product->stocks->sum('pivot.quantity')) }} --}}
        </th>
        <th style="width: 10%; padding:4px"><a href="#" class="btn btn-primary btn-add-invoice "
                data-id="{{ $product->id }}"><i class="fa fa-plus"></i></a>
        </th>
    </tr>
@endforeach
