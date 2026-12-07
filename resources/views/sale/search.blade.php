@foreach ($products as $product)
    <tr>
        <td>{{ $loop->iteration }}</td>
        <td>{{ $product->name }}</td>
        <td>{{ $product->qty ?? $product->available }}</td>
        <td class="text-center">
            <a href="#" class="btn btn-primary btn-add-invoice" data-id="{{ $product->id }}"
                title="إضافة إلى الفاتورة">
                <i class="fa fa-plus"></i>
            </a>
        </td>
    </tr>
@endforeach
