<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountingReportController extends Controller
{
    public function trialBalance(Request $request)
    {
        $items = DB::table('tree4s')
            ->leftJoin('tree3s', 'tree4s.tree3_id', '=', 'tree3s.id')
            ->leftJoin('tree2s', 'tree3s.tree2_id', '=', 'tree2s.id')
            ->leftJoin('restrictions', 'restrictions.tree4_id', '=', 'tree4s.id')
            ->select(
                'tree2s.tree2_name',
                'tree3s.tree3_name',
                'tree4s.tree4_name',
                DB::raw('COALESCE(SUM(restrictions.madin), 0) as total_madin'),
                DB::raw('COALESCE(SUM(restrictions.dain), 0) as total_dain'),
                DB::raw('COALESCE(SUM(restrictions.madin), 0) - COALESCE(SUM(restrictions.dain), 0) as total_deferend')
            )
            ->groupBy('tree4s.id', 'tree4s.tree4_name', 'tree3s.tree3_name', 'tree2s.tree2_name')
            ->havingRaw('COALESCE(SUM(restrictions.madin), 0) <> 0 OR COALESCE(SUM(restrictions.dain), 0) <> 0')
            ->orderBy('tree2s.tree2_name')
            ->orderBy('tree3s.tree3_name')
            ->orderBy('tree4s.tree4_name')
            ->get();

        $total_madin_amount = $items->sum('total_madin');
        $total_dain_amount = $items->sum('total_dain');
        $total_deferend_amount = $total_madin_amount - $total_dain_amount;

        return view('report.accounting.trial_balance', compact(
            'items',
            'total_madin_amount',
            'total_dain_amount',
            'total_deferend_amount'
        ));
    }
}
