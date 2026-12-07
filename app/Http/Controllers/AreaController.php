<?php

namespace App\Http\Controllers;

use App\Models\Area;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function index(): View
    {
        $areas = Area::withCount('customers')->orderBy('name')->get();
        return view('area.index', compact('areas'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('areas', 'name')],
        ], $this->messages());

        $area = Area::create(['name' => $validated['name'], 'status' => 1]);

        if ($request->expectsJson()) {
            return response()->json(['id' => $area->id, 'name' => $area->name]);
        }

        return back()->with('success_created', 'تمت إضافة المنطقة بنجاح.');
    }

    public function quickStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('areas', 'name')],
        ], $this->messages());

        $area = Area::create(['name' => $validated['name'], 'status' => 1]);
        return response()->json(['id' => $area->id, 'name' => $area->name]);
    }

    public function update(Request $request, Area $area): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('areas', 'name')->ignore($area->id)],
        ], $this->messages());

        $area->update($validated);

        return back()->with('success_updated', 'تم تحديث المنطقة بنجاح.');
    }

    public function destroy(Area $area): RedirectResponse
    {
        if ($area->customers()->exists()) {
            return back()->with('error', 'لا يمكن حذف المنطقة لوجود عملاء مرتبطين بها.');
        }

        $area->delete();
        return back()->with('success_deleted', 'تم حذف المنطقة بنجاح.');
    }

    public function toggleStatus(Area $area): JsonResponse
    {
        $area->update(['status' => !$area->status]);
        return response()->json(['status' => $area->status]);
    }

    private function messages(): array
    {
        return [
            'name.required' => 'يرجى إدخال اسم المنطقة.',
            'name.unique' => 'اسم المنطقة موجود بالفعل.',
        ];
    }
}
