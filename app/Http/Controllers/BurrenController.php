<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use Illuminate\View\View;
use App\Models\StockDetail;
use Illuminate\Http\Request;


class BurrenController extends Controller
{
    public function show(): View
    {
      
        $stocks = Stock::statusActive()->get();
        return view('burren.show', compact('stocks'));
    }

    public function info(Request $request)
    {

        $start = $request->start;
        $end = $request->end;
        $stock_id = $request->stock_id ?? null;

        $burrens = StockDetail::where('type',6)->orderBy('type','desc')
        ->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end);

        if ($stock_id == null) {
            $burrens = $burrens->get();
        } else {
            $burrens = $burrens->where('stock_id', $stock_id)->get();
        }

        return view('burren.info', compact('burrens', 'start', 'end', 'stock_id'));
    }
}
