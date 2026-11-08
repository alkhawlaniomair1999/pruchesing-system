<?php

namespace App\Http\Controllers;

use App\Models\SystemOperation;
use App\Models\Unit;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        try {
            $unit = Unit::create([
                'name' => $request->unit_name,
            ]);

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'إضافة',
                'details' => 'إضافة وحدة قياس جديدة: '.$unit->name,
                'status' => 'successful',
            ]);

            return redirect()->back()->with('success', 'تم إضافة وحدة القياس بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء إضافة وحدة القياس.');
        }
    }

    public function update(Request $request): RedirectResponse
    {
        try {
            Unit::where('id', $request->id)->update([
                'name' => $request->newName,
            ]);

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'تعديل',
                'details' => 'تعديل وحدة قياس: '.$request->newName,
                'status' => 'successful',
            ]);

            return redirect()->back()->with('success', 'تم تحديث وحدة القياس بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث وحدة القياس.');
        }
    }

    public function destroy(int $id): RedirectResponse
    {
        try {
            $unit = Unit::findOrFail($id);
            $unitName = $unit->name;
            $unit->delete();

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'حذف',
                'details' => 'حذف وحدة قياس: '.$unitName,
                'status' => 'successful',
            ]);

            return redirect()->back()->with('success', 'تم حذف وحدة القياس بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف وحدة القياس.');
        }
    }
}
