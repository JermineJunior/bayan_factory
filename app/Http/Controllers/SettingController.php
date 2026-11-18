<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $info = Setting::first();
        return view('setting.index', compact('info'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'required|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $info = Setting::first();
        $info->name = $request->name;
        $info->email = $request->email;
        $info->location = $request->location;
        $info->phone = $request->phone;
        $info->note = $request->note;

        // حفظ الصورة إذا تم رفعها
        if ($request->hasFile('logo')) {
            // حذف الصورة القديمة إن وجدت
            if ($info->logo && file_exists(public_path('image/logo/' . $info->logo))) {
                unlink(public_path('image/logo/' . $info->logo));
            }

            // رفع الصورة الجديدة
            $file = $request->file('logo');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('image/logo'), $fileName);

            // حفظ اسم الصورة في قاعدة البيانات
            $info->logo = $fileName;
        }

        $info->save();
        return back()->with('success_created', 'تم التحديث بنجاج');
    }
}
