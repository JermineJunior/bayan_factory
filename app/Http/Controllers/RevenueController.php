<?php

namespace App\Http\Controllers;

use App\Models\Tree4;
use Illuminate\View\View;
use App\Models\Restriction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Revenue\StoreRevenueRequest;
use App\Http\Requests\Revenue\UpdateRevenueRequest;
use App\Models\Revenue;

class RevenueController extends Controller
{
    public function index(): View
    {
        $revenues = Revenue::where('branch_id',session('branch_id'))->orderBy('id','desc')->get();
        $banks = Tree4::where('tree3_code', 1203)->get();
        $safes = Tree4::where('tree3_code', 1202)->get();
        $dains = Tree4::get();
 
        return view('revenue.index', compact('revenues', 'dains', 'banks', 'safes'));
    }

    public function store(StoreRevenueRequest $request): View|RedirectResponse
    {
        try {
            DB::beginTransaction();

            $note = null;
            if ($request->process_no != null) {
                $note = $request->note.' رقم العملية '.'('.$request->process_no.')';
            }else{
                $note = $request->note;
            }

            $sum = 0;
            $revenue = Revenue::create([
                'dain_id' => $request->dain,
                'bank_id' => $request->madin_id[1] ?? null,
                'cach_id' => $request->madin_id[0] ?? null,
                'cach_name' => $request->madin_name[0] ?? null,
                'bank_name' => $request->madin_name[1] ?? null,
                'branch_id' => session('branch_id'),
                'note' => $note,
            ]);

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            //$request->madin_name[0] => مدفوع كاش
            //$request->madin_name[1] => مدفوع بالبنك
            if ($request->madin_name != null ) {
                // مدفوع كاش
                if ($request->madin_name[0] != null) {
                    $tree4 = Tree4::find($request->madin_id[0]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->dain); /// الحساب الدائن
                    $total = $request->madin_name[0] ;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,   // الحساب المدين
                        'dain' => 0, 
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 
              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => 0,
                        'dain' => $total,  /// الحساب الدائن
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                     
                }

                // مدفوع بالبنك
                if ($request->madin_name[1] != null) {
                    $tree4 = Tree4::find($request->madin_id[1]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->dain); /// الحساب الدائن
                    $total = $request->madin_name[1] ;

                    Restriction::create([
                        'tree4_id' => $tree4->id, // الحساب المدين
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,   
                        'dain' => 0, 
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 
              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,  /// الحساب الدائن
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => 0,
                        'dain' => $total, 
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 
                }
            }
       
            // Restriction::create(
            //     attributes: [
            //         'tree4_id' => $tree_id,
            //         'tree4_code' => $tree4_code,
            //         'madin' => $madin,
            //         'dain' => $dain,
            //         'date' => today(),
            //         'node' => $node,
            //         'constant_number' => $constant_number,
            //         'revenue_id' => $revenue->id,
            //         'type' => 8,
            //         'branch_id' => session('branch_id'),
            //         'user_id' => Auth::id(),
            //     ],
            // );            

            // foreach ($request->madin_id as $index => $madinId) {
            //     if (!$madinId || !isset($request->madin_name[$index]) || !$request->madin_name[$index]) {
            //         continue;
            //     }
            //     $madin = Tree4::findOrFail($madinId);
            //     $this->restriction($madin->id, $madin->tree4_code, $request->madin_name[$index], 0, $constant_number, $revenue, $request->note);
            //     $sum += $request->madin_name[$index];
            // }
            // $dain = Tree4::findOrFail($request->dain);
            // $this->restriction($dain->id, $dain->tree4_code, 0, $sum, $constant_number, $revenue, $request->note);
		
            DB::commit();
            // return view('revenue.print', ['revenue' => $operation]);
            return redirect()->route('revenue.show', $revenue->id);
        } catch (\Exception $exception) {
            DB::rollback();
            return back()->withErrors(['error' => $exception->getMessage()]);
        }
    }

    public function show(Revenue $revenue): View
    {
        return view('revenue.print', compact('revenue'));
    }

    public function update(UpdateRevenueRequest $request, Revenue $revenue): RedirectResponse|View
    {
        try {
            DB::beginTransaction();
            $old_revenue_id = $revenue->id;
            $revenue->delete();

            $note = null;
            if ($request->process_no != null) {
                $note = $request->note.' رقم العملية '.'('.$request->process_no.')';
            }    else{
                $note = $request->note;
            }    
                        
            $sum = 0;
            $revenue = Revenue::create([
                'dain_id' => $request->dain,
                'bank_id' => $request->madin_id[1] ?? null,
                'cach_id' => $request->madin_id[0] ?? null,
                'cach_name' => $request->madin_name[0] ?? null,
                'bank_name' => $request->madin_name[1] ?? null,
                'branch_id' => session('branch_id'),
                'note' => $note,
            ]);

            Restriction::where('revenue_id',$old_revenue_id)->delete();

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            //$request->madin_name[0] => مدفوع كاش
            //$request->madin_name[1] => مدفوع بالبنك
            if ($request->madin_name != null && $request->madin_id != null) {
                // مدفوع كاش
                if ($request->madin_name[0] != null) {
                    $tree4 = Tree4::find($request->madin_id[0]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->dain); /// الحساب الدائن
                    $total = $request->madin_name[0] ;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,   // الحساب المدين
                        'dain' => 0, 
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 
              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => 0,
                        'dain' => $total,  /// الحساب الدائن
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                     
                }

                // مدفوع بالبنك
                if ($request->madin_name[1] != null) {
                    $tree4 = Tree4::find($request->madin_id[1]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->dain); /// الحساب الدائن
                    $total = $request->madin_name[1] ;

                    Restriction::create([
                        'tree4_id' => $tree4->id, // الحساب المدين
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,   
                        'dain' => 0, 
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 
              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,  /// الحساب الدائن
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => 0,
                        'dain' => $total, 
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 
                }
            }            

            // foreach ($request->madin_id as $index => $madinId) {
            //     if (!$madinId || !isset($request->madin_name[$index]) || !$request->madin_name[$index]) {
            //         continue;
            //     }
            //     $madin = Tree4::findOrFail($madinId);
            //     $this->restriction($madin->id, $madin->tree4_code, $request->madin_name[$index], 0, $constant_number, $revenue, $request->note);
            //     $sum += $request->madin_name[$index];
            // }
            // $dain = Tree4::findOrFail($request->dain);
            // $this->restriction($dain->id, $dain->tree4_code, 0, $sum, $constant_number, $revenue, $request->note);
          
          
            DB::commit();
            return redirect()->route('revenue.show', $revenue->id);
        } catch (\Exception $exception) {
            DB::rollback();
            return back()->withErrors(['error' => $exception->getMessage()]);
        }
    }

    public function destroy(Revenue $revenue)
    {
        try {
            DB::beginTransaction();
            /////////////// حذف كل العمليات الحسابيه المتعلقه بالحركة /////////////
            Restriction::where('revenue_id',$revenue->id)->delete();
            /////////////// حذف كل العمليات الحسابيه المتعلقه بالحركة /////////////

            $revenue->delete();
            DB::commit();
            return back()->with('success_deleted', 'successfully deleted');
        } catch (\Exception $exception) {
            DB::rollback();
            return back()->withErrors(['error' => $exception->getMessage()]);
        }
    }

    private function restriction($tree_id, $tree4_code, $madin, $dain, $constant_number, $revenue, $node): Restriction
    {
       
        return Restriction::create(
            attributes: [
                'tree4_id' => $tree_id,
                'tree4_code' => $tree4_code,
                'madin' => $madin,
                'dain' => $dain,
                'date' => today(),
                'node' => $node,
                'constant_number' => $constant_number,
                'revenue_id' => $revenue->id,
                'type' => 8,
                'branch_id' => session('branch_id'),
                'user_id' => Auth::id(),
            ],
        );
    }
}
