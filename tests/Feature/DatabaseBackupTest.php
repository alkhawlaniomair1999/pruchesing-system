<?php

namespace Tests\Feature;

use App\Models\SystemOperation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    /** @var array<int, string> */
    protected array $createdBackupFiles = [];

    protected int $initialMaxOperationId = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->initialMaxOperationId = (int) (SystemOperation::max('id') ?? 0);
    }

    protected function tearDown(): void
    {
        foreach ($this->createdBackupFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->createdBackupFiles = [];

        DB::statement('DROP TABLE IF EXISTS `_test_backup_import_tmp`');
        SystemOperation::where('id', '>', $this->initialMaxOperationId)->delete();

        parent::tearDown();
    }

    /**
     * @return array<int, string>
     */
    protected function snapshotBackupFiles(): array
    {
        $dir = storage_path('app/backups');
        if (! File::exists($dir)) {
            return [];
        }

        return array_map(fn ($f) => $f->getRealPath(), File::files($dir));
    }

    /**
     * @param  array<int, string>  $before
     */
    protected function trackNewlyCreatedBackups(array $before): void
    {
        $after = $this->snapshotBackupFiles();
        foreach (array_diff($after, $before) as $newPath) {
            $this->createdBackupFiles[] = $newPath;
        }
    }

    public function test_backup_page_renders_database_stats_and_controls(): void
    {
        $user = User::first() ?? User::factory()->create();

        $response = $this->actingAs($user)->get(route('database.backup.index'));

        $response->assertOk()
            ->assertSee('إدارة النسخ الاحتياطي لقاعدة البيانات')
            ->assertSee('إنشاء نسخة احتياطية وتصدير (SQL)')
            ->assertSee('استيراد / استعادة قاعدة البيانات (.sql)');
    }

    public function test_can_create_download_and_delete_selective_sql_backup(): void
    {
        $user = User::first() ?? User::factory()->create();
        $beforeFiles = $this->snapshotBackupFiles();

        $createResponse = $this->actingAs($user)->post(route('database.backup.store'), [
            'label' => 'unit_test_snap',
            'tables' => ['units'],
        ]);

        $this->trackNewlyCreatedBackups($beforeFiles);

        $createResponse->assertRedirect(route('database.backup.index'))
            ->assertSessionHas('success');

        $this->assertNotEmpty($this->createdBackupFiles);
        $createdFile = $this->createdBackupFiles[0];
        $filename = basename($createdFile);

        $this->assertStringContainsString('backup_unit_test_snap_', $filename);
        $sqlContent = (string) file_get_contents($createdFile);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS = 0;', $sqlContent);
        $this->assertStringContainsString('DROP TABLE IF EXISTS `units`;', $sqlContent);
        $this->assertStringContainsString('CREATE TABLE `units`', $sqlContent);

        // التحقق من التحميل
        $downloadResponse = $this->actingAs($user)->get(route('database.backup.download', $filename));
        $downloadResponse->assertOk();
        $this->assertStringContainsString($filename, (string) $downloadResponse->headers->get('content-disposition'));

        // التحقق من الحذف
        $deleteResponse = $this->actingAs($user)->delete(route('database.backup.destroy', $filename));
        $deleteResponse->assertRedirect(route('database.backup.index'))
            ->assertSessionHas('success');

        $this->assertFileDoesNotExist($createdFile);
    }

    public function test_can_export_sql_directly_as_download(): void
    {
        $user = User::first() ?? User::factory()->create();
        $beforeFiles = $this->snapshotBackupFiles();

        $exportResponse = $this->actingAs($user)->post(route('database.backup.export'), [
            'label' => 'direct_export',
            'tables' => ['branches'],
        ]);

        $this->trackNewlyCreatedBackups($beforeFiles);

        $exportResponse->assertOk();
        $disposition = (string) $exportResponse->headers->get('content-disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('export_direct_export_', $disposition);
        $this->assertStringContainsString('.sql', $disposition);
    }

    public function test_can_import_sql_file_with_arabic_and_semicolons_and_creates_safety_backup(): void
    {
        $user = User::first() ?? User::factory()->create();
        $beforeFiles = $this->snapshotBackupFiles();

        $sqlDump = implode("\n", [
            '-- Safe isolated test SQL import',
            'DROP TABLE IF EXISTS `_test_backup_import_tmp`;',
            'CREATE TABLE `_test_backup_import_tmp` (`id` INT PRIMARY KEY, `note` VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;',
            "INSERT INTO `_test_backup_import_tmp` (`id`, `note`) VALUES (1, 'صنف؛ اختبار; عربي \"محمي\"');",
        ]);

        $uploadedSql = UploadedFile::fake()->createWithContent('test_import.sql', $sqlDump);

        $response = $this->actingAs($user)->post(route('database.backup.import'), [
            'backup_file' => $uploadedSql,
            'confirm_restore' => '1',
        ]);

        $this->trackNewlyCreatedBackups($beforeFiles);

        $response->assertRedirect(route('database.backup.index'))
            ->assertSessionHas('success');

        // التأكد من إنشاء نسخة الأمان التلقائية قبل الاستيراد
        $hasSafetyBackup = false;
        foreach ($this->createdBackupFiles as $path) {
            if (str_starts_with(basename($path), 'pre_restore_')) {
                $hasSafetyBackup = true;
                break;
            }
        }
        $this->assertTrue($hasSafetyBackup, 'Expected automatic pre_restore safety backup to be created.');

        // التأكد من استيراد الصف العربي مع الفواصل المنقوطة بدقة
        $importedRow = DB::selectOne('SELECT * FROM `_test_backup_import_tmp` WHERE `id` = 1');
        $this->assertNotNull($importedRow);
        $this->assertSame('صنف؛ اختبار; عربي "محمي"', $importedRow->note);
    }

    public function test_import_validates_sql_extension_and_confirmation_checkbox(): void
    {
        $user = User::first() ?? User::factory()->create();

        $badFile = UploadedFile::fake()->create('malicious.php', 10);

        $response = $this->actingAs($user)->post(route('database.backup.import'), [
            'backup_file' => $badFile,
        ]);

        $response->assertSessionHasErrors(['backup_file', 'confirm_restore']);
    }

    public function test_download_blocks_invalid_or_missing_filename(): void
    {
        $user = User::first() ?? User::factory()->create();

        $response = $this->actingAs($user)->get(route('database.backup.download', 'non_existent_file.sql'));

        $response->assertRedirect(route('database.backup.index'))
            ->assertSessionHas('error');
    }
}
