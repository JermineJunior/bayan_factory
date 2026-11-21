<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ProductRecipeService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    public function index(): View
    {
        $services = Service::orderBy('name')->get();

        return view('service.index', compact('services'));
    }

    public function create(): View
    {
        return view('service.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:services,name',
            'price' => 'required|numeric|min:0',
        ]);

        Service::create([
            'name' => $request->name,
            'price' => $request->price,
            'status' => 1,
        ]);

        return redirect()->route('service.index')->with('success_created', 'تمت إضافة الخدمة بنجاح');
    }

    public function edit(Service $service): View
    {
        return view('service.edit', compact('service'));
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('services', 'name')->ignore($service->id),
            ],
            'price' => 'required|numeric|min:0',
        ]);

        $service->update([
            'name' => $request->name,
            'price' => $request->price,
        ]);

        return redirect()->route('service.index')->with('success_updated', 'تم تحديث الخدمة بنجاح');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $used = ProductRecipeService::where('service_id', $service->id)->exists();

        if ($used) {
            return back()->with('error', 'لا يمكن حذف الخدمة لأنها مستخدمة في وصفة إنتاج. يمكنك تعطيلها بدلاً من الحذف.');
        }

        $service->delete();

        return back()->with('success_deleted', 'تم حذف الخدمة بنجاح');
    }

    public function toggleStatus(Service $service): RedirectResponse
    {
        $service->update(['status' => !$service->status]);

        return back()->with('success_updated', 'تم تحديث حالة الخدمة بنجاح');
    }
}
