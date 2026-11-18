<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Tree4;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Representative;
use Illuminate\View\View;
use App\Models\Restriction;
use App\Models\SaleInvoice;
use Illuminate\Http\Request;
use App\Models\SaleInvoiceReturn;
use Illuminate\Support\Facades\Auth;

class SaleInvoiceReportController extends Controller
{
    public function customer_sale_index(): View
    {
        $customers = Tree4::where('tree3_code', 1205)->get();
        $type = 1;
        return view('report.invoice.index_customer', compact('customers', 'type'));
    }

    public function customer_sale_show(Request $request): View
    {
        $type = 1;
        $start = $request->start;
        $end = $request->end;
        $customer = Tree4::find($request->customer_id);
        $operations = SaleInvoice::where('entag_ERF_id',null)->with('details')
            ->where('branch_id', session('branch_id'))
            ->when($start, function ($query, $start) {
                $query->whereDate('created_at', '>=', $start);
            })
            ->when($end, function ($query2, $end) {
                $query2->whereDate('created_at', '<=', $end);
            })
            ->where('customer_id', $request->customer_id)
            ->get();
        return view('report.invoice.show_customer', compact('customer', 'operations', 'start', 'end', 'type'));
    }

    public function customer_return_index(): View
    {
        $customers = Tree4::where('tree3_code', 1205)->get();
        $type = 3;
        return view('report.invoice.index_customer', compact('customers', 'type'));
    }

    public function customer_return_show(Request $request): View
    {
        $type = 3;
        $start = $request->start;
        $end = $request->end;
        $customer = Tree4::find($request->customer_id);
        $operations = SaleInvoiceReturn::with('details')
            ->where('branch_id', session('branch_id'))
            ->where('customer_id', $request->customer_id)
            ->when($start, function ($query, $start) {
                $query->whereDate('created_at', '>=', $start);
            })
            ->when($end, function ($query2, $end) {
                $query2->whereDate('created_at', '<=', $end);
            })
            ->get();
        return view('report.invoice.show_customer', compact('customer', 'operations', 'start', 'end', 'type'));
    }

    public function agent_index(): View
    {
        $type = 1;
        $users = User::where('id', '!=', 1)
            ->whereHas('branches', function ($query) {
                $query->where('branch_id', session('branch_id'));
            })
            ->get();
        return view('report.invoice.index_agent', compact('users', 'type'));
    }

    public function agent_show(Request $request): View
    {
        $type = 1;
        $start = $request->start;
        $end = $request->end;
        $user = User::find($request->user_id);
        $operations = SaleInvoice::where('entage_status',null)->where('entag_ERF_id',null)->with('details')->where('user_id', $request->user_id)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.invoice.show_agent', compact('user', 'operations', 'start', 'end', 'type'));
    }

    public function agent_return_index(): View
    {
        $type = 3;
        $users = User::where('id', '!=', 1)
            ->whereHas('branches', function ($query) {
                $query->where('branch_id', session('branch_id'));
            })
            ->get();
        return view('report.invoice.index_agent', compact('users', 'type'));
    }

    public function agent_return_show(Request $request): View
    {
        $type = 3;
        $start = $request->start;
        $end = $request->end;
        $user = User::find($request->user_id);
        $operations = SaleInvoiceReturn::with('details')->where('user_id', $request->user_id)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.invoice.show_agent', compact('user', 'operations', 'start', 'end', 'type'));
    }

    public function category_sale_index(): View
    {
        $type = 1;
        $categories = Category::get();
        return view('report.invoice.index_category', compact('categories', 'type'));
    }

    public function category_sale_show(Request $request): View
    {
        $type = 1;
        $start = $request->start;
        $end = $request->end;
        $category = Category::find($request->category_id);
        $operations = SaleInvoice::where('entag_ERF_id',null)->with([
            'details' => function ($q) use ($request) {
                $q->whereHas('product.category', function ($q2) use ($request) {
                    $q2->where('id', $request->category_id);
                });
            },
        ])
            ->whereHas('details.product.category', function ($query) use ($request) {
                $query->where('id', $request->category_id);
            })
            ->where('branch_id', session('branch_id'))
            ->whereDate('created_at', '>=', $start)
            ->whereDate('created_at', '<=', $end)
            ->get();
        return view('report.invoice.show_category', compact('start', 'end', 'category', 'operations', 'type'));
    }

