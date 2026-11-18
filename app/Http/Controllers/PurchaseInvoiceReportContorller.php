<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Tree4;
use App\Models\Category;
use Illuminate\Http\Request;
use App\Models\PurchaseInvoice;
use Illuminate\Contracts\View\View;
use App\Models\PurchaseInvoiceReturn;

class PurchaseInvoiceReportContorller extends Controller
{
    public function supplier_purchase_index(): View
    {
        $type = 2;
        $customers = Tree4::where('tree3_code', 2301)->get();
        return view('report.invoice.index_customer', compact('customers', 'type'));
    }

    public function supplier_purchase_show(Request $request): View
    {
        $type = 2;
        $start = $request->start;
        $end = $request->end;
        $customer = Tree4::find($request->customer_id);
        $operations = PurchaseInvoice::with('details')
            ->where('branch_id', session('branch_id'))
            ->where('supplier_id', $request->customer_id)
            ->when($start, function ($query, $start) {
                $query->whereDate('created_at', '>=', $start);
            })
            ->when($end, function ($query2, $end) {
                $query2->whereDate('created_at', '<=', $end);
            })
            ->get();
        return view('report.invoice.show_customer', compact('customer', 'operations', 'start', 'end', 'type'));
    }

    public function supplier_return_index(): View
    {
        $type = 4;
        $customers = Tree4::where('tree3_code', 2301)->get();
        return view('report.invoice.index_customer', compact('customers', 'type'));
    }

    public function supplier_return_show(Request $request): View
    {
        $type = 4;
        $start = $request->start;
        $end = $request->end;
        $customer = Tree4::find($request->customer_id);
        $operations = PurchaseInvoiceReturn::with('details')
            ->where('branch_id', session('branch_id'))
            ->where('supplier_id', $request->customer_id)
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
        $type = 2;
        $users = User::whereHas('branches', function ($query) {
            $query->where('branch_id', session('branch_id'));
        })
            ->where('id', '!=', 1)
            ->get();
        return view('report.invoice.index_agent', compact('users', 'type'));
    }

    public function agent_show(Request $request): View
    {
        $type = 2;
        $start = $request->start;
        $end = $request->end;
        $user = User::find($request->user_id);
        $operations = PurchaseInvoice::with('details')->where('user_id', $request->user_id)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.invoice.show_agent', compact('user', 'operations', 'start', 'end', 'type'));
    }

    public function agent_return_index(): View
    {
        $type = 4;
        $users = User::whereHas('branches', function ($query) {
            $query->where('branch_id', session('branch_id'));
        })
            ->where('id', '!=', 1)
            ->get();
        return view('report.invoice.index_agent', compact('users', 'type'));
    }

    public function agent_return_show(Request $request): View
    {
        $type = 4;
        $start = $request->start;
        $end = $request->end;
        $user = User::find($request->user_id);
        $operations = PurchaseInvoiceReturn::with('details')->where('user_id', $request->user_id)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.invoice.show_agent', compact('user', 'operations', 'start', 'end', 'type'));
    }

    public function category_purchase_index(): View
    {
        $type = 2;
        $categories = Category::get();
        return view('report.invoice.index_category', compact('categories', 'type'));
    }

    public function category_purchase_show(Request $request)
    {
        $type = 2;
        $start = $request->start;
        $end = $request->end;
        $category = Category::find($request->category_id);
        $operations = PurchaseInvoice::with([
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
        $type = 4;
        $categories = Category::get();
        return view('report.invoice.index_category', compact('categories', 'type'));
    }

    public function category_return_show(Request $request)
    {
        $type = 4;
        $start = $request->start;
        $end = $request->end;
        $category = Category::find($request->category_id);
        $operations = PurchaseInvoiceReturn::with([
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

    public function details_purchase_index(): View
    {
        $type = 2;
        return view('report.invoice.index_details', compact('type'));
    }

    public function details_purchase_show(Request $request): View
    {
        $type = 2;
        $start = $request->start;
        $end = $request->end;
        $operations = PurchaseInvoice::where('supplier_id','!=',null)
        ->where('branch_id', session('branch_id'))->with('details')->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.invoice.show_details', compact('start', 'end', 'operations', 'type'));
    }

    public function details_return_index(): View
    {
        $type = 4;
        return view('report.invoice.index_details', compact('type'));
    }

    public function details_return_show(Request $request): View
    {
        $type = 4;
        $start = $request->start;
        $end = $request->end;
        $operations = PurchaseInvoiceReturn::with('details')->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.invoice.show_details', compact('start', 'end', 'operations', 'type'));
    }

    public function summary_purchase_index(): View
    {
        $type = 2;
        return view('report.invoice.index_summary', compact('type'));
    }

    public function summary_purchase_show(Request $request): View
    {
        $type = 2;
        $start = $request->start;
        $end = $request->end;
        $operations = PurchaseInvoice::where('supplier_id','!=',null)
        ->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.invoice.show_summary', compact('start', 'end', 'operations', 'type'));
    }

    public function summary_return_index(): View
    {
        $type = 4;
        return view('report.invoice.index_summary', compact('type'));
    }

    public function summary_return_show(Request $request): View
    {
        $type = 4;
        $start = $request->start;
        $end = $request->end;
        $operations = PurchaseInvoiceReturn::where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.invoice.show_summary', compact('start', 'end', 'operations', 'type'));
    }
}
