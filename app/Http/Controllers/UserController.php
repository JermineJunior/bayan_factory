<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\Branch;
use App\Models\Representative;
use App\Models\Tree4;

class UserController extends Controller
{
    public function index(): View
    {
        // $users = User::whereHas('branches', function ($query) {
        //     $query->where('branch_id', session('branch_id'));
        // })->where('id', '!=', 1)->get();
        $users = User::where('id', '!=', 1)->where('id', '!=', 1)->get();
        return view('user.index', compact('users'));
    }

    public function create(): View
    {
        $roles = Role::select('name', 'id')->get();
        $branches = Branch::whereStatus(1)->get();
        $representatives = Tree4::where('tree3_code', '1206')->get();
        return view('user.create', compact('roles', 'branches', 'representatives'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        try {
            DB::beginTransaction();
            $user = User::create([
                'name' => $request->name,
                'username' => $request->username,
                'password' => bcrypt($request->password),
                'representative_id' => $request->representative_id,
            ]);
            foreach ($request->branch as $branch) {
                $user->branches()->syncWithoutDetaching([$branch]);
            }

            // تحديث الصلاحية
            if ($request->filled('roles_name')) {
                $role = Role::find($request->roles_name);

                if ($role) {
                    // حذف الأدوار القديمة وتعيين الدور الجديد
                    $user->syncRoles($role);
                }
            }

            DB::commit();
            return redirect()->route('user.index')->with('success_created', 'تم اضافة المستخدم بنجاح');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('user.index')->withErrors('حدث خطأ اثناء الاضافة');
        }
    }

    public function edit(User $user): View
    {
        $roles = Role::select('id', 'name')->get();
        $branches = Branch::whereStatus(1)->get();
        $representatives = Tree4::where('tree3_code', '1206')->get();
        return view('user.edit', compact('user', 'roles', 'branches', 'representatives'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        try {
            DB::beginTransaction();

            // تحديث بيانات المستخدم
            $user->update([
                'name' => $request->name,
                'username' => $request->username,
                'representative_id' => $request->representative_id,
            ]);

            if ($request->filled('password')) {
                // التحقق مما إذا كانت كلمة المرور مملوءة فقط
                $user->update(['password' => Hash::make($request->password)]);
            }

            // تحديث الصلاحية
            if ($request->filled('roles_name')) {
                $role = Role::find($request->roles_name);

                if ($role) {
                    // حذف الأدوار القديمة وتعيين الدور الجديد
                    $user->syncRoles($role);
                }
            }

            foreach ($request->branch as $branch) {
                $user->branches()->syncWithoutDetaching([$branch]);
            }
            DB::commit();

            return redirect()->route('user.index')->with('success_updated', 'تم تعديل البيانات بنجاح');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('user.index')->withErrors('حدث خطأ أثناء التعديل');
        }
    }

    public function destroy(User $user): RedirectResponse
    {
        try {
            DB::beginTransaction();
            $user->delete();
            DB::commit();
            return redirect()->route('user.index')->with('success_deleted', 'تم حذف المستخدم بنجاح');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('user.index')->withErrors('حدث خطأ اثناء الحذف');
        }
    }

    public function password_reset(Request $request)
    {
        // التحقق من وجود user_id
        $this->validate(
            request: $request,
            rules: [
                'user_id' => 'required|exists:users,id',
            ],
        );

        $id = $request->user_id;
        $user = User::find($id);

        if ($user) {
            // تعيين كلمة المرور الجديدة
            $user->password = Hash::make(123456789);
            $user->save();

            // يمكنك إضافة إرسال بريد إلكتروني للمستخدم في حال أردت إبلاغه
            // Mail::to($user->email)->send(new PasswordResetMail($newPassword));

            return response()->json(
                [
                    'message' => 'تم إعادة تعيين كلمة المرور بنجاح.',
                ],
                200,
            );
        }

        return response()->json(
            [
                'message' => 'المستخدم غير موجود.',
            ],
            404,
        );
    }

    public function trashed_users(): View
    {
        $users = User::onlyTrashed()->get();
        return view('user.trashed', compact('users'));
    }

    public function restore(Request $request): RedirectResponse
    {
        $this->validate(
            request: $request,
            rules: [
                'restore_id' => 'required|exists:users,id',
            ],
        );

        $id = $request->restore_id;
        User::withTrashed()->find($id)->restore();
        return redirect()->route('user.index')->with('success', 'تم استعادة المستخدم من القائمة المهملة');
    }

    public function force_delete(Request $request): RedirectResponse
    {
        $this->validate(
            request: $request,
            rules: [
                'force_delete_id' => 'required|exists:users,id',
            ],
        );

        $id = $request->force_delete_id;
        User::withTrashed()->find($id)->forceDelete();
        return redirect()->route('user.trashed_users')->with('success_deleted', 'تم حذف المستخدم نهائيا ');
    }

    public function toggleStatus(User $user): JsonResponse
    {
        $user->update(['status' => !$user->status]);
        return response()->json(['status' => $user->status]);
    }

    public function profile(): View
    {
        $user = User::whereId(Auth::id())->first();
        return view('user.profile', compact('user'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = User::find(Auth::id());

        $this->validate($request, [
            'name' => 'required',
            'username' => ['required', Rule::unique('users')->ignore($user)],
            'password' => 'same:password_confirmation',
        ]);

        $user->name = $request->name;
        $user->username = $request->username;
        if ($request->password) {
            $user->password = Hash::make($request->password);
        }
        $user->save();
        Session()->flash('success');
        return back();
    }

    public function checkUserName(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $exists = User::whereHas('branches', function ($query) {
            $query->where('branch_id', session('branch_id'));
        })
            ->where('username', $request->username)
            ->where('id', '!=', $id)
            ->exists(); // تحقق من وجود الباركود في قاعدة البيانات
        return response()->json(['isUnique' => !$exists]);
    }
}
