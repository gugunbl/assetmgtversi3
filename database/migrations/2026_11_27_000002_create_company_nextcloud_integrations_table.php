<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['companies', 'm_project'] as $requiredTable) {
            if (! Schema::hasTable($requiredTable)) {
                throw new LogicException("Cannot create company Nextcloud integrations; required table {$requiredTable} is missing.");
            }
        }

        if (! Schema::hasTable('company_nextcloud_integrations')) {
            Schema::create('company_nextcloud_integrations', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('company_id');
                $table->text('webdav_url');
                $table->text('browser_url');
                $table->string('username', 255);
                $table->text('password');
                $table->timestamps();
            });
        }

        $this->addColumnIfMissing(
            'company_nextcloud_integrations',
            'id',
            fn (Blueprint $table) => $table->bigIncrements('id'),
            $this->expectedColumnDefinition('bigint', false, unsigned: true, autoIncrement: true)
        );
        $this->addColumnIfMissing(
            'company_nextcloud_integrations',
            'company_id',
            fn (Blueprint $table) => $table->unsignedBigInteger('company_id'),
            $this->expectedColumnDefinition('bigint', false, unsigned: true)
        );
        $this->addColumnIfMissing(
            'company_nextcloud_integrations',
            'webdav_url',
            fn (Blueprint $table) => $table->text('webdav_url'),
            $this->expectedColumnDefinition('text', false)
        );
        $this->addColumnIfMissing(
            'company_nextcloud_integrations',
            'browser_url',
            fn (Blueprint $table) => $table->text('browser_url'),
            $this->expectedColumnDefinition('text', false)
        );
        $this->addColumnIfMissing(
            'company_nextcloud_integrations',
            'username',
            fn (Blueprint $table) => $table->string('username', 255),
            $this->expectedColumnDefinition('varchar', false, length: 255)
        );
        $this->addColumnIfMissing(
            'company_nextcloud_integrations',
            'password',
            fn (Blueprint $table) => $table->text('password'),
            $this->expectedColumnDefinition('text', false)
        );
        $this->addColumnIfMissing(
            'company_nextcloud_integrations',
            'created_at',
            fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
            $this->expectedColumnDefinition('timestamp', true)
        );
        $this->addColumnIfMissing(
            'company_nextcloud_integrations',
            'updated_at',
            fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
            $this->expectedColumnDefinition('timestamp', true)
        );

        $this->ensurePrimaryIndex('company_nextcloud_integrations', 'id');
        $this->ensureIndex('company_nextcloud_integrations', 'company_id');
        $this->ensureForeignKey(
            'company_nextcloud_integrations',
            'company_id',
            'companies',
            'id',
            'cascade'
        );

        $this->addColumnIfMissing(
            'companies',
            'current_nextcloud_integration_id',
            fn (Blueprint $table) => $table->unsignedBigInteger('current_nextcloud_integration_id')->nullable(),
            $this->expectedColumnDefinition('bigint', true, unsigned: true)
        );
        $this->ensureIndex('companies', 'current_nextcloud_integration_id');

        $this->addColumnIfMissing(
            'm_project',
            'nextcloud_integration_id',
            fn (Blueprint $table) => $table->unsignedBigInteger('nextcloud_integration_id')->nullable(),
            $this->expectedColumnDefinition('bigint', true, unsigned: true)
        );
        $this->ensureIndex('m_project', 'nextcloud_integration_id');
        $this->ensureForeignKey(
            'm_project',
            'nextcloud_integration_id',
            'company_nextcloud_integrations',
            'id'
        );
    }

    private function addColumnIfMissing(
        string $tableName,
        string $columnName,
        Closure $definition,
        array $expectedDefinition
    ): void {
        if (Schema::hasColumn($tableName, $columnName)) {
            $this->assertColumnDefinition($tableName, $columnName, $expectedDefinition);

            return;
        }

        if (! $expectedDefinition['nullable'] && DB::table($tableName)->exists()) {
            throw new LogicException(
                "Cannot add required {$tableName}.{$columnName} to a non-empty table without overwriting existing data."
            );
        }

        Schema::table($tableName, $definition);
        $this->assertColumnDefinition($tableName, $columnName, $expectedDefinition);
    }

    private function expectedColumnDefinition(
        string $type,
        bool $nullable,
        ?int $length = null,
        bool $unsigned = false,
        bool $autoIncrement = false,
        mixed $default = null
    ): array {
        return [
            'type' => $type,
            'length' => $length,
            'unsigned' => $unsigned,
            'nullable' => $nullable,
            'auto_increment' => $autoIncrement,
            'default' => $default,
        ];
    }

    private function assertColumnDefinition(string $tableName, string $columnName, array $expected): void
    {
        $column = collect(Schema::getColumns($tableName))->firstWhere('name', $columnName);

        if ($column === null) {
            throw new LogicException("Column {$tableName}.{$columnName} is missing after schema inspection.");
        }

        $driver = DB::connection()->getDriverName();
        $actualType = $this->parseColumnType($column['type']);
        $expectedType = $expected['type'];

        if ($driver === 'sqlite') {
            $expectedType = match ($expectedType) {
                'bigint' => 'integer',
                'timestamp' => 'datetime',
                default => $expectedType,
            };
        }

        $lengthMatches = $expected['length'] === null
            ? $actualType !== null && $actualType['length'] === null
            : $actualType !== null
                && (
                    ($driver === 'sqlite' && $actualType['length'] === null)
                    || $actualType['length'] === $expected['length']
                );
        $unsignedMatches = $driver === 'sqlite'
            || ($actualType !== null && $actualType['unsigned'] === $expected['unsigned']);
        $default = $column['default'];

        if (is_string($default) && strtoupper(trim($default)) === 'NULL') {
            $default = null;
        }

        $matches = $actualType !== null
            && $actualType['base'] === $expectedType
            && $lengthMatches
            && $unsignedMatches
            && $column['nullable'] === $expected['nullable']
            && $column['auto_increment'] === $expected['auto_increment']
            && $default === $expected['default']
            && $column['generation'] === null;

        if (! $matches) {
            $expectedDescription = $expected['type'].($expected['length'] === null ? '' : "({$expected['length']})")
                .($expected['unsigned'] ? ' unsigned' : '')
                .', '.($expected['nullable'] ? 'nullable' : 'not nullable')
                .', '.($expected['auto_increment'] ? 'auto-increment' : 'not auto-increment')
                .', default '.var_export($expected['default'], true);

            $actualDescription = $column['type']
                .', '.($column['nullable'] ? 'nullable' : 'not nullable')
                .', '.($column['auto_increment'] ? 'auto-increment' : 'not auto-increment')
                .', default '.var_export($column['default'], true);

            throw new LogicException(
                "Conflicting definition for {$tableName}.{$columnName}; expected {$expectedDescription}, found {$actualDescription}."
            );
        }
    }

    private function parseColumnType(string $type): ?array
    {
        if (preg_match('/^([a-z]+)(?:\((\d+)(?:,\s*\d+)?\))?(?:\s+(unsigned))?$/i', trim($type), $matches) !== 1) {
            return null;
        }

        $base = strtolower($matches[1]);
        $length = isset($matches[2]) ? (int) $matches[2] : null;

        if (in_array($base, ['tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint'], true)) {
            $length = null;
        }

        return [
            'base' => $base,
            'length' => $length,
            'unsigned' => isset($matches[3]),
        ];
    }

    private function ensurePrimaryIndex(string $tableName, string $columnName): void
    {
        foreach (Schema::getIndexes($tableName) as $index) {
            if ($index['primary']) {
                if ($index['columns'] !== [$columnName]) {
                    throw new LogicException("Cannot add primary key {$tableName}.{$columnName}; another primary key exists.");
                }

                return;
            }
        }

        Schema::table($tableName, fn (Blueprint $table) => $table->primary($columnName));
    }

    private function ensureIndex(string $tableName, string $columnName): void
    {
        $matchingIndexes = [];

        foreach (Schema::getIndexes($tableName) as $index) {
            if ($index['columns'] === [$columnName]) {
                $matchingIndexes[] = $index;
            }
        }

        if (count($matchingIndexes) > 1) {
            throw new LogicException("Multiple indexes exist on {$tableName}.{$columnName}; expected one regular non-unique index.");
        }

        foreach ($matchingIndexes as $index) {
            $isRegularIndex = ! $index['unique']
                && ! $index['primary']
                && ($index['type'] === null || strtolower($index['type']) === 'btree');

            if (! $isRegularIndex) {
                $kind = $index['primary'] ? 'PRIMARY' : ($index['unique'] ? 'UNIQUE' : strtoupper($index['type']));
                throw new LogicException(
                    "Conflicting {$kind} index exists on {$tableName}.{$columnName}; expected a regular non-unique index."
                );
            }
        }

        if ($matchingIndexes !== []) {
            return;
        }

        Schema::table($tableName, fn (Blueprint $table) => $table->index($columnName));
    }

    private function ensureForeignKey(
        string $tableName,
        string $columnName,
        string $referencedTable,
        string $referencedColumn,
        ?string $onDelete = null
    ): void {
        $hasExistingForeignKey = false;

        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            if (! in_array($columnName, $foreignKey['columns'], true)) {
                continue;
            }

            $matches = $foreignKey['columns'] === [$columnName]
                && strcasecmp($foreignKey['foreign_table'], $referencedTable) === 0
                && $foreignKey['foreign_columns'] === [$referencedColumn]
                && $this->normalizeReferentialAction($foreignKey['on_delete']) === $this->normalizeReferentialAction($onDelete)
                && $this->normalizeReferentialAction($foreignKey['on_update']) === $this->normalizeReferentialAction(null);

            if (! $matches) {
                throw new LogicException(
                    "Conflicting foreign key exists for {$tableName}.{$columnName}; expected {$referencedTable}.{$referencedColumn}."
                );
            }

            $hasExistingForeignKey = true;
        }

        if ($hasExistingForeignKey) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($columnName, $referencedTable, $referencedColumn, $onDelete) {
            $foreignKey = $table->foreign($columnName)
                ->references($referencedColumn)
                ->on($referencedTable);

            if ($onDelete === 'cascade') {
                $foreignKey->cascadeOnDelete();
            }
        });
    }

    private function normalizeReferentialAction(?string $action): string
    {
        $action = strtoupper((string) $action);

        return in_array($action, ['', 'NO ACTION', 'RESTRICT'], true) ? 'NO ACTION' : $action;
    }

    public function down(): void
    {
        // Existing integration data and schema may predate this migration.
    }
};
