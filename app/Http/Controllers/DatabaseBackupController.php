<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateDatabaseBackupRequest;
use App\Http\Requests\ImportDatabaseBackupRequest;
use App\Models\SystemOperation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use PDO;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class DatabaseBackupController extends Controller
{
    /**
     * عرض واجهة إدارة النسخ الاحتياطي وتصدير واستيراد قاعدة البيانات.
     */
    public function index(): View
    {
        $dbName = (string) DB::connection()->getDatabaseName();
        $tablesInfo = $this->getDatabaseTablesInfo($dbName);
        $backups = $this->listSavedBackups();

        $stats = [
            'database_name' => $dbName,
            'tables_count' => count($tablesInfo),
            'total_rows' => array_sum(array_column($tablesInfo, 'rows')),
            'database_size_bytes' => array_sum(array_column($tablesInfo, 'size_bytes')),
            'backups_count' => count($backups),
            'backups_size_bytes' => array_sum(array_column($backups, 'size_bytes')),
        ];

        return view('database_backup', compact('tablesInfo', 'backups', 'stats'));
    }

    /**
     * إنشاء نسخة احتياطية وحفظها في مجلد النسخ الاحتياطية بالسيرفر.
     */
    public function store(CreateDatabaseBackupRequest $request): RedirectResponse
    {
        try {
            @set_time_limit(300);

            $validated = $request->validated();
            $selectedTables = $validated['tables'] ?? [];
            $label = $this->sanitizeLabel((string) ($validated['label'] ?? ''));

            $prefix = $label !== '' ? 'backup_'.$label : 'backup';
            $created = $this->createBackupFile($prefix, $selectedTables);

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'نسخ احتياطي',
                'details' => 'إنشاء نسخة احتياطية لقاعدة البيانات: '.$created['filename'].' (عدد الجداول: '.$created['tables_count'].')',
                'status' => 'successful',
            ]);

            return redirect()
                ->route('database.backup.index')
                ->with('success', 'تم إنشاء النسخة الاحتياطية بنجاح: '.$created['filename']);
        } catch (Throwable $e) {
            return redirect()
                ->route('database.backup.index')
                ->with('error', 'تعذر إنشاء النسخة الاحتياطية: '.$e->getMessage());
        }
    }

    /**
     * تصدير وتحميل نسخة احتياطية فورية بصيغة SQL إلى جهاز المستخدم.
     */
    public function export(CreateDatabaseBackupRequest $request): BinaryFileResponse|RedirectResponse
    {
        try {
            @set_time_limit(300);

            $validated = $request->validated();
            $selectedTables = $validated['tables'] ?? [];
            $label = $this->sanitizeLabel((string) ($validated['label'] ?? ''));

            $prefix = $label !== '' ? 'export_'.$label : 'export';
            $created = $this->createBackupFile($prefix, $selectedTables);

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'تصدير قاعدة بيانات',
                'details' => 'تصدير وتحميل نسخة قاعدة البيانات: '.$created['filename'].' (عدد الجداول: '.$created['tables_count'].')',
                'status' => 'successful',
            ]);

            return response()
                ->download($created['path'], $created['filename'], [
                    'Content-Type' => 'application/sql; charset=UTF-8',
                ]);
        } catch (Throwable $e) {
            return redirect()
                ->route('database.backup.index')
                ->with('error', 'تعذر تصدير قاعدة البيانات: '.$e->getMessage());
        }
    }

    /**
     * تحميل نسخة احتياطية محفوظة مسبقاً على السيرفر.
     */
    public function download(string $filename): BinaryFileResponse|RedirectResponse
    {
        try {
            $fullPath = $this->resolveSafeBackupPath($filename);

            return response()->download($fullPath, basename($fullPath), [
                'Content-Type' => 'application/sql; charset=UTF-8',
            ]);
        } catch (Throwable $e) {
            return redirect()
                ->route('database.backup.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * استيراد ملف SQL مرفوع من جهاز المستخدم مع أخذ نسخة أمان تلقائية قبل الاستعادة.
     */
    public function import(ImportDatabaseBackupRequest $request): RedirectResponse
    {
        try {
            @set_time_limit(300);

            $uploadedFile = $request->file('backup_file');
            $originalName = $uploadedFile ? $uploadedFile->getClientOriginalName() : 'uploaded.sql';
            $sqlContent = $uploadedFile ? (string) file_get_contents($uploadedFile->getRealPath()) : '';

            if (trim($sqlContent) === '') {
                return redirect()
                    ->route('database.backup.index')
                    ->with('error', 'ملف النسخة الاحتياطية فارغ ولا يحتوي على أوامر SQL.');
            }

            $safetyBackup = $this->createBackupFile('pre_restore');
            $executedCount = $this->executeSqlDump($sqlContent);

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'استيراد قاعدة بيانات',
                'details' => 'استيراد ملف: '.$originalName.' (تم تنفيذ '.$executedCount.' جملة SQL — نسخة الأمان: '.$safetyBackup['filename'].')',
                'status' => 'successful',
            ]);

            return redirect()
                ->route('database.backup.index')
                ->with('success', "تم استيراد قاعدة البيانات بنجاح ({$executedCount} أمر SQL). تم حفظ نسخة أمان تلقائية باسم: {$safetyBackup['filename']}");
        } catch (Throwable $e) {
            return redirect()
                ->route('database.backup.index')
                ->with('error', 'فشل استيراد ملف قاعدة البيانات: '.$e->getMessage());
        }
    }

    /**
     * استعادة نسخة احتياطية محفوظة مسبقاً على السيرفر مع أخذ نسخة أمان تلقائية أولاً.
     */
    public function restore(string $filename): RedirectResponse
    {
        try {
            @set_time_limit(300);

            $fullPath = $this->resolveSafeBackupPath($filename);
            $sqlContent = (string) File::get($fullPath);

            if (trim($sqlContent) === '') {
                return redirect()
                    ->route('database.backup.index')
                    ->with('error', 'ملف النسخة الاحتياطية المختار فارغ.');
            }

            $safetyBackup = $this->createBackupFile('pre_restore');
            $executedCount = $this->executeSqlDump($sqlContent);

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'استعادة نسخة احتياطية',
                'details' => 'استعادة النسخة: '.basename($fullPath).' ('.$executedCount.' جملة SQL — نسخة الأمان: '.$safetyBackup['filename'].')',
                'status' => 'successful',
            ]);

            return redirect()
                ->route('database.backup.index')
                ->with('success', 'تمت استعادة النسخة ('.basename($fullPath).") بنجاح ({$executedCount} أمر SQL). تم حفظ نسخة أمان تلقائية: {$safetyBackup['filename']}");
        } catch (Throwable $e) {
            return redirect()
                ->route('database.backup.index')
                ->with('error', 'تعذر استعادة النسخة الاحتياطية: '.$e->getMessage());
        }
    }

    /**
     * حذف ملف نسخة احتياطية محفوظة من السيرفر.
     */
    public function destroy(string $filename): RedirectResponse
    {
        try {
            $fullPath = $this->resolveSafeBackupPath($filename);
            $safeName = basename($fullPath);
            File::delete($fullPath);

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'حذف نسخة احتياطية',
                'details' => 'حذف ملف النسخة الاحتياطية: '.$safeName,
                'status' => 'successful',
            ]);

            return redirect()
                ->route('database.backup.index')
                ->with('success', 'تم حذف النسخة الاحتياطية: '.$safeName);
        } catch (Throwable $e) {
            return redirect()
                ->route('database.backup.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * مسار مجلد حفظ النسخ الاحتياطية مع التأكد من وجوده.
     */
    protected function backupDirectory(): string
    {
        $dir = storage_path('app/backups');
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * التحقق الأمني الصارم من اسم ملف النسخة ومنع تجاوز المسار.
     */
    protected function resolveSafeBackupPath(string $filename): string
    {
        $cleanName = basename($filename);
        if (preg_match('/^[A-Za-z0-9_\-\.]+\.sql$/', $cleanName) !== 1) {
            throw new RuntimeException('اسم ملف النسخة الاحتياطية غير صالح.');
        }

        $backupDir = realpath($this->backupDirectory());
        $fullPath = $backupDir ? realpath($backupDir.DIRECTORY_SEPARATOR.$cleanName) : false;

        if (! $backupDir || ! $fullPath || ! str_starts_with($fullPath, $backupDir.DIRECTORY_SEPARATOR) || ! is_file($fullPath)) {
            throw new RuntimeException('ملف النسخة الاحتياطية غير موجود.');
        }

        return $fullPath;
    }

    protected function sanitizeLabel(string $label): string
    {
        $clean = preg_replace('/[^A-Za-z0-9_\-]+/', '_', trim($label));

        return trim((string) $clean, '_-');
    }

    /**
     * جلب قائمة جداول قاعدة البيانات مع عدد السجلات وحجم كل جدول.
     *
     * @return array<int, array{name: string, rows: int, size_bytes: int, engine: string}>
     */
    protected function getDatabaseTablesInfo(string $dbName): array
    {
        $rows = DB::select(
            'SELECT TABLE_NAME as table_name, COALESCE(TABLE_ROWS, 0) as table_rows, (COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0)) as size_bytes, COALESCE(ENGINE, "-") as engine
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = "BASE TABLE"
             ORDER BY TABLE_NAME ASC',
            [$dbName]
        );

        $tables = [];
        foreach ($rows as $row) {
            $tables[] = [
                'name' => (string) $row->table_name,
                'rows' => (int) $row->table_rows,
                'size_bytes' => (int) $row->size_bytes,
                'engine' => (string) $row->engine,
            ];
        }

        return $tables;
    }

    /**
     * قراءة قائمة ملفات النسخ الاحتياطية المحفوظة على السيرفر مرتبة من الأحدث للأقدم.
     *
     * @return array<int, array{filename: string, size_bytes: int, modified_at: string, timestamp: int, is_safety: bool}>
     */
    protected function listSavedBackups(): array
    {
        $dir = $this->backupDirectory();
        $files = File::files($dir);
        $backups = [];

        foreach ($files as $file) {
            $name = $file->getFilename();
            if (! str_ends_with(strtolower($name), '.sql')) {
                continue;
            }
            $mtime = $file->getMTime();
            $backups[] = [
                'filename' => $name,
                'size_bytes' => $file->getSize(),
                'modified_at' => date('Y-m-d H:i:s', $mtime),
                'timestamp' => $mtime,
                'is_safety' => str_starts_with($name, 'pre_restore_'),
            ];
        }

        usort($backups, fn (array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);

        return $backups;
    }

    /**
     * إنشاء ملف نسخة احتياطية SQL متكامل باستخدام PDO (متوافق تماماً مع UTF-8 والعربية بدون الحاجة لأداة mysqldump).
     *
     * @param  array<int, string>  $selectedTables
     * @return array{filename: string, path: string, tables_count: int, size_bytes: int}
     */
    protected function createBackupFile(string $prefix = 'backup', array $selectedTables = []): array
    {
        $pdo = DB::connection()->getPdo();
        $dbName = (string) DB::connection()->getDatabaseName();
        $allTables = array_column($this->getDatabaseTablesInfo($dbName), 'name');

        if (! empty($selectedTables)) {
            $tablesToDump = array_values(array_intersect($allTables, $selectedTables));
            if (empty($tablesToDump)) {
                throw new RuntimeException('لم يتم العثور على أي جدول مطابق ضمن الجداول المختارة.');
            }
        } else {
            $tablesToDump = $allTables;
        }

        $timestamp = date('Y-m-d_H-i-s');
        $filename = "{$prefix}_{$dbName}_{$timestamp}.sql";
        $fullPath = $this->backupDirectory().DIRECTORY_SEPARATOR.$filename;

        $handle = fopen($fullPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('تعذر فتح ملف النسخة الاحتياطية للكتابة.');
        }

        try {
            $header = "-- ============================================================\n"
                ."-- Database Backup: {$dbName}\n"
                .'-- Generated At: '.date('Y-m-d H:i:s')."\n"
                .'-- Tables Count: '.count($tablesToDump)."\n"
                ."-- ============================================================\n\n"
                ."SET NAMES utf8mb4;\n"
                ."SET FOREIGN_KEY_CHECKS = 0;\n"
                ."SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n";

            fwrite($handle, $header);

            foreach ($tablesToDump as $tableName) {
                $escapedTable = '`'.str_replace('`', '``', $tableName).'`';
                fwrite($handle, "-- ------------------------------------------------------------\n");
                fwrite($handle, "-- Table structure for {$escapedTable}\n");
                fwrite($handle, "-- ------------------------------------------------------------\n");
                fwrite($handle, "DROP TABLE IF EXISTS {$escapedTable};\n");

                $createStmt = $pdo->query("SHOW CREATE TABLE {$escapedTable}");
                $createRow = $createStmt ? $createStmt->fetch(PDO::FETCH_NUM) : false;
                if ($createRow && isset($createRow[1])) {
                    fwrite($handle, $createRow[1].";\n\n");
                }

                $dataStmt = $pdo->query("SELECT * FROM {$escapedTable}");
                if (! $dataStmt) {
                    continue;
                }

                $batchValues = [];
                $columnListSql = null;
                $batchSize = 150;

                while ($row = $dataStmt->fetch(PDO::FETCH_ASSOC)) {
                    if ($columnListSql === null) {
                        $cols = array_map(
                            fn (string $col): string => '`'.str_replace('`', '``', $col).'`',
                            array_keys($row)
                        );
                        $columnListSql = implode(', ', $cols);
                    }

                    $vals = [];
                    foreach ($row as $value) {
                        if ($value === null) {
                            $vals[] = 'NULL';
                        } else {
                            $vals[] = $pdo->quote((string) $value);
                        }
                    }

                    $batchValues[] = '('.implode(', ', $vals).')';

                    if (count($batchValues) >= $batchSize) {
                        fwrite($handle, "INSERT INTO {$escapedTable} ({$columnListSql}) VALUES\n".implode(",\n", $batchValues).";\n");
                        $batchValues = [];
                    }
                }

                if (! empty($batchValues) && $columnListSql !== null) {
                    fwrite($handle, "INSERT INTO {$escapedTable} ({$columnListSql}) VALUES\n".implode(",\n", $batchValues).";\n");
                }

                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n");
        } finally {
            fclose($handle);
        }

        return [
            'filename' => $filename,
            'path' => $fullPath,
            'tables_count' => count($tablesToDump),
            'size_bytes' => (int) filesize($fullPath),
        ];
    }

    /**
     * تنفيذ أوامر ملف SQL بأمان مع تعطيل فحص المفاتيح الأجنبية مؤقتاً ثم إعادة تفعيله.
     */
    protected function executeSqlDump(string $sqlContent): int
    {
        $statements = $this->splitSqlStatements($sqlContent);
        if (empty($statements)) {
            throw new RuntimeException('لم يتم العثور على أي جمل SQL صالحة داخل الملف.');
        }

        $pdo = DB::connection()->getPdo();
        $executed = 0;

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach ($statements as $statement) {
                $trimmed = trim($statement);
                if ($trimmed === '') {
                    continue;
                }
                $pdo->exec($trimmed);
                $executed++;
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        return $executed;
    }

    /**
     * تقسيم محتوى ملف SQL إلى جمل مستقلة مع احترام النصوص العربية وعلامات التنصيص والتعليقات.
     *
     * @return array<int, string>
     */
    protected function splitSqlStatements(string $sql): array
    {
        $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql;
        $length = strlen($sql);
        $statements = [];
        $buffer = '';

        $inSingleQuote = false;
        $inDoubleQuote = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $length; $i++) {
            $ch = $sql[$i];
            $next = ($i + 1 < $length) ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($ch === "\n") {
                    $inLineComment = false;
                }

                continue;
            }

            if ($inBlockComment) {
                if ($ch === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }

                continue;
            }

            if (! $inSingleQuote && ! $inDoubleQuote && ! $inBacktick) {
                if (($ch === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2]))) || $ch === '#') {
                    $inLineComment = true;

                    continue;
                }

                if ($ch === '/' && $next === '*') {
                    // السماح بتعليقات MySQL التنفيذية /*!40101 ... */ وعدم تجاهلها
                    if (($i + 2 < $length) && $sql[$i + 2] === '!') {
                        $buffer .= $ch;

                        continue;
                    }
                    $inBlockComment = true;
                    $i++;

                    continue;
                }
            }

            if ($ch === "'" && ! $inDoubleQuote && ! $inBacktick) {
                $escaped = false;
                $backslashes = 0;
                for ($b = $i - 1; $b >= 0 && $sql[$b] === '\\'; $b--) {
                    $backslashes++;
                }
                if (($backslashes % 2) === 1) {
                    $escaped = true;
                }
                if (! $escaped) {
                    if ($inSingleQuote && $next === "'") {
                        $buffer .= "''";
                        $i++;

                        continue;
                    }
                    $inSingleQuote = ! $inSingleQuote;
                }
                $buffer .= $ch;

                continue;
            }

            if ($ch === '"' && ! $inSingleQuote && ! $inBacktick) {
                $backslashes = 0;
                for ($b = $i - 1; $b >= 0 && $sql[$b] === '\\'; $b--) {
                    $backslashes++;
                }
                if (($backslashes % 2) === 0) {
                    $inDoubleQuote = ! $inDoubleQuote;
                }
                $buffer .= $ch;

                continue;
            }

            if ($ch === '`' && ! $inSingleQuote && ! $inDoubleQuote) {
                $inBacktick = ! $inBacktick;
                $buffer .= $ch;

                continue;
            }

            if ($ch === ';' && ! $inSingleQuote && ! $inDoubleQuote && ! $inBacktick) {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';

                continue;
            }

            $buffer .= $ch;
        }

        $tail = trim($buffer);
        if ($tail !== '') {
            $statements[] = $tail;
        }

        return $statements;
    }
}