    public function category_return_index(): View
    {
        $type = 3;
        $categories = Category::get();
        return view('report.invoice.index_category', compact('categories', 'type'));
    }

    public function category_return_show(Request $request): View
    {
        $type = 3;
        $start = $request->start;
        $end = $request->end;
        $category = Category::find($request->category_id);
        $operations = SaleInvoiceReturn::with([
            'details' => function ($q) use ($request) {
                $q->whereHas('product.category', function ($q2) use ($request) {
                    $q2->where('id', $request->category_id);
                });
            },
        ])
            ->whereHas('details.product.category', function ($query) use ($request) {
                $query->where('id', $request->category_id);
            })
            ->where('branch_id', session('branch_id'))
            ->whereDate('created_at', '>=', $start)
            ->whereDate('created_at', '<=', $end)
            ->get();
        return view('report.invoice.show_category', compact('start', 'end', 'category', 'operations', 'type'));
    }

    public function details_sale_index(): View
    {
        $type = 1;
        return view('report.invoice.index_details', compact('type'));
    }

    public function details_sale_show(Request $request): View
    {
        $type = 1;
        $start = $request->start;
        $end = $request->end;
        $operations = SaleInvoice::where('entag_ERF_id',null)
        ->with('details')->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.invoice.show_details', compact('start', 'end', 'operations', 'type'));
    }

    public function details_return_index(): View
    {
        $type = 3;
        return view('report.invoice.index_details', compact('type'));
    }

    public function details_return_show(Request $request): View
    {
        $type = 3;
        $start = $request->start;
        $end = $request->end;
        $operations = SaleInvoiceReturn::with('details')->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.invoice.show_details', compact('start', 'end', 'operations', 'type'));
    }

    public function summary_sale_index(): View
    {
        $type = 1;
        return view('report.invoice.index_summary', compact('type'));
    }

    public function summary_sale_show(Request $request): View
    {
        $type = 1;
        $start = $request->start;
        $end = $request->end;
        $operations = SaleInvoice::where('entag_ERF_id',null)
        ->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.invoice.show_summary', compact('start', 'end', 'operations', 'type'));
    }

    public function summary_return_index(): View
    {
        $type = 3;
        return view('report.invoice.index_summary', compact('type'));
    }

    public function summary_return_show(Request $request): View
    {
        $type = 3;
        $start = $request->start;
        $end = $request->end;
        $operations = SaleInvoiceReturn::where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.invoice.show_summary', compact('start', 'end', 'operations', 'type'));
    }

    public function representative_index()
    {
        $type = 1;
        $representatives = Tree4::whereTree3_code('1206')->get();
        return view('report.representative.index', compact('representatives', 'type'));
    }

    public function representative_show(Request $request)
    {
        $type = 1;
        $start = $request->start;
        $end = $request->end;
        $operations = SaleInvoice::with('details', 'details.product', 'details.unit', 'representative')->where('branch_id', session('branch_id'))->where('representative_id', $request->representative_id)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.representative.show', compact('start', 'end', 'operations', 'type'));
    }

    public function representative_return_index()
    {
        $type = 2;
        $representatives = Tree4::whereTree3_code('1206')->get();
        return view('report.representative.index', compact('representatives', 'type'));
    }

    public function representative_return_show(Request $request)
    {
        $type = 2;
        $start = $request->start;
        $end = $request->end;
        $operations = SaleInvoiceReturn::with('details', 'details.product', 'details.unit', 'representative')->where('branch_id', session('branch_id'))->where('representative_id', $request->representative_id)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.representative.show', compact('start', 'end', 'operations', 'type'));
    }

