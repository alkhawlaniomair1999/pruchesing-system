@extends('include.app')
@section('title')
    التهيئة العامة
@endsection

@section('page')
    التهيئة العامة وإعدادات الترويسة
@endsection

@section('main')
    @if (session('success'))
        <div class="alert alert-success" id="success-alert">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" id="error-alert">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" id="error-alert">
            <ul style="margin: 0; padding-right: 20px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="custom-form-container">
        <div class="custom-form-header">
            <h2 class="custom-form-title">
                <i class="fa-solid fa-sliders" style="color: var(--primary);"></i>
                بيانات المنشأة وترويسة التقارير
            </h2>
        </div>

        <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="custom-form-fields">
                <div class="custom-form-group half-width">
                    <label for="company_name">اسم المطعم / العلامة التجارية (يظهر كعنوان رئيسي في الترويسة):</label>
                    <input type="text" id="company_name" name="company_name"
                           value="{{ old('company_name', $settings->company_name) }}" required>
                </div>

                <div class="custom-form-group half-width">
                    <label for="establishment_name">اسم المؤسسة / الشركة:</label>
                    <input type="text" id="establishment_name" name="establishment_name"
                           value="{{ old('establishment_name', $settings->establishment_name) }}">
                </div>

                <div class="custom-form-group half-width">
                    <label for="tax_number">الرقم الضريبي:</label>
                    <input type="text" id="tax_number" name="tax_number"
                           value="{{ old('tax_number', $settings->tax_number) }}">
                </div>

                <div class="custom-form-group half-width">
                    <label for="cr_number">رقم السجل التجاري:</label>
                    <input type="text" id="cr_number" name="cr_number"
                           value="{{ old('cr_number', $settings->cr_number) }}">
                </div>

                <div class="custom-form-group half-width">
                    <label for="address">العنوان:</label>
                    <input type="text" id="address" name="address"
                           value="{{ old('address', $settings->address) }}">
                </div>

                <div class="custom-form-group half-width">
                    <label for="phone">رقم الهاتف:</label>
                    <input type="text" id="phone" name="phone"
                           value="{{ old('phone', $settings->phone) }}">
                </div>

                <div class="custom-form-group half-width">
                    <label for="email">البريد الإلكتروني:</label>
                    <input type="email" id="email" name="email"
                           value="{{ old('email', $settings->email) }}">
                </div>

                <div class="custom-form-group half-width">
                    <label for="logo">الشعار (اللوجو):</label>
                    <input type="file" id="logo" name="logo" accept="image/*">
                    @if ($settings->logo)
                        <div style="margin-top: 10px; display: flex; align-items: center; gap: 12px;">
                            <span style="font-size: 13px; color: var(--text-muted); font-weight: 600;">الشعار الحالي:</span>
                            <img src="{{ asset($settings->logo) }}" alt="الشعار الحالي"
                                 style="max-height: 68px; border: 1px solid var(--border-color); padding: 4px; border-radius: 8px; background: #fff;">
                        </div>
                    @endif
                </div>
            </div>

            <div class="custom-form-group" style="margin-top: 12px;">
                <button type="submit">حفظ الإعدادات <i class="fa-solid fa-floppy-disk"></i></button>
            </div>
        </form>
    </div>

    <div class="custom-form-container">
        <div class="custom-form-header">
            <h3 class="custom-form-title" style="font-size: 17px;">
                <i class="fa-solid fa-eye" style="color: var(--primary);"></i>
                معاينة ترويسة التقارير الحالية
            </h3>
        </div>
        <div style="border: 1px dashed #cbd5e1; padding: 18px; border-radius: 10px; background: #ffffff;">
            @include('components.report-header')
        </div>
    </div>
@endsection
