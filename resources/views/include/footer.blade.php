<footer>
    <span>{{ $appSettings->company_name ?? 'نظام إدارة المشتريات والمحاسبة' }} &mdash; جميع الحقوق محفوظة 2025 - <span id="currentYear"></span> &copy;</span>
</footer>
<script>
    var currentYear = new Date().getFullYear();
    var yearEl = document.getElementById('currentYear');
    if (yearEl) {
        yearEl.textContent = currentYear;
    }
</script>
