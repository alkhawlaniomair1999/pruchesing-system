@extends('include.app')


@section('title')
    الرئيسية
@endsection

@section('page')
    الصفحة الرئيسية
@endsection
@section('main')
    <div style="max-width: 1100px; margin: 0 auto;">
        <div style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%); color: #fff; padding: 28px 32px; border-radius: 14px; margin-bottom: 24px; box-shadow: 0 4px 15px rgba(37, 99, 235, 0.2);">
            <h2 style="margin: 0 0 8px 0; font-size: 24px;">مرحباً بك، {{ Auth::user()->name }} 👋</h2>
            <p style="margin: 0; opacity: 0.9; font-size: 15px;">{{ $appSettings->company_name ?? 'نظام إدارة المشتريات والمحاسبة' }} — اختر القسم المطلوب للبدء السريع</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px;">
            <a href="{{ url('details') }}" style="background: #fff; padding: 22px; border-radius: 12px; border: 1px solid #e2e8f0; text-decoration: none; color: #0f172a; box-shadow: 0 2px 6px rgba(15,23,42,0.04); display: flex; flex-direction: column; align-items: center; gap: 10px;">
                <i class="fa-solid fa-calendar-check" style="font-size: 30px; color: #2563eb;"></i>
                <span style="font-weight: 700; font-size: 16px;">التسجيل اليومي</span>
            </a>
            <a href="{{ url('casher_proc') }}" style="background: #fff; padding: 22px; border-radius: 12px; border: 1px solid #e2e8f0; text-decoration: none; color: #0f172a; box-shadow: 0 2px 6px rgba(15,23,42,0.04); display: flex; flex-direction: column; align-items: center; gap: 10px;">
                <i class="fa-solid fa-cash-register" style="font-size: 30px; color: #16a34a;"></i>
                <span style="font-weight: 700; font-size: 16px;">عمليات الكاشير</span>
            </a>
            <a href="{{ url('inventory') }}" style="background: #fff; padding: 22px; border-radius: 12px; border: 1px solid #e2e8f0; text-decoration: none; color: #0f172a; box-shadow: 0 2px 6px rgba(15,23,42,0.04); display: flex; flex-direction: column; align-items: center; gap: 10px;">
                <i class="fas fa-box" style="font-size: 30px; color: #d97706;"></i>
                <span style="font-weight: 700; font-size: 16px;">المخزون</span>
            </a>
            <a href="{{ url('reports') }}" style="background: #fff; padding: 22px; border-radius: 12px; border: 1px solid #e2e8f0; text-decoration: none; color: #0f172a; box-shadow: 0 2px 6px rgba(15,23,42,0.04); display: flex; flex-direction: column; align-items: center; gap: 10px;">
                <i class="fa fa-chart-bar" style="font-size: 30px; color: #7c3aed;"></i>
                <span style="font-weight: 700; font-size: 16px;">التقارير</span>
            </a>
            <a href="{{ url('supplier') }}" style="background: #fff; padding: 22px; border-radius: 12px; border: 1px solid #e2e8f0; text-decoration: none; color: #0f172a; box-shadow: 0 2px 6px rgba(15,23,42,0.04); display: flex; flex-direction: column; align-items: center; gap: 10px;">
                <i class="fa-solid fa-truck" style="font-size: 30px; color: #0891b2;"></i>
                <span style="font-weight: 700; font-size: 16px;">التوريد</span>
            </a>
            <a href="{{ url('pay') }}" style="background: #fff; padding: 22px; border-radius: 12px; border: 1px solid #e2e8f0; text-decoration: none; color: #0f172a; box-shadow: 0 2px 6px rgba(15,23,42,0.04); display: flex; flex-direction: column; align-items: center; gap: 10px;">
                <i class="fa-solid fa-hand-holding-dollar" style="font-size: 30px; color: #dc2626;"></i>
                <span style="font-weight: 700; font-size: 16px;">قيد تسديد</span>
            </a>
            <a href="{{ url('account-transfers') }}" style="background: #fff; padding: 22px; border-radius: 12px; border: 1px solid #e2e8f0; text-decoration: none; color: #0f172a; box-shadow: 0 2px 6px rgba(15,23,42,0.04); display: flex; flex-direction: column; align-items: center; gap: 10px;">
                <i class="fa-solid fa-right-left" style="font-size: 30px; color: #4f46e5;"></i>
                <span style="font-weight: 700; font-size: 16px;">تحويل بين الحسابات</span>
            </a>
            <a href="{{ url('init') }}" style="background: #fff; padding: 22px; border-radius: 12px; border: 1px solid #e2e8f0; text-decoration: none; color: #0f172a; box-shadow: 0 2px 6px rgba(15,23,42,0.04); display: flex; flex-direction: column; align-items: center; gap: 10px;">
                <i class="fa-solid fa-gear" style="font-size: 30px; color: #475569;"></i>
                <span style="font-weight: 700; font-size: 16px;">التهيئة</span>
            </a>
        </div>
    </div>
@endsection
