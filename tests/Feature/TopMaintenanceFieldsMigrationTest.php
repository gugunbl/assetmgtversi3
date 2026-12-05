<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class TopMaintenanceFieldsMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('project_top_maintenance');
        Schema::dropIfExists('m_project');
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('project_top_maintenance');
        Schema::dropIfExists('m_project');

        parent::tearDown();
    }

    public function test_signer_and_notes_columns_are_added_with_v2_definitions_and_are_idempotent(): void
    {
        Schema::create('m_project', function (Blueprint $table) {
            $table->increments('id_project');
            $table->integer('top_maintenance_total')->nullable();
        });

        Schema::create('project_top_maintenance', function (Blueprint $table) {
            $table->increments('id');
            $table->text('keterangan')->nullable();
        });

        DB::table('m_project')->insert(['top_maintenance_total' => 2]);
        DB::table('project_top_maintenance')->insert(['keterangan' => 'existing']);

        $this->runMigration('2026_05_23_130000_add_top_maintenance_signer_fields.php');
        $this->runMigration('2026_05_23_131500_add_top_maintenance_notes_field.php');

        $projectColumns = Schema::getColumnListing('m_project');
        $this->assertSame(
            ['top_maintenance_total', 'top_maintenance_signer_total', 'top_maintenance_notes'],
            array_slice($projectColumns, 1)
        );
        $this->assertSame('integer', Schema::getColumnType('m_project', 'top_maintenance_signer_total'));
        $this->assertSame('text', Schema::getColumnType('m_project', 'top_maintenance_notes'));
        $this->assertSame(['id', 'keterangan', 'signers'], Schema::getColumnListing('project_top_maintenance'));
        $this->assertSame('text', Schema::getColumnType('project_top_maintenance', 'signers'));

        $projectSchema = collect(DB::select("PRAGMA table_info('m_project')"))->keyBy('name');
        $maintenanceSchema = collect(DB::select("PRAGMA table_info('project_top_maintenance')"))->keyBy('name');
        $this->assertSame(0, (int) $projectSchema['top_maintenance_signer_total']->notnull);
        $this->assertSame('0', trim((string) $projectSchema['top_maintenance_signer_total']->dflt_value, "'"));
        $this->assertSame(0, (int) $projectSchema['top_maintenance_notes']->notnull);
        $this->assertNull($projectSchema['top_maintenance_notes']->dflt_value);
        $this->assertSame(0, (int) $maintenanceSchema['signers']->notnull);
        $this->assertNull($maintenanceSchema['signers']->dflt_value);

        $project = DB::table('m_project')->first();
        $this->assertSame(2, $project->top_maintenance_total);
        $this->assertSame(0, $project->top_maintenance_signer_total);
        $this->assertNull($project->top_maintenance_notes);
        $this->assertNull(DB::table('project_top_maintenance')->value('signers'));

        DB::table('m_project')->update([
            'top_maintenance_signer_total' => 4,
            'top_maintenance_notes' => 'keep this',
        ]);
        DB::table('project_top_maintenance')->update(['signers' => 'keep signers']);

        $this->runMigration('2026_05_23_130000_add_top_maintenance_signer_fields.php');
        $this->runMigration('2026_05_23_131500_add_top_maintenance_notes_field.php');

        $project = DB::table('m_project')->first();
        $maintenance = DB::table('project_top_maintenance')->first();
        $this->assertSame(4, $project->top_maintenance_signer_total);
        $this->assertSame('keep this', $project->top_maintenance_notes);
        $this->assertSame('keep signers', $maintenance->signers);
    }

    public function test_signer_migration_fails_clearly_when_a_required_table_is_missing(): void
    {
        Schema::create('m_project', function (Blueprint $table) {
            $table->increments('id_project');
            $table->integer('top_maintenance_total')->nullable();
        });

        try {
            $this->runMigration('2026_05_23_130000_add_top_maintenance_signer_fields.php');
            $this->fail('Expected the migration to report the missing required table.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Cannot add TOP maintenance signer fields; required table(s) missing: project_top_maintenance.',
                $exception->getMessage()
            );
        }

        $this->assertFalse(Schema::hasColumn('m_project', 'top_maintenance_signer_total'));
    }

    public function test_notes_migration_fails_clearly_when_its_required_table_is_missing(): void
    {
        try {
            $this->runMigration('2026_05_23_131500_add_top_maintenance_notes_field.php');
            $this->fail('Expected the migration to report the missing required table.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Cannot add m_project.top_maintenance_notes; required table m_project is missing.',
                $exception->getMessage()
            );
        }
    }

    private function runMigration(string $file): void
    {
        require_once database_path('migrations/'.$file);

        $migrationClass = $file === '2026_05_23_130000_add_top_maintenance_signer_fields.php'
            ? \AddTopMaintenanceSignerFields::class
            : \AddTopMaintenanceNotesField::class;

        (new $migrationClass)->up();
    }
}