    public function representative_customer()
    {
        $representatives = Tree4::whereTree3_code('1206')->get();
        if (Auth::user()->representative_id != null) {
            $representative = Tree4::where(['id' => Auth::user()->representative_id])->first();
            // جلب العملاء من فواتير البيع وفواتير الإرجاع
            $sale_invoice_ids = SaleInvoice::where('branch_id', session('branch_id'))->where('representative_id', Auth::user()->representative_id)->pluck('customer_id');
            $sale_invoice_return_ids = SaleInvoiceReturn::where('branch_id', session('branch_id'))->where('representative_id', Auth::user()->representative_id)->pluck('customer_id');

            // دمج وتصفية التكرارات
            $customer_ids = $sale_invoice_ids->merge($sale_invoice_return_ids)->unique();

            // جلب القيود الخاصة بالعملاء
            $restrictions = Restriction::whereIn('tree4_id', $customer_ids)->get();

            $results = [];

            foreach ($restrictions->groupBy('tree4_id') as $tree4_id => $group) {
                $total_madin = $group->sum('madin');
                $total_dain = $group->sum('dain');

                // استبعاد الحالات التي يكون فيها الفرق صفر
                if ($total_madin == $total_dain) {
                    continue;
                }

                $tree = Tree4::find($tree4_id);

                if (!$tree) {
                    continue;
                }

                $customer = Customer::where('name', $tree->tree4_name)->first();

                if (!$customer) {
                    continue;
                }

                // تحديد الرصيد: له أو عليه
                $balance_diff = $total_dain - $total_madin;

                $last_transaction_date = $group->sortByDesc('created_at')->first()->created_at ?? null;

                $results[] = [
                    'customer_name' => $customer->name,
                    'customer_phone' => $customer->phone,
                    'customer_address' => $customer->address,
                    'to' => $balance_diff > 0 ? abs($balance_diff) : null,
                    'from' => $balance_diff < 0 ? abs($balance_diff) : null,
                    'last_transaction' => $last_transaction_date?->format('Y-m-d'),
                ];
            }

            return view('report.representative.customer_show', compact( 'results'));
        }
        return view('report.representative.customer_index', compact('representatives'));
    }

    public function representative_customer_show(Request $request)
    {
        $start = $request->start;
        $end = $request->end;
        $representative = Tree4::find($request->representative_id);

        // جلب العملاء من فواتير البيع وفواتير الإرجاع
        $sale_invoice_ids = SaleInvoice::where('branch_id', session('branch_id'))->where('representative_id', $request->representative_id)->pluck('customer_id');
        $sale_invoice_return_ids = SaleInvoiceReturn::where('branch_id', session('branch_id'))->where('representative_id', $request->representative_id)->pluck('customer_id');

        // دمج وتصفية التكرارات
        $customer_ids = $sale_invoice_ids->merge($sale_invoice_return_ids)->unique();

        // جلب القيود الخاصة بالعملاء
        $restrictions = Restriction::whereIn('tree4_id', $customer_ids)->get();

        $results = [];

        foreach ($restrictions->groupBy('tree4_id') as $tree4_id => $group) {
            $total_madin = $group->sum('madin');
            $total_dain = $group->sum('dain');

            // استبعاد الحالات التي يكون فيها الفرق صفر
            if ($total_madin == $total_dain) {
                continue;
            }

            $tree = Tree4::find($tree4_id);

            if (!$tree) {
                continue;
            }

            $customer = Customer::where('name', $tree->tree4_name)->first();

            if (!$customer) {
                continue;
            }

            // تحديد الرصيد: له أو عليه
            $balance_diff = $total_dain - $total_madin;

            $last_transaction_date = $group->sortByDesc('created_at')->first()->created_at ?? null;

            $results[] = [
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'customer_address' => $customer->address,
                'to' => $balance_diff > 0 ? abs($balance_diff) : null,
                'from' => $balance_diff < 0 ? abs($balance_diff) : null,
                'last_transaction' => $last_transaction_date?->format('Y-m-d'),
            ];
        }

        return view('report.representative.customer_show', compact('start', 'end', 'results', 'representative'));
    }
}
