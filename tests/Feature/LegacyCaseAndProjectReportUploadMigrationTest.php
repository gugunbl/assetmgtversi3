<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class LegacyCaseAndProjectReportUploadMigrationTest extends TestCase
{
    private const MIGRATIONS = [
        '2026_02_27_071229_add_closed_date_to_m_cases_table.php' => 'AddClosedDateToMCasesTable',
        '2026_04_19_034829_add_type_to_m_cases_table.php' => 'AddTypeToMCasesTable',
        '2026_04_19_210146_add_files_to_m_cases_table.php' => 'AddFilesToMCasesTable',
        '2026_04_22_073433_add_reporter_fields_to_m_cases.php' => 'AddReporterFieldsToMCases',
        '2026_04_28_091300_add_mop_file_to_m_cases_table.php' => 'AddMopFileToMCasesTable',
        '2026_05_22_000003_add_uploaded_file_to_project_reports_table.php' => 'AddUploadedFileToProjectReportsTable',
        '2026_05_25_000002_add_upload_metadata_to_project_reports_table.php' => 'AddUploadMetadataToProjectReportsTable',
    ];

    private const CASE_COLUMNS = [
        'closed_date',
        'type',
        'evidence_photo',
        'rca_file',
        'reporter_name',
        'reporter_contact',
        'ncm_customer',
        'mop_file',
    ];

    private static ?object $expandMetadataMigration = null;

    protected function setUp(): void
    {
        parent::setUp();

        $driver = DB::connection()->getDriverName();
        $database = DB::connection()->getDatabaseName();

        if (
            $driver !== 'sqlite'
            && ! (
                $driver === 'mysql'
                && app()->environment('testing')
                && preg_match('/(^|_)test($|_)/i', $database) === 1
            )
        ) {
            throw new LogicException('These migration tests require SQLite or an isolated MariaDB test database.');
        }

        $this->dropTestTables();
    }

    protected function tearDown(): void
    {
        $this->dropTestTables();

        parent::tearDown();
    }

    public function test_all_missing_columns_are_added_and_existing_rows_are_preserved(): void
    {
        $this->createBaseTables();
        DB::table('m_cases')->insert([
            'user_id' => 17,
            'open_date' => '2026-01-02 03:04:05',
            'detail' => 'Existing case detail',
            'resolution_detail' => 'Existing resolution',
        ]);
        DB::table('project_reports')->insert([
            'keterangan' => 'Existing report note',
        ]);

        $this->runAllMigrations();

        $this->assertCaseColumnsExist();
        $this->assertProjectReportUploadColumnsExist();
        $this->assertSame('Existing case detail', DB::table('m_cases')->value('detail'));
        $this->assertSame('Existing resolution', DB::table('m_cases')->value('resolution_detail'));
        $this->assertSame('Existing report note', DB::table('project_reports')->value('keterangan'));
        $this->assertNull(DB::table('project_reports')->value('uploaded_file'));
    }

    public function test_partially_applied_migrations_can_be_retried_without_changing_existing_data(): void
    {
        $this->createBaseTables();
        Schema::table('m_cases', function (Blueprint $table) {
            $table->dateTime('closed_date')->nullable();
            $table->string('type')->nullable();
            $table->string('evidence_photo')->nullable();
            $table->string('reporter_name')->nullable();
        });
        Schema::table('project_reports', function (Blueprint $table) {
            $table->string('uploaded_file')->nullable();
            $table->string('uploaded_disk')->nullable();
        });

        DB::table('m_cases')->insert([
            'user_id' => 23,
            'open_date' => '2026-02-03 04:05:06',
            'closed_date' => '2026-02-04 05:06:07',
            'type' => null,
            'detail' => 'Retain case',
            'resolution_detail' => 'Retain resolution',
            'evidence_photo' => 'evidence.jpg',
            'reporter_name' => 'Existing reporter',
        ]);
        DB::table('project_reports')->insert([
            'keterangan' => 'Retain note',
            'uploaded_file' => 'reports/existing-upload.pdf',
            'uploaded_disk' => 'public',
        ]);

        $this->runAllMigrations();
        $this->runAllMigrations();

        $case = DB::table('m_cases')->first();
        $report = DB::table('project_reports')->first();
        $this->assertSame('evidence.jpg', $case->evidence_photo);
        $this->assertSame('Existing reporter', $case->reporter_name);
        $this->assertSame('Retain case', $case->detail);
        $this->assertSame('reports/existing-upload.pdf', $report->uploaded_file);
        $this->assertSame('public', $report->uploaded_disk);
        $this->assertSame('Retain note', $report->keterangan);
        $this->assertCaseColumnsExist();
        $this->assertProjectReportUploadColumnsExist();
    }

    public function test_all_columns_already_present_is_a_safe_no_op(): void
    {
        $this->createBaseTables();
        $this->addAllCaseColumns();
        $this->addAllProjectReportUploadColumns();

        DB::table('m_cases')->insert([
            'user_id' => 29,
            'open_date' => '2026-03-04 05:06:07',
            'closed_date' => null,
            'type' => 'Problem/Incident',
            'detail' => 'Already migrated case',
            'resolution_detail' => null,
            'evidence_photo' => 'existing.jpg',
            'rca_file' => null,
            'reporter_name' => 'Reporter',
            'reporter_contact' => 'contact',
            'ncm_customer' => 'customer',
            'mop_file' => null,
        ]);
        DB::table('project_reports')->insert([
            'keterangan' => 'Already migrated report',
            'uploaded_file' => str_repeat('f', 300),
            'uploaded_disk' => 'public',
            'uploaded_original_name' => str_repeat('n', 300),
        ]);

        $this->runAllMigrations();
        $columnsAfterFirstRun = Schema::getColumnListing('m_cases');
        $reportColumnsAfterFirstRun = Schema::getColumnListing('project_reports');
        $this->runAllMigrations();

        $this->assertSame($columnsAfterFirstRun, Schema::getColumnListing('m_cases'));
        $this->assertSame($reportColumnsAfterFirstRun, Schema::getColumnListing('project_reports'));
        $this->assertSame('existing.jpg', DB::table('m_cases')->value('evidence_photo'));
        $this->assertSame(str_repeat('f', 300), DB::table('project_reports')->value('uploaded_file'));
        $this->assertSame(str_repeat('n', 300), DB::table('project_reports')->value('uploaded_original_name'));
    }

    private function createBaseTables(): void
    {
        Schema::create('m_cases', function (Blueprint $table) {
            $table->increments('id_case');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('open_date');
            $table->text('detail');
            $table->text('resolution_detail')->nullable();
        });

        Schema::create('project_reports', function (Blueprint $table) {
            $table->increments('id');
            $table->text('keterangan')->nullable();
        });
    }

    private function addAllCaseColumns(): void
    {
        Schema::table('m_cases', function (Blueprint $table) {
            $table->dateTime('closed_date')->nullable();
            $table->string('type')->nullable();
            $table->string('evidence_photo')->nullable();
            $table->string('rca_file')->nullable();
            $table->string('reporter_name')->nullable();
            $table->string('reporter_contact')->nullable();
            $table->string('ncm_customer')->nullable();
            $table->string('mop_file')->nullable();
        });
    }

    private function addAllProjectReportUploadColumns(): void
    {
        Schema::table('project_reports', function (Blueprint $table) {
            $table->text('uploaded_file')->nullable();
            $table->string('uploaded_disk')->nullable();
            $table->string('uploaded_original_name', 512)->nullable();
        });
    }

    private function runAllMigrations(): void
    {
        foreach (self::MIGRATIONS as $file => $class) {
            require_once database_path('migrations/'.$file);
            (new $class)->up();
        }

        if (self::$expandMetadataMigration === null) {
            self::$expandMetadataMigration = require database_path(
                'migrations/2026_11_17_000001_expand_project_report_upload_metadata_columns.php'
            );
        }

        self::$expandMetadataMigration->up();
    }

    private function assertCaseColumnsExist(): void
    {
        foreach (self::CASE_COLUMNS as $column) {
            $this->assertTrue(Schema::hasColumn('m_cases', $column), "Missing m_cases.{$column}.");
            $this->assertTrue(Schema::getColumn('m_cases', $column)['nullable']);
        }
    }

    private function assertProjectReportUploadColumnsExist(): void
    {
        foreach (['uploaded_file', 'uploaded_disk', 'uploaded_original_name'] as $column) {
            $this->assertTrue(Schema::hasColumn('project_reports', $column), "Missing project_reports.{$column}.");
            $this->assertTrue(Schema::getColumn('project_reports', $column)['nullable']);
        }

        $this->assertSame('text', strtolower(Schema::getColumnType('project_reports', 'uploaded_file', true)));
        $originalNameType = strtolower(Schema::getColumnType('project_reports', 'uploaded_original_name', true));
        $this->assertSame('varchar', preg_replace('/\(\d+\)$/', '', $originalNameType));

        if (DB::connection()->getDriverName() === 'mysql') {
            $this->assertMariaDbColumnDefinition('uploaded_file', 'text');
            $this->assertMariaDbColumnDefinition('uploaded_original_name', 'varchar', 512);
        }
    }

    private function assertMariaDbColumnDefinition(string $column, string $type, ?int $length = null): void
    {
        $definition = DB::selectOne(
            'SELECT LOWER(DATA_TYPE) AS data_type, LOWER(COLUMN_TYPE) AS column_type, '
            .'CHARACTER_MAXIMUM_LENGTH AS character_maximum_length, IS_NULLABLE AS is_nullable '
            .'FROM information_schema.COLUMNS '
            .'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['project_reports', $column]
        );

        $this->assertNotNull($definition, "Missing MariaDB project_reports.{$column} definition.");
        $this->assertSame($type, $definition->data_type);
        $this->assertSame($type === 'varchar' ? "varchar({$length})" : $type, $definition->column_type);
        $this->assertSame('YES', $definition->is_nullable);

        if ($length !== null) {
            $this->assertSame($length, (int) $definition->character_maximum_length);
        }
    }

    private function dropTestTables(): void
    {
        Schema::dropIfExists('project_reports');
        Schema::dropIfExists('m_cases');
    }
}
