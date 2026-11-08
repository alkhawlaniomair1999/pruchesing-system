<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\SystemOperation;
use Exception;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(): \Illuminate\View\View
    {
        $settings = Setting::getSettings();

        return view('settings', compact('settings'));
    }

    public function update(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
            'establishment_name' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'cr_number' => 'nullable|string|max:50',
            'tax_number' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ]);

        try {
            $settings = Setting::getSettings();

            $data = [
                'company_name' => $request->input('company_name'),
                'establishment_name' => $request->input('establishment_name'),
                'address' => $request->input('address'),
                'cr_number' => $request->input('cr_number'),
                'tax_number' => $request->input('tax_number'),
                'phone' => $request->input('phone'),
                'email' => $request->input('email'),
            ];

            if ($request->hasFile('logo')) {
                $logoFile = $request->file('logo');
                $logoName = 'logo_'.time().'.'.$logoFile->getClientOriginalExtension();
                $logoFile->move(public_path('assets/img'), $logoName);
                $data['logo'] = 'assets/img/'.$logoName;
            }

            $settings->update($data);

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'تعديل',
                'details' => 'تعديل إعدادات النظام العامة',
                'status' => 'successful',
            ]);

            return redirect()->back()->with('success', 'تم تحديث الإعدادات بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'حدث خطأ أثناء تحديث الإعدادات: '.$e->getMessage());
        }
    }
}
