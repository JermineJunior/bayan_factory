<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: 'dejavusans', sans-serif;
            direction: rtl;
            text-align: right;
            font-size: 14px;
        }

        .invoice {
            width: 100%;
            margin: auto;
            background: #fff;
        }

        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 5px solid #042d7a;
            padding: 10px;
        }

        .invoice-header img {
            width: 90px;
        }

        .invoice-header .title {
            text-align: center;
        }

        .invoice-header h1 {
            margin: 0;
            font-size: 20px;
        }

        .invoice-details {
            display: flex;
            justify-content: space-between;
            margin: 15px 0;
            padding: 10px;
            background: #f9f9f9;
            border-radius: 6px;
        }

        .invoice-details div {
            flex: 1;
            padding: 0 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        table th,
        table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
        }

        table thead {
            background: #f1f1f1;
        }

        table tfoot td {
            border: none;
            text-align: center;
            padding: 6px;
        }
    </style>
</head>

<body>
    <div class="invoice">
        <table style="width: 100%; border: none; margin-bottom: 20px;">
            <tr>
                <!-- اللوقو يمين -->
                <td style="width: 20%; text-align: right; vertical-align: middle;">
                    @if (GeneralSiteSettings('logo'))
                        <img src="{{ public_path('image/logo/' . GeneralSiteSettings('logo')) }}" alt="Logo"
                            style="width: 60px; height: 60px; object-fit: contain;">
                    @endif
                </td>

                <!-- اسم الشركة في النص -->
                <td style="width: 60%; text-align: center; vertical-align: middle;">
                    <h2
                        style="margin: 0; font-family: 'Tajawal', sans-serif; font-size: 22px; font-weight: bold; color: #042d7a;">
                        {{ GeneralSiteSettings('name') }}
                    </h2>
                    <p style="margin: 3px 0; font-size: 14px; font-weight: 500;">{{ $branch->address }}</p>
                    <p style="margin: 0; font-size: 12px;">{{ GeneralSiteSettings('phone') }}</p>
                </td>

                <!-- اللوقو شمال -->
                <td style="width: 20%; text-align: left; vertical-align: middle;">
                    @if (GeneralSiteSettings('logo'))
                        <img src="{{ public_path('image/logo/' . GeneralSiteSettings('logo')) }}" alt="Logo"
                            style="width: 60px; height: 60px; object-fit: contain;">
                    @endif
                </td>
            </tr>
        </table>



        <div class="invoice-details">
            <div>
                <p><strong>رقم الفاتورة:</strong> {{ $sale_invoice->invoice_number }}</p>
                <p><strong>تاريخ الفاتورة:</strong> {{ $sale_invoice->invoice_date }}</p>
            </div>
            <div>
                <p><strong>اسم العميل:</strong> {{ $sale_invoice->customer->tree4_name ?? '---' }}</p>
                <p><strong>اسم المخزن:</strong> {{ $sale_invoice->stock->name ?? '---' }}</p>
            </div>
            <div>
                <p><strong>اسم المندوب:</strong> {{ $sale_invoice->representative->tree4_name ?? '---' }}</p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>م</th>
                    <th>المنتج</th>
                    <th>الكمية</th>
                    <th>البونص</th>
                    {{-- <th>تاريخ الصلاحية</th> --}}
                    <th>سعر الوحدة</th>
                    <th>الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sale_invoice->details as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $item->product->name }}</td>
                        <td>{{ number_format($item->qty) }}</td>
                        <td>{{ number_format($item->bounce) }}</td>
                        {{-- <td>{{ $item->expire_date }}</td> --}}
                        <td>{{ number_format($item->price, 2) }}</td>
                        <td>{{ number_format($item->row_sub_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background: #f2f2f2; border-top: 2px solid #ccc;">
                    <td colspan="5"></td>
                    <td><strong>جملة الفاتورة</strong></td>
                    <td>{{ number_format($sale_invoice->sub_total_amount + $sale_invoice->tax_amount, 2) }}</td>
                </tr>
                <tr style="background: #f9f9f9; border-top: 2px solid #ccc;">
                    <td colspan="5"></td>
                    <td><strong>الخصم</strong></td>
                    <td>{{ number_format($sale_invoice->discount_amount, 2) }}</td>
                </tr>
                <tr style="background: #f2f2f2; border-top: 2px solid #ccc;">
                    <td colspan="5"></td>
                    <td><strong>صافي الفاتورة</strong></td>
                    <td>{{ number_format($sale_invoice->total_amount, 2) }}</td>
                </tr>
                <tr style="background: #f9f9f9; border-top: 2px solid #ccc;">
                    <td colspan="5"></td>
                    <td><strong>مدفوع نقداً</strong></td>
                    <td>{{ number_format($sale_invoice->cash_amount_total, 2) }}</td>
                </tr>
                <tr style="background: #f2f2f2; border-top: 2px solid #ccc;">
                    <td colspan="5"></td>
                    <td><strong>مدفوع بالبنك</strong></td>
                    <td>{{ number_format($sale_invoice->bank_amount_total, 2) }}</td>
                </tr>
                <tr style="background: #f9f9f9; border-top: 2px solid #ccc;">
                    <td colspan="5"></td>
                    <td><strong>أجل</strong></td>
                    <td>{{ number_format($sale_invoice->deferend_amount, 2) }}</td>
                </tr>
            </tfoot>

        </table>
    </div>
</body>

</html>
