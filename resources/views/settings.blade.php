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
            <h2 class="custom-form-title">بيانات المنشأة وترويسة التقارير</h2>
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
                           value="{{ old('email', $settings->email) }}"
                           style="width: 100%; padding: 10px; margin: 8px 0; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px;">
                </div>

                <div class="custom-form-group half-width">
                    <label for="logo">الشعار (اللوجو):</label>
                    <input type="file" id="logo" name="logo" accept="image/*"
                           style="width: 100%; padding: 8px; margin: 8px 0; border: 1px solid #ccc; border-radius: 4px; background: #fff;">
                    @if ($settings->logo)
                        <div style="margin-top: 8px; display: flex; align-items: center; gap: 12px;">
                            <span>الشعار الحالي:</span>
                            <img src="{{ asset($settings->logo) }}" alt="الشعار الحالي" style="max-height: 70px; border: 1px solid #ddd; padding: 4px; border-radius: 6px; background: #fff;">
                        </div>
                    @endif
                </div>
            </div>

            <div class="custom-form-group" style="margin-top: 15px;">
                <button type="submit">حفظ الإعدادات <i class="fa-solid fa-floppy-disk"></i></button>
            </div>
        </form>
    </div>

    <div class="custom-form-container" style="margin-top: 25px;">
        <h3 style="margin-bottom: 15px;">معاينة ترويسة التقارير الحالية:</h3>
        <div style="border: 1px dashed #999; padding: 15px; border-radius: 8px; background: #fff;">
            <style>
                .header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    border-bottom: 2px solid #000;
                    padding-bottom: 10px;
                    margin-bottom: 10px;
                }
                .company-info-right {
                    text-align: right;
                    direction: rtl;
                }
                .company-info-left {
                    text-align: left;
                    direction: ltr;
                }
                .logo img {
                    max-width: 120px;
                    height: auto;
                }
            </style>
            @include('components.report-header')
        </div>
    </div>
@endsection
