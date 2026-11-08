<div class="sidebar" id="sidebar">
    <h3>القائمة الجانبية</h3>

    <p class="welcome-message"><i class="fa-solid fa-user-shield"></i> مرحباً: {{ Auth::user()->name }}</p>
    <ul>
        <li><a href="{{ url('init') }}" class="{{ request()->is('init*') ? 'active' : '' }}"><i class="fa-solid fa-gear"></i>التهيئة</a></li>
        <li><a href="{{ url('settings') }}" class="{{ request()->is('settings*') ? 'active' : '' }}"><i class="fa-solid fa-sliders"></i>التهيئة العامة</a></li>
        <li><a href="{{ url('account-transfers') }}" class="{{ request()->is('account-transfers*') ? 'active' : '' }}"><i class="fa-solid fa-right-left"></i>تحويل بين الحسابات</a></li>
        <li><a href="{{ url('supplier') }}" class="{{ request()->is('supplier*') ? 'active' : '' }}"><i class="fa-solid fa-truck"></i>التوريد</a></li>
        <li><a href="{{ url('pay') }}" class="{{ request()->is('pay*') ? 'active' : '' }}"><i class="fa-solid fa-hand-holding-dollar"></i>قيد تسديد</a></li>
        <li><a href="{{ url('receipt') }}" class="{{ request()->is('receipt*') ? 'active' : '' }}"><i class="fas fa-file-invoice-dollar"></i>سند قبض</a></li>
        <li><a href="{{ url('details') }}" class="{{ request()->is('details*') ? 'active' : '' }}"><i class="fa-solid fa-calendar-check"></i>التسجيل اليومي</a></li>
        <li><a href="{{ url('casher_proc') }}" class="{{ request()->is('casher_proc*') ? 'active' : '' }}"><i class="fa-solid fa-cash-register"></i>عمليات الكاشير</a></li>
        <li><a href="{{ url('invoices') }}" class="{{ request()->is('invoices*') ? 'active' : '' }}"><i class="fa-solid fa-file-invoice-dollar"></i>فاتورة ضريبية</a></li>
        <li><a href="{{ url('inventory') }}" class="{{ request()->is('inventory*') ? 'active' : '' }}"><i class="fas fa-box"></i>المخزون</a></li>
        <li><a href="{{ url('reports') }}" class="{{ request()->is('reports*') ? 'active' : '' }}"><i class="fa fa-chart-bar"></i>التقارير</a></li>
        <li><a href="{{ url('emps') }}" class="{{ request()->is('emps*') ? 'active' : '' }}"><i class="fas fa-users"></i>الموظفين</a></li>
        <li><a href="{{ url('users') }}" class="{{ request()->is('users*') ? 'active' : '' }}"><i class="fa-solid fa-circle-user"></i>المستخدمين</a></li>
    </ul>
</div>
