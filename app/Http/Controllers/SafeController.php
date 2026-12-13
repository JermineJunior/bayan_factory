<?php

namespace App\Http\Controllers;

use App\Models\Safe;
use App\Models\Tree4;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Safe\StoreSafeRequest;
use App\Http\Requests\Safe\UpdateSafeRequest;

class SafeController extends Controller
{
    public function index(): View
    {
        $safes = Safe::get();
        return view('safe.index', compact('safes'));
    }

    public function store(StoreSafeRequest $request): RedirectResponse
    {
        try {
            DB::beginTransaction();

            $exist_safe = Safe::where('name', $request->name)->exists();
            if ($exist_safe) {
                return back();
            }

            $safe = Safe::create(
                attributes: [
                    'name' => $request->name,
                ],
            );

            $maxCode = (int) Tree4::where('tree3_code', 1202)->max('tree4_code');

            Tree4::create(
                attributes: [
                    'tree4_name' => $safe->name,
                    'tree4_code' => $maxCode ? $maxCode + 1 : 120200001,
                    'tree3_id' => Tree4::tree3IdForCode(1202),
                    'tree3_code' => 1202,
                    'user_id' => Auth::id(),
                ],
            );

            Db::commit();
            return back()->with('success_created', 'تمت اضافة البيانات بنجاح');
        } catch (\Exception $exception) {
            DB::rollback();
            return redirect()
                ->route('safe.index')
                ->withErrors(['error' => $exception->getMessage()]);
        }
    }

    public function update(UpdateSafeRequest $request, Safe $safe): RedirectResponse
    {
        try {
            Db::beginTransaction();
            $exist_safe = Safe::where('id', '!=', $safe->id)->where('name', $request->name)->exists();
            if ($exist_safe) {
                return back()->withErrors(['هذا الاسم مستخدم من قبل']);
            }
            $tree4 = Tree4::whereTree4_name($safe->name);
            $tree4->update([
                'tree4_name' => $request->name,
            ]);

            $safe->update([
                'name' => $request->name,
                'branch_id' => session('branch_id'),
            ]);
            Db::commit();
            return back()->with('success_updated', 'تم تحديث البيانات بنجاج');
        } catch (\Exception $exception) {
            DB::rollback();
            return redirect()
                ->route('safe.index')
                ->withErrors(['error' => $exception->getMessage()]);
        }
    }

    public function destroy(Safe $safe): RedirectResponse
    {
        try {
            DB::beginTransaction();
            Tree4::whereTree4_name($safe->name)->delete();
            $safe->delete();
            DB::commit();
            return back()->with('success_deleted', 'تم الحذف بنجاح ');
        } catch (\Exception $exception) {
            DB::rollback();
            return redirect()
                ->route('safe.index')
                ->withErrors(['error' => $exception->getMessage()]);
        }
    }

    public function toggleStatus(Safe $safe): JsonResponse
    {
        Tree4::whereTree4_name($safe->name)
            
            ->update([
                'status' => !$safe->status,
            ]);
        $safe->update(['status' => !$safe->status]);
        return response()->json(['status' => $safe->status]);
    }

    public function checkName(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $exists = Safe::where('name', $request->name)->where('id', '!=', $id)->exists(); // تحقق من وجود الباركود في قاعدة البيانات
        return response()->json(['isUnique' => !$exists]);
    }
}
