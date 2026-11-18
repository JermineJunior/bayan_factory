<?php

namespace App\Http\Controllers;

use App\Models\Tree4;
use Illuminate\View\View;
use App\Models\Restriction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Compound\StoreCompoundRequest;

class CompoundContoller extends Controller
{
    public function create(): View
    {
        $constant_number=0;
        $maxInvoiceNumber = Restriction::latest()->first();
        if ($maxInvoiceNumber != null) {
            $constant_number = $maxInvoiceNumber->constant_number +1;
        } else {
            $constant_number ++;
        }         
        $trees = Tree4::get();
        return view('compound.create', compact('constant_number','trees'));
    }

    public function store(StoreCompoundRequest $request): RedirectResponse
    {
        try {
            DB::beginTransaction();
            foreach ($request->madin as $index => $madin) {
                $madin = Tree4::find($madin);

                Restriction::create([
                    'tree4_id' => $madin->id,
                    'tree4_code' => $madin->tree4_code,
                    'madin' => $request->price_madin[$index],
                    'dain' => 0,
                    'date' => $request->date,
                    'node' => $request->note,
                    'constant_number' => $request->constant_number,
                    'type' => 6,
                    'branch_id' => session('branch_id'),
                    'user_id' => Auth::id(),
                ]);
            }

            foreach($request->dain as $index => $dain){
                $dain = Tree4::find($dain);

                Restriction::create([
                    'tree4_id' => $dain->id,
                    'tree4_code' => $dain->tree4_code,
                    'madin' => 0,
                    'dain' => $request->price_dain[$index],
                    'date' => $request->date,
                    'node' => $request->note,
                    'constant_number' => $request->constant_number,
                    'type' => 6,
                    'branch_id' => session('branch_id'),
                    'user_id' => Auth::id(),
                ]);
            }
            DB::commit();
            return redirect()->route('daily.show',$request->constant_number)->with('success_created', 'successfully created');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('daily.index')->withErrors($e->getMessage());
        }
    }

    public function destroy(Request $request):RedirectResponse 
    {
        $operation = Restriction::find($request->id);
        $operation = $operation->where('constant_number', $operation->constant_number)->delete();
        return back()->with('success_deleted', 'successfully deleted');
    }
}
