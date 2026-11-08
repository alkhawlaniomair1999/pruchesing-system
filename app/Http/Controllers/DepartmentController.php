<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\SystemOperation;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        try {
            $maxSort = (int) Department::max('sort_order');
            $department = Department::create([
                'name' => $request->department_name,
                'sort_order' => $maxSort + 1,
            ]);

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'إضافة',
                'details' => 'إضافة قسم جديد: '.$department->name,
                'status' => 'successful',
            ]);

            return redirect()->back()->with('success', 'تم إضافة القسم بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء إضافة القسم.');
        }
    }

    public function update(Request $request): RedirectResponse
    {
        try {
            Department::where('id', $request->id)->update([
                'name' => $request->newName,
            ]);

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'تعديل',
                'details' => 'تعديل قسم: '.$request->newName,
                'status' => 'successful',
            ]);

            return redirect()->back()->with('success', 'تم تحديث القسم بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث القسم.');
        }
    }

    public function destroy(int $id): RedirectResponse
    {
        try {
            $department = Department::findOrFail($id);
            $deptName = $department->name;
            $department->delete();

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'حذف',
                'details' => 'حذف قسم: '.$deptName,
                'status' => 'successful',
            ]);

            return redirect()->back()->with('success', 'تم حذف القسم بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف القسم.');
        }
    }
}
