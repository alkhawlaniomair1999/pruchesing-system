<div class="header">
    <div class="company-info company-info-right">
        <h2 style="margin: 0 0 5px 0;">{{ $appSettings->company_name ?? 'مطعم الجمار الرابع لتقديم الوجبات' }}</h2>
        @if (!empty($appSettings->establishment_name) && $appSettings->establishment_name !== ($appSettings->company_name ?? ''))
            <p style="margin: 0 0 3px 0; font-size: 13px; font-weight: bold;">{{ $appSettings->establishment_name }}</p>
        @endif
        <p style="margin: 0; font-size: 13px;">{{ $appSettings->address ?? 'ابو عريش - حي الروضة - شارع الامير محمد بن ناصر' }}</p>
        @if (!empty($appSettings->phone))
            <p style="margin: 0; font-size: 12px;">هاتف: {{ $appSettings->phone }}</p>
        @endif
    </div>
    <div class="logo">
        <img src="{{ $appSettings->logo_url ?? asset('assets/img/jammar2.png') }}" alt="Logo" style="max-height: 85px; max-width: 130px; object-fit: contain;">
    </div>
    <div class="company-info company-info-left">
        @if (!empty($appSettings->cr_number))
            <p style="margin: 0 0 3px 0; font-size: 13px;">سجل تجاري رقم {{ $appSettings->cr_number }}</p>
        @endif
        @if (!empty($appSettings->tax_number))
            <p style="margin: 0; font-size: 13px;">الرقم الضريبي {{ $appSettings->tax_number }}</p>
        @endif
    </div>
</div>
