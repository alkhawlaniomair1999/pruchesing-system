@extends('include.app')
@section('title')
    النسخ الاحتياطي لقاعدة البيانات
@endsection

@section('page')
    النسخ الاحتياطي وتصدير واستيراد قاعدة البيانات
@endsection

@section('main')
    @php
        $formatBytes = static function (int $bytes): string {
            if ($bytes >= 1048576) {
                return number_format($bytes / 1048576, 2).' MB';
            }
            if ($bytes >= 1024) {
                return number_format($bytes / 1024, 2).' KB';
            }

            return $bytes.' B';
        };
    @endphp

    <style>
        .backup-wrapper {
            max-width: 1240px;
            margin: 0 auto;
            padding-bottom: 28px;
        }

        .backup-hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #0f766e 100%);
            color: #ffffff;
            border-radius: 14px;
            padding: 20px 24px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.16);
        }

        .backup-hero h2 {
            margin: 0 0 5px 0;
            font-size: 20px;
            font-weight: 800;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .backup-hero p {
            margin: 0;
            font-size: 13.5px;
            color: #e2e8f0;
        }

        .backup-hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .backup-hero-btn {
            border: none;
            border-radius: 8px;
            padding: 10px 16px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }

        .backup-hero-btn:hover {
            transform: translateY(-1px);
            opacity: 0.94;
        }

        .backup-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .backup-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }

        .backup-kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            flex-shrink: 0;
        }

        .kpi-blue { background: #dbeafe; color: #1d4ed8; }
        .kpi-emerald { background: #dcfce7; color: #15803d; }
        .kpi-purple { background: #f3e8ff; color: #7e22ce; }
        .kpi-amber { background: #fef3c7; color: #b45309; }

        .backup-kpi-info span {
            display: block;
            font-size: 12.5px;
            color: #64748b;
            font-weight: 600;
        }

        .backup-kpi-info strong {
            font-size: 17px;
            color: #0f172a;
            font-weight: 800;
        }

        .backup-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
            gap: 16px;
            margin-bottom: 18px;
        }

        .backup-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        }

        .backup-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding-bottom: 12px;
            margin-bottom: 14px;
            border-bottom: 1.5px solid #f1f5f9;
        }

        .backup-card-header h3 {
            margin: 0;
            font-size: 16.5px;
            font-weight: 800;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .backup-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 12px;
        }

        .backup-field label {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin: 0;
        }

        .backup-field input[type="text"],
        .backup-field input[type="file"] {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13.5px;
            box-sizing: border-box;
            background: #f8fafc;
        }

        .backup-tables-picker {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 12px;
            background: #f8fafc;
            margin-bottom: 14px;
        }

        .backup-tables-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 6px;
            max-height: 170px;
            overflow-y: auto;
            margin-top: 8px;
            padding: 6px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .backup-table-checkbox {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            color: #1e293b;
            cursor: pointer;
            padding: 3px 5px;
            border-radius: 4px;
        }

        .backup-table-checkbox:hover {
            background: #eff6ff;
        }

        .backup-btn-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .backup-btn {
            flex: 1;
            min-width: 150px;
            border: none;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 13.5px;
            font-weight: 700;
            color: #ffffff;
            cursor: pointer;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 7px;
        }

        .backup-btn-primary { background: linear-gradient(135deg, #2563eb, #1d4ed8); }
        .backup-btn-success { background: linear-gradient(135deg, #16a34a, #15803d); }
        .backup-btn-danger { background: linear-gradient(135deg, #dc2626, #b91c1c); }

        .backup-warning-box {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-right: 4px solid #d97706;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 12.5px;
            color: #92400e;
            margin-bottom: 12px;
            line-height: 1.6;
        }

        .backup-confirm-check {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 14px;
            font-size: 13px;
            font-weight: 700;
            color: #7f1d1d;
            cursor: pointer;
        }

        .backup-table-wrap {
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }

        .backup-data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0 !important;
            font-size: 13.5px;
        }

        .backup-data-table thead th {
            background: #1d4ed8 !important;
            color: #ffffff !important;
            font-weight: 700;
            padding: 12px 11px;
            border-bottom: 2px solid #1e3a8a;
            border-left: 1px solid rgba(255, 255, 255, 0.16);
            white-space: nowrap;
        }

        .backup-data-table tbody td {
            padding: 10px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .backup-data-table tbody tr:hover {
            background: #f8fafc;
        }

        .backup-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .badge-manual { background: #dbeafe; color: #1e40af; }
        .badge-safety { background: #fef3c7; color: #92400e; }
        .badge-engine { background: #f1f5f9; color: #334155; }

        .backup-row-actions {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .backup-action-btn {
            border: none;
            border-radius: 6px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 700;
            color: #ffffff;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
    </style>

    <div class="backup-wrapper">
        @if (session('success'))
            <div class="alert alert-success" id="success-alert" style="border-radius: 10px; margin-bottom: 14px;">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger" id="error-alert" style="border-radius: 10px; margin-bottom: 14px;">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" style="border-radius: 10px; margin-bottom: 14px;">
                <ul style="margin: 0; padding-right: 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- الشريط العلوي --}}
        <div class="backup-hero">
            <div>
                <h2><i class="fa-solid fa-database"></i> إدارة النسخ الاحتياطي لقاعدة البيانات</h2>
                <p>إنشاء نسخ احتياطية آمنة، تصدير ملفات SQL لجهازك، واستيراد أو استعادة قاعدة البيانات بسهولة وأمان</p>
            </div>
            <div class="backup-hero-actions">
                <form action="{{ route('database.backup.store') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="backup-hero-btn" style="background: #2563eb; color: #fff;">
                        <i class="fa-solid fa-floppy-disk"></i> نسخة احتياطية سريعة الآن
                    </button>
                </form>
                <form action="{{ route('database.backup.export') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="backup-hero-btn" style="background: #16a34a; color: #fff;">
                        <i class="fa-solid fa-file-export"></i> تصدير وتحميل فوري (.sql)
                    </button>
                </form>
            </div>
        </div>

        {{-- بطاقات إحصائيات قاعدة البيانات --}}
        <div class="backup-kpi-grid">
            <div class="backup-kpi-card">
                <span class="backup-kpi-icon kpi-blue"><i class="fa-solid fa-server"></i></span>
                <div class="backup-kpi-info">
                    <span>قاعدة البيانات النشطة</span>
                    <strong style="direction: ltr; display: inline-block;">{{ $stats['database_name'] }}</strong>
                </div>
            </div>
            <div class="backup-kpi-card">
                <span class="backup-kpi-icon kpi-purple"><i class="fa-solid fa-table"></i></span>
                <div class="backup-kpi-info">
                    <span>عدد الجداول / السجلات</span>
                    <strong>{{ $stats['tables_count'] }} جدول ({{ number_format($stats['total_rows']) }} سجل)</strong>
                </div>
            </div>
            <div class="backup-kpi-card">
                <span class="backup-kpi-icon kpi-emerald"><i class="fa-solid fa-hard-drive"></i></span>
                <div class="backup-kpi-info">
                    <span>حجم قاعدة البيانات</span>
                    <strong style="direction: ltr; display: inline-block;">{{ $formatBytes($stats['database_size_bytes']) }}</strong>
                </div>
            </div>
            <div class="backup-kpi-card">
                <span class="backup-kpi-icon kpi-amber"><i class="fa-solid fa-box-archive"></i></span>
                <div class="backup-kpi-info">
                    <span>النسخ المحفوظة بالسيرفر</span>
                    <strong>{{ $stats['backups_count'] }} نسخة ({{ $formatBytes($stats['backups_size_bytes']) }})</strong>
                </div>
            </div>
        </div>

        {{-- بطاقتا الإنشاء/التصدير والاستيراد --}}
        <div class="backup-actions-grid">
            {{-- 1. إنشاء نسخة احتياطية أو تصديرها --}}
            <div class="backup-card">
                <div class="backup-card-header">
                    <h3><i class="fa-solid fa-cloud-arrow-down" style="color: #2563eb;"></i> إنشاء نسخة احتياطية وتصدير (SQL)</h3>
                </div>

                <form id="backupExportForm" method="POST" action="{{ route('database.backup.store') }}">
                    @csrf
                    <div class="backup-field">
                        <label for="backup_label">ملاحظة / اسم مختصر للنسخة (اختياري - أحرف إنجليزية وأرقام):</label>
                        <input type="text" id="backup_label" name="label" value="{{ old('label') }}"
                            placeholder="مثال: before_closing_dec_2026">
                    </div>

                    <div class="backup-tables-picker">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <label style="font-size: 13px; font-weight: 700; color: #334155; margin: 0;">
                                <input type="checkbox" id="toggleCustomTables" onchange="toggleTablesPicker(this.checked)">
                                تحديد جداول معينة فقط (اتركه غير محدد لتصدير كامل قاعدة البيانات)
                            </label>
                            <div id="tablesBulkButtons" style="display: none; gap: 8px;">
                                <button type="button" onclick="setAllBackupTables(true)" style="background: none; border: none; color: #2563eb; font-size: 12px; font-weight: 700; cursor: pointer;">تحديد الكل</button>
                                <button type="button" onclick="setAllBackupTables(false)" style="background: none; border: none; color: #64748b; font-size: 12px; font-weight: 700; cursor: pointer;">إلغاء الكل</button>
                            </div>
                        </div>
                        <div id="customTablesList" class="backup-tables-list" style="display: none;">
                            @foreach ($tablesInfo as $tbl)
                                <label class="backup-table-checkbox">
                                    <input type="checkbox" class="backup-tbl-cb" name="tables[]" value="{{ $tbl['name'] }}" disabled>
                                    <span style="direction: ltr;">{{ $tbl['name'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="backup-btn-row">
                        <button type="submit" class="backup-btn backup-btn-primary"
                            onclick="setBackupFormAction('{{ route('database.backup.store') }}')">
                            <i class="fa-solid fa-floppy-disk"></i> حفظ نسخة بالسيرفر
                        </button>
                        <button type="submit" class="backup-btn backup-btn-success"
                            onclick="setBackupFormAction('{{ route('database.backup.export') }}')">
                            <i class="fa-solid fa-download"></i> تصدير وتحميل (.sql)
                        </button>
                    </div>
                </form>
            </div>

            {{-- 2. استيراد قاعدة بيانات من ملف SQL --}}
            <div class="backup-card">
                <div class="backup-card-header">
                    <h3><i class="fa-solid fa-file-import" style="color: #dc2626;"></i> استيراد / استعادة قاعدة البيانات (.sql)</h3>
                </div>

                <div class="backup-warning-box">
                    <i class="fa-solid fa-shield-halved"></i>
                    <strong>تنبيه أمان تلقائي:</strong> سيقوم النظام تلقائياً بأخذ <strong>نسخة أمان احتياطية</strong> من قاعدة البيانات الحالية قبل استيراد الملف المرفوع، حتى تتمكن من الرجوع للوضع السابق في أي وقت.
                </div>

                <form action="{{ route('database.backup.import') }}" method="POST" enctype="multipart/form-data"
                    onsubmit="return confirm('تحذير: سيؤدي الاستيراد إلى استبدال البيانات الحالية بمحتوى ملف SQL المرفوع (بعد حفظ نسخة أمان تلقائية). هل تريد المتابعة؟');">
                    @csrf
                    <div class="backup-field">
                        <label for="backup_file">اختر ملف النسخة الاحتياطية (بصيغة .sql بحد أقصى 50 ميجابايت):</label>
                        <input type="file" id="backup_file" name="backup_file" accept=".sql" required>
                    </div>

                    <label class="backup-confirm-check">
                        <input type="checkbox" name="confirm_restore" value="1" required style="margin-top: 3px;">
                        <span>أؤكد رغبتي في استيراد الملف واستبدال بيانات الجداول الواردة فيه.</span>
                    </label>

                    <button type="submit" class="backup-btn backup-btn-danger" style="width: 100%;">
                        <i class="fa-solid fa-upload"></i> استيراد واستعادة الملف الآن
                    </button>
                </form>
            </div>
        </div>

        {{-- جدول النسخ الاحتياطية المحفوظة على السيرفر --}}
        <div class="backup-card" style="margin-bottom: 18px;">
            <div class="backup-card-header">
                <h3><i class="fa-solid fa-clock-rotate-left" style="color: #0f766e;"></i> النسخ الاحتياطية المحفوظة على السيرفر ({{ count($backups) }})</h3>
            </div>

            <div class="backup-table-wrap">
                <table class="backup-data-table" id="saved-backups-table">
                    <thead>
                        <tr>
                            <th style="width: 48px;">#</th>
                            <th>اسم ملف النسخة</th>
                            <th style="width: 155px;">النوع</th>
                            <th style="width: 165px;">تاريخ الإنشاء</th>
                            <th style="width: 110px;">الحجم</th>
                            <th style="width: 240px;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($backups as $idx => $bk)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td style="direction: ltr; font-weight: 700; text-align: left;">{{ $bk['filename'] }}</td>
                                <td>
                                    @if ($bk['is_safety'])
                                        <span class="backup-badge badge-safety"><i class="fa-solid fa-shield"></i> نسخة أمان تلقائية</span>
                                    @else
                                        <span class="backup-badge badge-manual"><i class="fa-solid fa-database"></i> نسخة احتياطية</span>
                                    @endif
                                </td>
                                <td style="direction: ltr;">{{ $bk['modified_at'] }}</td>
                                <td style="direction: ltr; font-weight: 700;">{{ $formatBytes($bk['size_bytes']) }}</td>
                                <td>
                                    <div class="backup-row-actions">
                                        <a href="{{ route('database.backup.download', $bk['filename']) }}"
                                            class="backup-action-btn" style="background: #16a34a;">
                                            <i class="fa-solid fa-download"></i> تحميل
                                        </a>
                                        <form action="{{ route('database.backup.restore', $bk['filename']) }}" method="POST" style="margin: 0;"
                                            onsubmit="return confirm('هل أنت متأكد من استعادة النسخة ({{ $bk['filename'] }})؟ سيتم حفظ نسخة أمان من الوضع الحالي أولاً.');">
                                            @csrf
                                            <button type="submit" class="backup-action-btn" style="background: #d97706;">
                                                <i class="fa-solid fa-rotate-left"></i> استعادة
                                            </button>
                                        </form>
                                        <form action="{{ route('database.backup.destroy', $bk['filename']) }}" method="POST" style="margin: 0;"
                                            onsubmit="return confirm('هل تريد حذف ملف النسخة ({{ $bk['filename'] }}) نهائياً من السيرفر؟');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="backup-action-btn" style="background: #dc2626;">
                                                <i class="fa-solid fa-trash"></i> حذف
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 26px; text-align: center; color: #64748b;">
                                    <i class="fa-solid fa-box-open" style="font-size: 24px; display: block; margin-bottom: 8px;"></i>
                                    لا توجد نسخ احتياطية محفوظة حتى الآن. يمكنك إنشاء أول نسخة احتياطية من الأعلى.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- جدول تفاصيل جداول قاعدة البيانات --}}
        <div class="backup-card">
            <div class="backup-card-header" style="cursor: pointer;" onclick="toggleDbTablesPreview()">
                <h3><i class="fa-solid fa-list-check" style="color: #4338ca;"></i> تفاصيل جداول قاعدة البيانات ({{ count($tablesInfo) }} جدول)</h3>
                <span id="dbTablesToggleLabel" style="font-size: 13px; color: #2563eb; font-weight: 700;">
                    <i class="fa-solid fa-chevron-down"></i> عرض / إخفاء التفاصيل
                </span>
            </div>

            <div id="dbTablesPreviewContainer" style="display: none;">
                <input type="text" class="search-input" placeholder="بحث في أسماء الجداول..."
                    onkeyup="searchTable(this, 'db-tables-info-table')" style="margin-bottom: 10px;">
                <div class="backup-table-wrap" style="max-height: 400px; overflow-y: auto;">
                    <table class="backup-data-table" id="db-tables-info-table">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>اسم الجدول</th>
                                <th>عدد السجلات (تقريبي)</th>
                                <th>الحجم</th>
                                <th>المحرك</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tablesInfo as $tIdx => $tbl)
                                <tr>
                                    <td>{{ $tIdx + 1 }}</td>
                                    <td style="direction: ltr; font-weight: 700; text-align: left;">{{ $tbl['name'] }}</td>
                                    <td>{{ number_format($tbl['rows']) }}</td>
                                    <td style="direction: ltr;">{{ $formatBytes($tbl['size_bytes']) }}</td>
                                    <td><span class="backup-badge badge-engine">{{ $tbl['engine'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        function setBackupFormAction(actionUrl) {
            const form = document.getElementById('backupExportForm');
            if (form) {
                form.action = actionUrl;
            }
        }

        function toggleTablesPicker(show) {
            const list = document.getElementById('customTablesList');
            const bulkBtns = document.getElementById('tablesBulkButtons');
            const checkboxes = document.querySelectorAll('.backup-tbl-cb');

            if (list) list.style.display = show ? 'grid' : 'none';
            if (bulkBtns) bulkBtns.style.display = show ? 'flex' : 'none';

            checkboxes.forEach((cb) => {
                cb.disabled = !show;
                if (show && !cb.checked) {
                    cb.checked = true;
                }
            });
        }

        function setAllBackupTables(checked) {
            document.querySelectorAll('.backup-tbl-cb').forEach((cb) => {
                cb.checked = checked;
            });
        }

        function toggleDbTablesPreview() {
            const container = document.getElementById('dbTablesPreviewContainer');
            if (!container) return;
            container.style.display = container.style.display === 'none' ? 'block' : 'none';
        }
    </script>
@endsection
