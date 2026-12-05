<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class CompanyNextcloudIntegrationsMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new LogicException('These migration tests must run against the isolated SQLite test database.');
        }

        $this->dropTestTables();
        $this->createPrerequisiteTables();
    }

    protected function tearDown(): void
    {
        $this->dropTestTables();

        parent::tearDown();
    }

    public function test_empty_migration_schema_gets_the_original_columns_indexes_and_foreign_keys(): void
    {
        $this->runMigration();

        $this->assertSame([
            'id',
            'company_id',
            'webdav_url',
            'browser_url',
            'username',
            'password',
            'created_at',
            'updated_at',
        ], Schema::getColumnListing('company_nextcloud_integrations'));
        $this->assertSame(
            ['id', 'current_nextcloud_integration_id'],
            Schema::getColumnListing('companies')
        );
        $this->assertSame(
            ['id_project', 'nextcloud_integration_id'],
            Schema::getColumnListing('m_project')
        );
        $this->assertFalse(Schema::getColumn('company_nextcloud_integrations', 'company_id')['nullable']);
        $this->assertFalse(Schema::getColumn('company_nextcloud_integrations', 'webdav_url')['nullable']);
        $this->assertFalse(Schema::getColumn('company_nextcloud_integrations', 'username')['nullable']);
        $this->assertTrue(Schema::getColumn('company_nextcloud_integrations', 'created_at')['nullable']);
        $this->assertTrue(Schema::getColumn('companies', 'current_nextcloud_integration_id')['nullable']);
        $this->assertTrue(Schema::getColumn('m_project', 'nextcloud_integration_id')['nullable']);

        $this->assertIndexExists('company_nextcloud_integrations', 'id', 'primary');
        $this->assertIndexExists('company_nextcloud_integrations', 'company_id');
        $this->assertIndexExists('companies', 'current_nextcloud_integration_id');
        $this->assertIndexExists('m_project', 'nextcloud_integration_id');
        $this->assertForeignKeyExists(
            'company_nextcloud_integrations',
            'company_id',
            'companies',
            'id',
            'cascade'
        );
        $this->assertForeignKeyExists(
            'm_project',
            'nextcloud_integration_id',
            'company_nextcloud_integrations',
            'id'
        );
    }

    public function test_table_already_exists_and_existing_data_is_preserved(): void
    {
        $companyId = DB::table('companies')->insertGetId([]);
        $this->createIntegrationTable();
        $integrationId = DB::table('company_nextcloud_integrations')->insertGetId([
            'company_id' => $companyId,
            'webdav_url' => 'https://files.example.test/remote.php/dav',
            'browser_url' => 'https://files.example.test',
            'username' => 'existing-user',
            'password' => 'existing-encrypted-password',
        ]);

        $this->runMigration();

        $integration = DB::table('company_nextcloud_integrations')->find($integrationId);
        $this->assertSame($companyId, $integration->company_id);
        $this->assertSame('https://files.example.test/remote.php/dav', $integration->webdav_url);
        $this->assertSame('https://files.example.test', $integration->browser_url);
        $this->assertSame('existing-user', $integration->username);
        $this->assertSame('existing-encrypted-password', $integration->password);
    }

    public function test_partially_created_empty_table_is_completed_without_recreating_it(): void
    {
        Schema::create('company_nextcloud_integrations', function (Blueprint $table) {
            $table->bigIncrements('id');
        });

        $this->runMigration();

        $this->assertSame([
            'id',
            'company_id',
            'webdav_url',
            'browser_url',
            'username',
            'password',
            'created_at',
            'updated_at',
        ], Schema::getColumnListing('company_nextcloud_integrations'));
        $this->assertIndexExists('company_nextcloud_integrations', 'id', 'primary');
        $this->assertIndexExists('company_nextcloud_integrations', 'company_id');
        $this->assertForeignKeyExists(
            'company_nextcloud_integrations',
            'company_id',
            'companies',
            'id',
            'cascade'
        );
    }

    public function test_nonempty_partial_table_is_not_filled_with_guessed_required_values(): void
    {
        $companyId = DB::table('companies')->insertGetId([]);
        Schema::create('company_nextcloud_integrations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('company_id');
            $table->text('webdav_url');
        });
        $integrationId = DB::table('company_nextcloud_integrations')->insertGetId([
            'company_id' => $companyId,
            'webdav_url' => 'https://files.example.test/remote.php/dav',
        ]);

        try {
            $this->runMigration();
            $this->fail('Expected the migration to reject missing required values for existing rows.');
        } catch (LogicException $exception) {
            $this->assertSame(
                'Cannot add required company_nextcloud_integrations.browser_url to a non-empty table without overwriting existing data.',
                $exception->getMessage()
            );
        }

        $this->assertSame(
            'https://files.example.test/remote.php/dav',
            DB::table('company_nextcloud_integrations')->where('id', $integrationId)->value('webdav_url')
        );
        $this->assertFalse(Schema::hasColumn('company_nextcloud_integrations', 'browser_url'));
    }

    public function test_existing_columns_and_indexes_are_not_duplicated(): void
    {
        $this->createIntegrationTable(withCompanyIndex: true);
        $this->createCurrentIntegrationColumn(withIndex: true);
        $this->createProjectIntegrationColumn(withIndex: true);

        $this->runMigration();

        $this->assertIndexExists('company_nextcloud_integrations', 'id', 'primary');
        $this->assertIndexExists('company_nextcloud_integrations', 'company_id');
        $this->assertIndexExists('companies', 'current_nextcloud_integration_id');
        $this->assertIndexExists('m_project', 'nextcloud_integration_id');
        $this->assertCount(1, $this->indexesForColumn('company_nextcloud_integrations', 'company_id'));
        $this->assertCount(1, $this->indexesForColumn('companies', 'current_nextcloud_integration_id'));
        $this->assertCount(1, $this->indexesForColumn('m_project', 'nextcloud_integration_id'));
    }

    public function test_unique_index_does_not_satisfy_the_regular_index_requirement(): void
    {
        $this->createIntegrationTable();
        Schema::table('company_nextcloud_integrations', function (Blueprint $table) {
            $table->unique('company_id');
        });
        $existingIndexes = $this->indexesForColumn('company_nextcloud_integrations', 'company_id');

        try {
            $this->runMigration();
            $this->fail('Expected the migration to report the conflicting unique index.');
        } catch (LogicException $exception) {
            $this->assertSame(
                'Conflicting UNIQUE index exists on company_nextcloud_integrations.company_id; expected a regular non-unique index.',
                $exception->getMessage()
            );
        }

        $this->assertSame(
            $existingIndexes,
            $this->indexesForColumn('company_nextcloud_integrations', 'company_id')
        );
    }

    public function test_conflicting_varchar_length_is_rejected_without_altering_the_column(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE company_nextcloud_integrations (
                id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT,
                company_id INTEGER NOT NULL,
                webdav_url TEXT NOT NULL,
                browser_url TEXT NOT NULL,
                username VARCHAR(128) NOT NULL,
                password TEXT NOT NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            )
        SQL);

        try {
            $this->runMigration();
            $this->fail('Expected the migration to report the conflicting username length.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('company_nextcloud_integrations.username', $exception->getMessage());
            $this->assertStringContainsString('varchar(255)', $exception->getMessage());
            $this->assertStringContainsString('varchar(128)', $exception->getMessage());
        }

        $username = collect(Schema::getColumns('company_nextcloud_integrations'))
            ->firstWhere('name', 'username');
        $this->assertSame('varchar(128)', strtolower($username['type']));
    }

    public function test_integer_display_width_is_ignored_without_ignoring_unsignedness_or_varchar_length(): void
    {
        $migration = require database_path(
            'migrations/2026_11_27_000002_create_company_nextcloud_integrations_table.php'
        );
        $parseColumnType = new \ReflectionMethod($migration, 'parseColumnType');

        $this->assertSame(
            ['base' => 'bigint', 'length' => null, 'unsigned' => true],
            $parseColumnType->invoke($migration, 'bigint(20) unsigned')
        );
        $this->assertSame(
            ['base' => 'bigint', 'length' => null, 'unsigned' => false],
            $parseColumnType->invoke($migration, 'bigint(20)')
        );
        $this->assertSame(
            ['base' => 'varchar', 'length' => 255, 'unsigned' => false],
            $parseColumnType->invoke($migration, 'varchar(255)')
        );
    }

    public function test_conflicting_nullability_is_rejected_without_altering_existing_data(): void
    {
        $this->createIntegrationTable(companyIdNullable: true);
        $integrationId = DB::table('company_nextcloud_integrations')->insertGetId([
            'company_id' => null,
            'webdav_url' => 'https://files.example.test/remote.php/dav',
            'browser_url' => 'https://files.example.test',
            'username' => 'nullable-company',
            'password' => 'existing-password',
        ]);

        try {
            $this->runMigration();
            $this->fail('Expected the migration to report the conflicting company_id nullability.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('company_nextcloud_integrations.company_id', $exception->getMessage());
            $this->assertStringContainsString('not nullable', $exception->getMessage());
        }

        $this->assertTrue(Schema::getColumn('company_nextcloud_integrations', 'company_id')['nullable']);
        $this->assertNull(
            DB::table('company_nextcloud_integrations')->where('id', $integrationId)->value('company_id')
        );
    }

    public function test_conflicting_column_default_is_rejected_without_altering_it(): void
    {
        $this->createIntegrationTable();
        $this->createCurrentIntegrationColumn(withDefault: 0);

        try {
            $this->runMigration();
            $this->fail('Expected the migration to report the conflicting default.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('companies.current_nextcloud_integration_id', $exception->getMessage());
            $this->assertStringContainsString('default NULL', $exception->getMessage());
        }

        $this->assertSame(
            0,
            (int) Schema::getColumn('companies', 'current_nextcloud_integration_id')['default']
        );
    }

    public function test_existing_foreign_keys_are_recognized_from_schema_metadata(): void
    {
        $this->createIntegrationTable(withCompanyIndex: true, withCompanyForeignKey: true);
        $this->createCurrentIntegrationColumn(withIndex: true);
        $this->createProjectIntegrationColumn(withIndex: true, withForeignKey: true);
        $integrationForeignKeys = Schema::getForeignKeys('company_nextcloud_integrations');
        $projectForeignKeys = Schema::getForeignKeys('m_project');

        $this->runMigration();

        $this->assertSame($integrationForeignKeys, Schema::getForeignKeys('company_nextcloud_integrations'));
        $this->assertSame($projectForeignKeys, Schema::getForeignKeys('m_project'));
        $this->assertForeignKeyExists(
            'company_nextcloud_integrations',
            'company_id',
            'companies',
            'id',
            'cascade'
        );
        $this->assertForeignKeyExists(
            'm_project',
            'nextcloud_integration_id',
            'company_nextcloud_integrations',
            'id'
        );
    }

    public function test_repeated_execution_keeps_schema_and_data_unchanged(): void
    {
        $companyId = DB::table('companies')->insertGetId([]);
        $this->runMigration();

        $integrationId = DB::table('company_nextcloud_integrations')->insertGetId([
            'company_id' => $companyId,
            'webdav_url' => 'https://files.example.test/remote.php/dav',
            'browser_url' => 'https://files.example.test',
            'username' => 'repeat-user',
            'password' => 'repeat-password',
        ]);
        $columns = Schema::getColumnListing('company_nextcloud_integrations');
        $integrationIndexes = Schema::getIndexes('company_nextcloud_integrations');
        $integrationForeignKeys = Schema::getForeignKeys('company_nextcloud_integrations');
        $companyIndexes = Schema::getIndexes('companies');
        $projectIndexes = Schema::getIndexes('m_project');
        $projectForeignKeys = Schema::getForeignKeys('m_project');

        $this->runMigration();

        $this->assertSame($columns, Schema::getColumnListing('company_nextcloud_integrations'));
        $this->assertSame($integrationIndexes, Schema::getIndexes('company_nextcloud_integrations'));
        $this->assertSame($integrationForeignKeys, Schema::getForeignKeys('company_nextcloud_integrations'));
        $this->assertSame($companyIndexes, Schema::getIndexes('companies'));
        $this->assertSame($projectIndexes, Schema::getIndexes('m_project'));
        $this->assertSame($projectForeignKeys, Schema::getForeignKeys('m_project'));
        $this->assertSame(
            'repeat-password',
            DB::table('company_nextcloud_integrations')->where('id', $integrationId)->value('password')
        );
    }

    public function test_down_does_not_drop_adopted_schema_or_existing_data(): void
    {
        $companyId = DB::table('companies')->insertGetId([]);
        $this->runMigration();
        $integrationId = DB::table('company_nextcloud_integrations')->insertGetId([
            'company_id' => $companyId,
            'webdav_url' => 'https://files.example.test/remote.php/dav',
            'browser_url' => 'https://files.example.test',
            'username' => 'rollback-user',
            'password' => 'rollback-password',
        ]);
        $columns = [
            Schema::getColumnListing('company_nextcloud_integrations'),
            Schema::getColumnListing('companies'),
            Schema::getColumnListing('m_project'),
        ];
        $indexes = [
            Schema::getIndexes('company_nextcloud_integrations'),
            Schema::getIndexes('companies'),
            Schema::getIndexes('m_project'),
        ];
        $foreignKeys = [
            Schema::getForeignKeys('company_nextcloud_integrations'),
            Schema::getForeignKeys('m_project'),
        ];

        $this->runDown();

        $this->assertSame($columns, [
            Schema::getColumnListing('company_nextcloud_integrations'),
            Schema::getColumnListing('companies'),
            Schema::getColumnListing('m_project'),
        ]);
        $this->assertSame($indexes, [
            Schema::getIndexes('company_nextcloud_integrations'),
            Schema::getIndexes('companies'),
            Schema::getIndexes('m_project'),
        ]);
        $this->assertSame($foreignKeys, [
            Schema::getForeignKeys('company_nextcloud_integrations'),
            Schema::getForeignKeys('m_project'),
        ]);
        $this->assertSame(
            'rollback-password',
            DB::table('company_nextcloud_integrations')->where('id', $integrationId)->value('password')
        );
    }

    private function createPrerequisiteTables(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('m_project', function (Blueprint $table) {
            $table->increments('id_project');
        });
    }

    private function createIntegrationTable(
        bool $withCompanyIndex = false,
        bool $withCompanyForeignKey = false,
        bool $companyIdNullable = false
    ): void {
        Schema::create('company_nextcloud_integrations', function (Blueprint $table) use (
            $withCompanyIndex,
            $withCompanyForeignKey,
            $companyIdNullable
        ) {
            $table->bigIncrements('id');
            $companyId = $table->unsignedBigInteger('company_id');

            if ($companyIdNullable) {
                $companyId->nullable();
            }

            $table->text('webdav_url');
            $table->text('browser_url');
            $table->string('username', 255);
            $table->text('password');
            $table->timestamps();

            if ($withCompanyIndex) {
                $table->index('company_id');
            }

            if ($withCompanyForeignKey) {
                $table->foreign('company_id')
                    ->references('id')
                    ->on('companies')
                    ->cascadeOnDelete();
            }
        });
    }

    private function createCurrentIntegrationColumn(bool $withIndex = false, ?int $withDefault = null): void
    {
        Schema::table('companies', function (Blueprint $table) use ($withIndex, $withDefault) {
            $column = $table->unsignedBigInteger('current_nextcloud_integration_id')->nullable();

            if ($withIndex) {
                $table->index('current_nextcloud_integration_id');
            }

            if ($withDefault !== null) {
                $column->default($withDefault);
            }
        });
    }

    private function createProjectIntegrationColumn(bool $withIndex = false, bool $withForeignKey = false): void
    {
        Schema::table('m_project', function (Blueprint $table) use ($withIndex, $withForeignKey) {
            $table->unsignedBigInteger('nextcloud_integration_id')->nullable();

            if ($withIndex) {
                $table->index('nextcloud_integration_id');
            }

            if ($withForeignKey) {
                $table->foreign('nextcloud_integration_id')
                    ->references('id')
                    ->on('company_nextcloud_integrations');
            }
        });
    }

    private function runMigration(): void
    {
        $migration = require database_path(
            'migrations/2026_11_27_000002_create_company_nextcloud_integrations_table.php'
        );
        $migration->up();
    }

    private function runDown(): void
    {
        $migration = require database_path(
            'migrations/2026_11_27_000002_create_company_nextcloud_integrations_table.php'
        );
        $migration->down();
    }

    private function indexesForColumn(string $tableName, string $columnName): array
    {
        return array_values(array_filter(
            Schema::getIndexes($tableName),
            fn (array $index): bool => $index['columns'] === [$columnName]
        ));
    }

    private function assertIndexExists(string $tableName, string $columnName, ?string $type = null): void
    {
        $indexes = $this->indexesForColumn($tableName, $columnName);

        if ($type === 'primary') {
            $indexes = array_values(array_filter($indexes, fn (array $index): bool => $index['primary']));
        }

        $this->assertCount(1, $indexes, "Expected one {$type} index on {$tableName}.{$columnName}.");
    }

    private function assertForeignKeyExists(
        string $tableName,
        string $columnName,
        string $referencedTable,
        string $referencedColumn,
        ?string $onDelete = null
    ): void {
        $matches = array_filter(
            Schema::getForeignKeys($tableName),
            fn (array $foreignKey): bool => $foreignKey['columns'] === [$columnName]
                && strcasecmp($foreignKey['foreign_table'], $referencedTable) === 0
                && $foreignKey['foreign_columns'] === [$referencedColumn]
                && $this->normalizeDeleteAction($foreignKey['on_delete'])
                    === $this->normalizeDeleteAction($onDelete)
        );

        $this->assertCount(1, $matches, "Expected foreign key {$tableName}.{$columnName} -> {$referencedTable}.{$referencedColumn}.");
    }

    private function normalizeDeleteAction(?string $action): string
    {
        $action = strtoupper((string) $action);

        return in_array($action, ['', 'NO ACTION', 'RESTRICT'], true) ? 'NO ACTION' : $action;
    }

    private function dropTestTables(): void
    {
        Schema::dropIfExists('m_project');
        Schema::dropIfExists('company_nextcloud_integrations');
        Schema::dropIfExists('companies');
    }
}
